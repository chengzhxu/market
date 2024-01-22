<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmTaskRecordsModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_task_records';

    public function fetchList($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->get($fields)->toArray();
    }

    public function fetchRow($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }

    public function addData($data)
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insertGetId($data);
    }
}
