<?php

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorActivitySquareModel extends BaseModel
{
    /**
     * 医生活动中心
     */
    protected $conn = 'db_conf';
    protected $tableName = 'market_doctor_activity_square';

    /**
     * 活动类型
     */
    const DOCTOR_ACTIVITY_DAILY = 1;            //日常活动
    const DOCTOR_ACTIVITY_HOT = 2;              //热门活动

    /**
     * 活动状态 - 是否上架
     */
    const ACTIVITY_SHOW_ON = 1;             //上架
    const ACTIVITY_SHOW_OFF = 2;            //下架

    /**
     * 分页查询
     *
     * @return array
     */
    public function getActivityList(array $where, array $fields = ['*'], int $page = 1, int $pageSize = 20): array
    {
        $db = DB::connection($this->conn)->table($this->tableName);

        if ($where) $db->where($where);

        $counts = $db->count();

        $list = $db
            ->orderBy('sort', 'desc')
            ->orderBy('end_time', 'desc')
            ->forPage($page, $pageSize)
            ->get($fields)
            ->toArray();

        return [$list, $counts];
    }


    public function updateActivity(array $where, array $set)
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->update($set);
    }
}
