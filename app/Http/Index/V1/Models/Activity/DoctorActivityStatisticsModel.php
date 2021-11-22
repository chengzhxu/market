<?php

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorActivityStatisticsModel extends BaseModel
{
    /**
     * 医生运营--活动数据统计表
     */

    protected $conn = 'db_conf';
    protected $tableName = 'market_doctor_incentive_statistics';

    /**
     * 统计活动参与人数
     */
    public function getDoctorActivityJoinCount(array $activityIds, bool $isTrance = TRUE)
    {
        if ( !$activityIds) return [];
        $activityIds = implode(',', $activityIds);

        $sql = "select activity_id as activityId, count(DISTINCT account_id) as count from " . $this->tableName .
            " where activity_id in ( " . $activityIds . " ) group by activity_id";

        $res = DB::connection($this->conn)->select($sql);
        $res = json_decode(json_encode($res), TRUE);

        if ( !$isTrance) return $res;

        $result = [];
        foreach ($res as $row) {
            $result[$row['activityId']] = $row['count'];
        }

        return $result;
    }


    /**
     * 统计指定活动阶段参与人数
     */
    public function getDoctorActivityStageJoinCount(int $activityId, bool $isTrance = TRUE)
    {
        if ( !$activityId) return [];

        $sql = "select stage_id as stageId, count(DISTINCT account_id) as count from " . $this->tableName .
            " where activity_id = " . $activityId . " group by stage_id";

        $res = DB::connection($this->conn)->select($sql);
        $res = json_decode(json_encode($res), TRUE);

        if ( !$isTrance) return $res;

        $result = [];
        foreach ($res as $row) {
            $result[$row['stageId']] = $row['count'];
        }

        return $result;
    }


    public function updateStatistics(array $where, array $set)
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->update($set);
    }
}
