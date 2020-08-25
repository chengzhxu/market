<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:07
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;

class MarketSignInActivityModel extends BaseModel
{
    protected $tableName = 'market_sign_in_activities';

    const STATUS_NORMAL = 1;

    /**
     * 根据条件查询活动详情
     * @param $where
     * @param array $columns
     * @return mixed
     * @throws \Exception
     */
    public function getActivityInfo($where, $columns = ['*'])
    {
        $data = $this->first($where, $columns);
        if ($data) {
            $data->market_sign_in_rules = (new MarketSignInRuleModel())->getDataById($data->sign_in_rule_id);
        }
        return $data;
    }

    /**
     * 创建签到活动
     * @param array $params
     * @return array
     */
    public function createActivity($params)
    {
        $data = [];
        $db   = $this->DBConnWrite();
        try {
            $db->beginTransaction();
            $data['market_sign_in_rule'] = [
                'period_time'    => $params['period_time'] ?? 1,
                'period_type'    => $params['period_type'] ?? 1,
                'prize_type'     => $params['prize_type'] ?? 1,
                'is_repair_sign' => $params['is_repair_sign'] ?? 1,
                'rule'           => $params['rule'] ?? null,
            ];

            $data['market_sign_in_rule']['id'] = (new MarketSignInRuleModel())->addDataGetId($data['market_sign_in_rule']);

            $data['activity']       = [
                'prize_id'        => $params['prize_id'],
                'sign_in_rule_id' => $data['market_sign_in_rule']['id'],
                'title'           => $params['title'],
                'describe'        => $params['describe'] ?? null,
                'start_time'      => $params['start_time'] ?? null,
                'end_time'        => $params['end_time'] ?? null,
                'status'          => $params['status'] ?? 1,
                'source_code'     => $params['source_code'],
            ];
            $data['activity']['id'] = $this->addDataGetId($data['activity']);
            $db->commit();
        } catch (\Exception $e) {
            Log::error(__FUNCTION__ . ':添加签到活动失败', ['msg' => $e->getMessage()]);
            $db->rollBack();
            return ToolsUtil::result(500, '添加签到活动失败：' . $e->getMessage());
        }
        return ToolsUtil::result(200, '', $data);
    }

    /**
     * 更新签到活动
     * @param $id
     * @param $params
     * @return array
     */
    public function updateActivity($id, $params)
    {
        if (empty($params)) {
            return ToolsUtil::result(400, '请填写需要更新的数据');
        }
        $db = $this->DBConnWrite();
        try {
            $db->beginTransaction();
            $activityData = $this->getActivityInfo(['id' => $id]);
            if (!$activityData) {
                throw new \Exception('签到活动不存在');
            }
            $ruleData = [];
            isset($params['period_time']) && $ruleData['period_time'] = $params['period_time'];
            isset($params['period_type']) && $ruleData['period_type'] = $params['period_type'];
            isset($params['prize_type']) && $ruleData['prize_type'] = $params['prize_type'];
            isset($params['is_repair_sign']) && $ruleData['is_repair_sign'] = $params['is_repair_sign'];
            isset($params['rule']) && $ruleData['rule'] = $params['rule'];
            if ($ruleData) {
                (new MarketSignInRuleModel())->updateData([['id', $activityData->market_sign_in_rules->id]], $ruleData);
            }
            $activityData = [];
            isset($params['prize_id']) && $activityData['prize_id'] = $params['prize_id'];
            isset($params['title']) && $activityData['title'] = $params['title'];
            isset($params['describe']) && $activityData['describe'] = $params['describe'];
            isset($params['start_time']) && $activityData['start_time'] = $params['start_time'];
            isset($params['end_time']) && $activityData['end_time'] = $params['end_time'];
            isset($params['status']) && $activityData['status'] = $params['status'];
            isset($params['source_code']) && $activityData['source_code'] = $params['source_code'];

            // 手动结束
            if (isset($activityData['status']) && $activityData['status'] == 3) {
                $activityData['manual_end_time'] = date('Y-m-d H:i:s');
            }
            $this->updateData([['id', $id]], $activityData);
            $db->commit();
        } catch (\Exception $e) {
            Log::error(__FUNCTION__ . ':更新签到活动失败', ['msg' => $e->getMessage()]);
            $db->rollBack();
            return ToolsUtil::result(500, '更新签到活动失败：' . $e->getMessage());
        }
        return ToolsUtil::result(200);
    }
}
