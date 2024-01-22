<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityBindModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_consumer_bind';

    public function fetchRow($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }

    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insertGetId($data);
    }

    public function updateData($where = [], $set = [])
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->update($set);
    }
}
