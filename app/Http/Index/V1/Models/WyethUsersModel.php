<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class WyethUsersModel extends BaseModel
{

    /**
     * 根据手机号获取新客字段
     *
     * @param $phone
     * @return mixed|null
     */
    public function getNewCustomer($phone)
    {
        return DB::connection('db_conf')
            ->table('ylyshop.ylyshop_wyeth_users')
            ->useWritePdo()
            ->where('mobile', '=', $phone)
            ->first();
    }

    public function updateNewCustomer($data, $where)
    {
        return DB::connection('db_conf')
            ->table('ylyshop.ylyshop_wyeth_users')
            ->useWritePdo()
            ->where($where)
            ->update($data);
    }

    public function addNewCustomer($data)
    {
        return DB::connection('db_conf')
            ->table('ylyshop.ylyshop_wyeth_users')
            ->useWritePdo()
            ->insertGetId($data);
    }

}
