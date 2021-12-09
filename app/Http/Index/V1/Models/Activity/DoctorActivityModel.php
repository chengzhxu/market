<?php

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorActivityModel extends BaseModel
{
    /**
     * 医生运营活动
     */

    protected $conn = 'db_conf';
    protected $tableName = 'market_doctor_incentive_activity';


    /**
     * 活动类型
     */
    const ACTIVITY_TYPE_MORE = 1;           //叠加奖励
    const ACTIVITY_TYPE_SINGLE = 2;         //不叠加奖励

    /**
     * 是否上架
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
