<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:07
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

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

    public function createActivity($data)
    {
        $ruleParams = [
            'period_time'=>$data['period_time'],
            'period_type'=>$data['period_type'],
            'prize_type'=>$data['prize_type'],
        ];

        $activityData = [
            'prize_id'=>$data['prize_id'],
            'sign_in_rule_id'=>$data['prize_id'],
        ];
        $id = $this->addDataGetId($data);
    }
}
