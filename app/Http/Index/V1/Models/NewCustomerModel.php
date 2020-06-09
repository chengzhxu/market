<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class NewCustomerModel extends BaseModel
{
    /**
     * 添加惠氏记录
     *
     * @param $data
     * @return int
     */
    public function addWyethIfLog($data)
    {
        return DB::connection('db_conf')
            ->table('ylydatabase.t_wyeth_if_log')
            ->insertGetId($data);
    }

    /**
     * 新增是否惠氏新客的查询记录明细
     *
     * @param  string  $mobile 手机号
     * @param  bool    $isNewCustomer 是否新客，1=新客，其他为非新客
     * @return mixed
     */
    public function addYlyHaMobileList($mobile, $isNewCustomer)
    {
        $newCustomer = $isNewCustomer ? 1 : 2;
        $data = [
            'mobile'       => $mobile,
            'new_customer' => $newCustomer
        ];

        return DB::connection('db_conf')
            ->table('ylyshop.ylyshop_newcustomer_log')
            ->insertGetId($data);
    }
}
