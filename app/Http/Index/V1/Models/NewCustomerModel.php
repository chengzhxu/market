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
     * @param  int     $type 0=惠氏接口来源，3=ectouch商城已下单来源
     * @param  bool    $isNewCustomer 是否新客，1=新客，其他为非新客
     * @return mixed
     */
    public function addYlyHaMobileList($mobile, $type, $isNewCustomer)
    {
        $data = [
            'mobile'       => $mobile,
            'type'         => $type,
            'isnewcutomer' => $isNewCustomer
        ];

        return DB::connection('db_conf')
            ->table('ylydatabase.yly_hamobilelist')
            ->insertGetId($data);
    }
}
