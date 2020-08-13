<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketNewCustomerModel extends BaseModel
{
    // 用户类型
    const TYPE_WYETH = 'wyeth'; // 惠氏
    const TYPE_FEIHE = 'feihe'; // 飞鹤

    protected $table = 'market_newcustomers';

    public function findUserByMobile($mobile, $fields = '', $type = '')
    {
        $fields = $fields ?: ['account_id', 'mobile', 'is_notify', 'new_customer', 'have_bought', 'type', 'youzan_fansid'];
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where(['mobile' => $mobile, 'type' => $type ?: self::TYPE_WYETH])
            ->first();
    }

    public function findUser($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
        ->table($this->table)
        ->select($fields)
        ->where($where)
        ->first();
    }

    public function updateUserHaveBought($mobile, $type = '')
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->where(['mobile' => $mobile, 'type' => $type ?: self::TYPE_WYETH, 'have_bought' => 0])
            ->update(['new_customer' => 2, 'have_bought' => 1]);
    }

    public function updateUserHaveNotBought($mobile, $type = '')
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->where(['mobile' => $mobile, 'type' => $type ?: self::TYPE_WYETH])
            ->update(['have_bought' => 0]);
    }

}
