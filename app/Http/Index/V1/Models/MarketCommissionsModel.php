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
            ->select($fields)
            ->where($where)
            ->first();
    }

    public function getCommissions($paramUser, $commissionTime, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where('commission_time', '>=', $commissionTime)
            ->where(function ($query) use ($paramUser) {
                if (!empty($paramUser['accountId'])) {
                    $query->where('account_id', $paramUser['accountId']);
                } else {
                    $query->where('unionid', $paramUser['unionid']);
                }
            })
            ->get()
            ->toArray();
    }
}