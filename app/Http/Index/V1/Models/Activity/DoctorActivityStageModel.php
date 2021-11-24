<?php

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorActivityStageModel extends BaseModel
{
    /**
     * 医生运营活动 - 阶段目标配置
     */

    protected $conn = 'db_conf';
    protected $tableName = 'market_doctor_incentive_stage';

    /**
     * 目标类型
     */
    const ACTIVITY_TARGET_RECRUIT = 'recruit';          //招募
    const ACTIVITY_TARGET_CONSULT = 'consult';          //咨询
    const ACTIVITY_TARGET_ORDERS = 'orders';            //带货


    /**
     * 获取指定活动阶段详情
     */
    public function getActivityStageDetail(int $activityId)
    {
        if ( !$activityId) return [];

        $fields = [
            'stage.id as id', 'stage.activity_id as activityId', 'stage.stage_title as stageTitle',
            'stage.stage_desc as stageDesc', 'stage.sort', 'stage.stage_rules as stageRules',
            'stage.store_goods_id as goodsId', 'stage.push_title as pushTitle', 'stage.reward_start_days as rewardStartDays',
            'stage.push_msg as pushMsg', 'store.title as goodsTitle', 'store.pic_url as goodsPicUrl'
        ];

        return DB::connection($this->conn)
            ->table($this->tableName . ' as stage')
            ->leftJoin('market_adventure_store as store', 'stage.store_goods_id', '=', 'store.id')
            ->where(['stage.activity_id' => $activityId])
            ->orderBy('stage.sort')
            ->get($fields);
    }


    public function updateStage(array $where, array $set)
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->update($set);
    }


    /**
     * 删除活动阶段信息
     */
    public function delStage(array $where)
    {
        if ( !$where) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->delete();
    }
}
