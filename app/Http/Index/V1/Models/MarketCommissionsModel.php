<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCommissionsModel extends BaseModel
{
    protected $table = 'market_commissions';

    public function findCommission($where, $whereUser, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->where(function ($query) use ($whereUser) {
                foreach ($whereUser as $field => $user) {
                    $query->orWhere($field, $user);
                }
            })
            ->first();
    }

    public function getCommissionDTC($paramUser, $fields = ['*'])
    {
        return DB::connection('db_conf')
        ->table($this->table)
        ->select($fields)
        ->where(function ($query) use ($paramUser) {
            foreach ($paramUser as $field => $user) {
                if (empty($user)) {
                    continue;
                }
                $query->orWhere($field, $user);
            }
        })
        ->where('commission_type', 3)
        ->where('commission_id', config('app.wyethDTC.tag'))
        ->first();
    }

    public function getCommissions($paramUser, $commissionTime, $sourceCode, $fields = ['*'])
    {
        $db = DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where(function ($query) use ($paramUser) {
                foreach ($paramUser as $field => $user) {
                    if (empty($user)) {
                        continue;
                    }
                    $query->orWhere($field, $user);
                }
            })
            ->whereIn('commission_shop', [$sourceCode, '']);

        if (!empty($commissionTime)) {
            $db = $db->where('commission_time', '>=', $commissionTime);
        }

        return $db->get()->toArray();
    }
}