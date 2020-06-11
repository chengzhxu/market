<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCommissionsModel extends BaseModel
{
    protected $table = 'market_commissions';

    public function findCommission($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->fields($fields)
            ->where($where)
            ->first();
    }
}