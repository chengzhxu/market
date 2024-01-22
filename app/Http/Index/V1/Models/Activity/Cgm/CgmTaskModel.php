<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmTaskModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_task';

    const STATUS_ON = 1;
    const STATUS_OFF = 0;

    public function fetchList($fields = ['*'], $where = [])
    {
        $where['status'] = self::STATUS_ON;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->get($fields);
    }
}
