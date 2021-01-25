<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:36
 */

namespace App\Http\Index\V1\Services\Activity;


use App\Http\Index\V1\Models\Activity\MarketPrizesModel;
use App\Http\Index\V1\Models\Activity\MarketSignInRecordModel;
use App\Http\Index\V1\Models\Activity\MarketSignInRuleModel;
use App\Http\Index\V1\Models\Activity\MarketSignInUserModel;
use App\Utils\ToolsUtil;
use Ylyphp\Middle\Log;

class SignInService extends ActivityBase
{
    public function test($params)
    {
        return $this->result(200, '返回请求参数', $params);
    }

    /**
     * 签到查询
     * @param $params
     * @return array
     * @throws \Exception
     */
    public function signInQuery($params)
    {
        $data = $this->getSignInInfo($params);
        return $this->result(200, '', [
            'check_sign_in' => $data['check_sign_in'],
            'running_day'   => $data['running_day'],
            'total_count'   => $data['market_sign_in_users']['total_count']
        ]);
    }

    /**
     * 签到
     * @param $params
     * @return array
     * @throws \Exception
     */
    public function signIn($params)
    {
        $additional           = $params['additional'] ?? 0;  // 额外赠送奖品数量
        $params['signInTime'] = isset($params['signInTime']) ? date('Y-m-d', strtotime($params['signInTime'])) : date('Y-m-d');
        if (strtotime($params['signInTime']) < strtotime(date('Y-m-d'))) {
            return $this->result(500, '非法签到时间');
        }

        $data = $this->getSignInInfo($params);

        // 查询奖品池中的奖品库存是否充足
        $prizeData = (new MarketPrizesModel())->getDataById($data['market_sign_in_activities']->prize_id);
        if (!$prizeData || $prizeData->status != MarketPrizesModel::STATUS_NORMAL) {
            return $this->result(500, '签到的布谷花奖品已下架');
        }
        if ($prizeData->num <= MarketPrizesModel::PRIZE_MIN_NUM) {
            return $this->result(500, '布谷花库存余额不足，请联系管理员');
        }

        $recordData  = [
            'user_id'             => $data['user_id'],
            'sign_in_activity_id' => $data['market_sign_in_activities']->id,
            'sign_in_date'        => $params['signInTime'] ?? date('Y-m-d'),
            'sign_in_time'        => date('Y-m-d H:i:s'),
            'source'              => $params['actuatorSource'],
        ];
        $signInModel = new MarketSignInUserModel();
        $ruleData    = $data['market_sign_in_activities']->market_sign_in_rules;
        $rule        = json_decode($ruleData->rule, true);
        $periodCount = $data['running_day']; // 连续签到天数
        $buguhua     = $rule[$periodCount]['prize'];

        if ($data['check_sign_in'] == $signInModel::SIGN_IN_YES) {
            $recordModel          = new MarketSignInRecordModel();
            $recordData['status'] = $recordModel::STATUS_OTHER;
            $recordModel->addData($recordData);

            return $this->result(403, '请勿重复签到', [
                'totalSignDay'  => $recordModel->countSignDay($data['user_id']),
                'totalPrizeNum' => $recordModel->signPrizeNum($recordData, $recordData['sign_in_date'])
            ]);
        } else {
            $prizeRecord = [
                'prize_id' => $data['market_sign_in_activities']->prize_id,
                'source'   => $params['actuatorSource'],
            ];
            $userInfo    = [
                'user_id' => $data['user_id'],
                'mobile'  => $data['mobile'],
                'source'  => $params['actuatorSource'],
            ];

            $data['market_sign_in_users']['market_sign_in_rules'] = $data['market_sign_in_activities']->market_sign_in_rules; // 活动规则
            $recordData['buguhua']                                = $additional > 0 ? $additional : $buguhua; // 存在额外赠送，使用额外赠送的布谷花
            return $signInModel->signIn($data['market_sign_in_users'], $recordData, $prizeRecord, $userInfo, $buguhua, $additional);
        }
    }

    /**
     * 补签
     * @param $params
     * @return array
     * @throws \Exception
     */
    public function fillSignIn($params)
    {
        $params['fillSignInTime'] = isset($params['fillSignInTime']) ? date('Y-m-d', strtotime($params['fillSignInTime'])) : date('Y-m-d');

        $authUser     = $params['actuatorAuthUser'];
        $activityData = $this->getActivityInfo($params['actuatorSourceCode']);
        $ruleData     = $activityData->market_sign_in_rules;
        if ($ruleData->is_repair_sign == MarketSignInRuleModel::REPAIR_SIGN_NOT) {
            return $this->result(403, '不允许补签');
        }

        // $userId          = $this->getUserId($authUser);
        // $signInUserModel = new MarketSignInUserModel();
        // $userSignInInfo  = $signInUserModel->getUserSignInInfoByActivityId($userId, $activityData->id, $activityData);

        // TODO 补签如果在本轮签到，补签奖品如何发放


        return $this->result(200);
    }

    /**
     * 签到列表
     * @param $params
     * @return array
     * @throws \Exception
     */
    public function signInList($params)
    {
        ToolsUtil::validateParams($params, [
            'beginAt' => 'date',
            'endAt'   => 'date',
            'status'  => 'array',
        ]);

        $beginAt = isset($params['beginAt']) ? date('Y-m-d', strtotime($params['beginAt'])) : null;
        $endAt   = isset($params['endAt']) ? date('Y-m-d 23:59:59', strtotime($params['endAt'])) : null;
        $status  = $params['status'] ?? null;

        $userId       = $this->getUserId($params['actuatorAuthUser']);
        $activityData = $this->getActivityInfo($params['actuatorSourceCode']);

        $where   = [];
        $whereIn = [];
        $where[] = ['user_id', '=', $userId];
        $where[] = ['sign_in_activity_id', '=', $activityData->id];
        $beginAt && $where[] = ['sign_in_date', '>=', $beginAt];
        $endAt && $where[] = ['sign_in_date', '<=', $endAt];
        if ($status) {
            $whereIn['column'] = 'status';
            $whereIn['value']  = $status;
        }
        $data = (new MarketSignInRecordModel())->getList($where, $whereIn, 'sign_in_date');

        return $this->result(200, '', $data);
    }

    /**
     * 查询签到信息
     * @param $params
     * @return array
     * @throws \Exception
     */
    public function getSignInInfo($params)
    {
        $authUser = $params['actuatorAuthUser'];
        if (empty($authUser['phone']) && !empty($params['mobile'])) {
            $authUser['phone'] = $params['mobile'];
        }

        if (empty($authUser)) {
            throw new \Exception('未授权的用户信息', 403);
        }

        $userId          = $this->getUserId($authUser);
        $activityData    = $this->getActivityInfo($params['actuatorSourceCode']);
        $ruleData        = $activityData->market_sign_in_rules;
        $signInUserModel = new MarketSignInUserModel();
        $userSignInInfo  = $signInUserModel->getUserSignInInfoByActivityId($userId, $activityData->id, $activityData);
        $periodCount     = $userSignInInfo['period_count']; // 本次周期签到次数
        $checkSignIn     = $signInUserModel::SIGN_IN_NOT;
        $extend          = json_decode($userSignInInfo['extend'], true);
        if ($periodCount > 0) {
            $signInDate      = $params['signInTime'] ?? date('Y-m-d');
            $signInYesterday = date('Y-m-d', strtotime("-1 day", strtotime($signInDate)));
            // 检查今日是否签到
            $dateArr = array_column($extend, 'date');
            $dayKey  = array_search($signInDate, $dateArr);
            // 检查昨日是否签到
            $yesterdayKey = array_search($signInYesterday, $dateArr);
            if ($dayKey !== false && $extend[$dayKey]['status'] == 1) {
                $checkSignIn = $signInUserModel::SIGN_IN_YES;
            } elseif ($yesterdayKey === false || $extend[$yesterdayKey]['status'] != 1 || $periodCount == $ruleData->period_time) {
                // 昨日未签到（断签）或已签满一个签到周期，连续签到清0
                $periodCount = 0;
            }
            if ($periodCount === 0) {
                // 更新签到信息
                $extend = $signInUserModel->initialExtendByRule($activityData->market_sign_in_rules);
                $row    = $signInUserModel->updateData([['id', $userSignInInfo['id']]], [
                    'period_count' => $periodCount,
                    'extend'       => $extend
                ]);
                if (!$row) {
                    Log::error('更新断签信息失败', ['id' => $userSignInInfo['id'], 'period_count' => $periodCount, 'extend' => $extend]);
                } else {
                    $userSignInInfo['period_count'] = $periodCount;
                    $userSignInInfo['extend']       = $extend;
                }
            }
        }
        return [
            'check_sign_in'             => $checkSignIn,
            'running_day'               => $periodCount,
            'user_id'                   => $userId,
            'market_sign_in_activities' => $activityData,
            'market_sign_in_users'      => $userSignInInfo,
            'mobile'                    => $authUser['phone'],
        ];
    }
}
