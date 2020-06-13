<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketWyethUsersModel extends BaseModel
{
    protected $table = 'market_wyeth_users';

    public function findUserByMobile($mobile, $fields = ['account_id', 'mobile', 'is_notify', 'new_customer', 'have_bought'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where(['mobile' => $mobile])
            ->first();
    }

    public function updateUserHaveBought($mobile)
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->where(['mobile' => $mobile, 'have_bought' => 0])
            ->update(['new_customer' => 2, 'have_bought' => 1]);
    }

    public function updateUserHaveNotBought($mobile)
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->where(['mobile' => $mobile])
            ->update(['have_bought' => 0]);
    }

}
