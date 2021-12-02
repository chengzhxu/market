<?php

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorActivityRewardModel extends BaseModel
{
    /**
     * 医生运营--阶段奖励表
     */

    protected $conn = 'db_conf';
    protected $tableName = 'market_doctor_incentive_reward';

    /**
     * 阶段奖励状态
     */
    const ACTIVITY_REWARD_STATUS_UNRECEIVE = 1;         //达成未领取
    const ACTIVITY_REWARD_STATUS_RECEIVE = 2;           //已领取
    const ACTIVITY_REWARD_STATUS_LOCK = 3;              //不可领取


    /**
     * 获取我的奖品列表
     */
    public function getRewardListByAccount($accountId, int $status = 0)
    {
        if ( !$accountId) return [];
        if ( !$status) $status = self::ACTIVITY_REWARD_STATUS_RECEIVE;

        $fields = [
            'reward.id as rewardId', 'reward.reward_time as rewardTime', 'reward.store_goods_id as goodsId',
            'reward.goods_promocard_id as goodsPromocardId', 'store.title as goodsTitle', 'store.pic_url as goodsPicUrl',
            'store.type as goodsType', 'store.detail_url as goodsDetailUrl', 'activity.title as activityTitle'
        ];
        $where  = [
            'reward.account_id' => $accountId,
            'reward.status'     => $status,
            'is_delete'         => 0
        ];

        return DB::connection($this->conn)
            ->table($this->tableName . ' as reward')
            ->leftJoin('market_adventure_store as store', 'reward.store_goods_id', '=', 'store.id')
            ->join('market_doctor_incentive_activity as activity', 'reward.activity_id', '=', 'activity.id')
            ->where($where)
            ->orderBy('reward.reward_time', 'desc')
            ->get($fields);
    }


    /**
     * 我的完成阶段
     */
    public function getRewardStageByAccount($accountId, int $activityId = 0, bool $isHigh = TRUE)
    {
        if ( !$accountId || !$activityId) return [];

        $fields = [
            'reward.id as rewardId', 'reward.stage_id as stageId', 'reward.status as rewardStatus',
            'reward.reward_start_time as rewardStartTime', 'reward.store_goods_id as storeGoodsId',
            'stage.sort as stageSort'
        ];
        $where  = [
            'reward.account_id'  => $accountId,
            'reward.activity_id' => $activityId,
            'is_delete'          => 0
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as reward')
            ->leftJoin('market_doctor_incentive_stage as stage', 'reward.stage_id', '=', 'stage.id')
            ->where($where)
            ->orderBy('stage.sort', 'desc');

        if ($isHigh) return $db->first($fields);

        return $db->get($fields);
    }


    public function updateReward(array $where, array $set)
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->update($set);
    }
}
