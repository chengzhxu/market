<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:08
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;

class MarketSignInUserModel extends BaseModel
{
    protected $tableName = 'market_sign_in_users';

    const SIGN_IN_YES = 1; // 已签到
    const SIGN_IN_NOT = 2; // 未签到

    /**
     * 根据活动ID，获取用户签到信息
     * @param $userId
     * @param $activityId
     * @param $activityData
     * @return array
     * @throws \Exception
     */
    public function getUserSignInInfoByActivityId($userId, $activityId, $activityData)
    {
        $data = $this->first(['user_id' => $userId, 'sign_in_activity_id' => $activityId]);
        if (!$data) {
            if (empty($activityData)) {
                $activityData = (new MarketSignInActivityModel())->getActivityInfo(['id' => $activityId]);
            }
            $data = [
                'user_id'             => $userId,
                'sign_in_activity_id' => $activityId,
                'total_count'         => 0,
                'period_count'        => 0,
                'extend'              => $this->initialExtendByRule($activityData->market_sign_in_rules),
            ];
            $id   = $this->addDataGetId($data);
            if (!$id) {
                Log::error('初始化签到用户信息失败', $data);
                throw new \Exception('初始化签到用户信息失败', 500);
            }
            $data['id'] = $id;
        }
        return (array)$data;
    }

    /**
     * 根据规则获取初始化签到周期的签到状态
     * @param $rule
     * @return array
     */
    public function initialExtendByRule($rule)
    {
        // 用于标识签到周期的签到状态（date：日期，status：状态[1=当前日期已签到，0=当前日期未签到]）
        return json_encode(array_fill(0, $rule->period_time, ['date' => '', 'status' => 0]));
    }

    /**
     * 签到
     * @param $userSignInInfo
     * @param $recordDataParams
     * @param $prizeRecord
     * @param $userInfo
     * @param $buguhua
     * @param int $additional
     * @return array
     */
    public function signIn($userSignInInfo, $recordDataParams, $prizeRecord, $userInfo, $buguhua, $additional = 0)
    {
        $signBuGuHua = $buguhua;        // 签到布谷花
        $buguhua     = $additional > 0 ? $additional : $buguhua;    // 存在额外赠送，使用额外赠送的布谷花

        $db = $this->DBConnWrite();
        try {
            $db->beginTransaction();

            $recordModel = new MarketSignInRecordModel();
            $recordData  = $recordModel->first([
                'user_id'             => $recordDataParams['user_id'],
                'sign_in_activity_id' => $recordDataParams['sign_in_activity_id'],
                'sign_in_date'        => $recordDataParams['sign_in_date'],
                'status'              => $recordModel::STATUS_NORMAL,
            ]);
            if ($recordData) {
                Log::error('签到记录已存在', ['result' => $recordData]);
                throw new \Exception('请勿重复签到', 400);
            }

            // 更新签到用户信息
            $ruleData    = $userSignInInfo['market_sign_in_rules']; // 活动规则
            $periodCount = $userSignInInfo['period_count'];         // 周期签到次数
            if ($ruleData->period_time <= $periodCount) {
                $periodCount = 0;
                $extend      = $this->initialExtendByRule($ruleData);
            } else {
                $extend               = json_decode($userSignInInfo['extend'], true);
                $extend[$periodCount] = ['date' => $recordDataParams['sign_in_date'], 'status' => 1];
                $periodCount          = $db->raw('period_count + 1');
            }

            $db->table($this->tableName)->where('id', $userSignInInfo['id'])->update([
                'total_count'  => $db->raw('total_count + 1'),
                'period_count' => $periodCount,
                'extend'       => json_encode($extend),
            ]);

            // 插入签到记录
            $recordModel->addData($recordDataParams);

            // 更新缓存签到次数
            $recordModel->delCacheSignDay($recordDataParams['user_id']);
            $recordModel->countSignDay($recordDataParams['user_id']);

            // 更新奖品池
            $prizeRecord['remark'] = '签到赠送布谷花';
            if ($additional > 0) {
                $prizeRecord['remark'] .= '，签到：' . $signBuGuHua . '朵，额外赠送：' . $additional . '朵';
            }
            $resultPrize = (new MarketPrizesModel())->stockChange($prizeRecord['prize_id'], $buguhua, $prizeRecord, MarketPrizeInventoryRecordModel::TYPE_OUT);
            if ($resultPrize['code'] != 200) {
                Log::error('更新奖品池错误', ['prize_id' => $prizeRecord['prize_id'], 'num' => $buguhua, 'record' => $prizeRecord, 'msg' => $resultPrize['msg']]);
                throw new \Exception($resultPrize['msg'], $resultPrize['code']);
            }

            $db->commit();
        } catch (\Exception $e) {
            // 清除缓存
            (new MarketSignInRecordModel())->delCacheSignDay($recordDataParams['user_id']);
            Log::error(__FUNCTION__ . ':签到失败', ['msg' => $e->getMessage()]);
            $db->rollBack();
            return ToolsUtil::result(500, '签到失败：' . $e->getMessage());
        }
        // 添加布谷花
        $buguhuaParams = [
            'mobile'    => $userInfo['mobile'],
            'origin'    => $userInfo['source'] == 'APP_SIGN' ? 2 : 1,
            'scenario'  => 1,
            'num'       => $buguhua,
            'uniqueId'  => ToolsUtil::getUniqueId(),
            'user_role' => 3,// 消费者
        ];
        $result        = (new BuguhuaService())->addBuguhua($buguhuaParams);
        if ($result['code'] != 200) {
            Log::error(__FUNCTION__ . ':添加布谷花失败', $buguhuaParams);
        }

        // 统计累计签到天数
        $result['data']['totalSignDay']  = $recordModel->countSignDay($recordDataParams['user_id']);
        $result['data']['totalPrizeNum'] = $buguhua;

        return $result;
    }

    public function fillSignIn()
    {

    }
}
