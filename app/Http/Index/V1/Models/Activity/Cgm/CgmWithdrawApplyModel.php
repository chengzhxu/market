<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmWithdrawApplyModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_withdraw_apply';

    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insertGetId($data);
    }
}
