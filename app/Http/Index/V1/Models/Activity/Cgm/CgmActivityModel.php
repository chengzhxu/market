<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityModel
{
    protected $conn = 'db_conf';
    protected $tableName = 'market_sfe_cgm_activity';

    //活动状态
    const ACTIVITY_STATUS_ON = 1;                   //上架
    const ACTIVITY_STATUS_OFF = 0;                  //下架

    public function findActivityInfo()
    {
        $where  = [['status', '=', self::ACTIVITY_STATUS_ON]];
        $fields = ['id', 'title', 'subtitle', 'picture', 'desc'];

        return DB::connection($this->conn)->table($this->tableName)
            ->where($where)
            ->orderBy('create_time', 'desc')
            ->first($fields);
    }
}
