<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketPcCommissionModel extends BaseModel
{
    protected $table = 'market_pc_commission';

    public function findData($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
        ->table($this->table)
        ->select($fields)
        ->where($where)
        ->orderBy('id', 'desc')
        ->first();
    }
}
