<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class WyethUsersModel extends BaseModel
{
    private $tableWyethUsers = 'market.market_newcustomers';

    /**
     * 根据手机号获取新客字段
     *
     * @param $phone
     * @return mixed|null
     */
    public function getNewCustomer($phone)
    {
        return DB::connection('db_conf')
            ->table($this->tableWyethUsers)
            ->useWritePdo()
            ->where('mobile', '=', $phone)
            ->first();
    }

    public function updateNewCustomer($data, $where)
    {
        return DB::connection('db_conf')
            ->table($this->tableWyethUsers)
            ->useWritePdo()
            ->where($where)
            ->update($data);
    }

    public function addNewCustomer($data)
    {
        return DB::connection('db_conf')
            ->table($this->tableWyethUsers)
            ->useWritePdo()
            ->insertGetId($data);
    }

}
