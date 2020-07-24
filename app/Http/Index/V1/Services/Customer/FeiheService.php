<?php
/**
 * 飞鹤服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 12:00
 */

namespace App\Http\Index\V1\Services\Customer;


use Illuminate\Support\Facades\Log;

class FeiheService
{
    /**
     * 获取飞鹤新客
     *
     * @param $mobile
     * @return array isNew 1:新客，2:老客
     */
    public function getIsNewCustomer($mobile)
    {
        return [
            'code' => 200,
            'data' => [
                'isNew' => 2
            ],
            'msg'  => '飞鹤接口暂未开通，统一返回老客标识'
        ];
    }
}
