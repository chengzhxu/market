<?php
/**
 * 人人商城服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 16:34
 */

namespace App\Http\Index\V1\Services;


class RenRenService
{
    /**
     * 同步新客到人人商城
     * @param $mobile
     * @param $isNewCustomer
     * @return bool|string
     */
    public function syncNewCustomerToRenRen($mobile, $isNewCustomer)
    {
        $url = config('yly.renren.api_new_customer_url');

        $rrParams = [
            'mobile'          => $mobile,
            'is_new_customer' => $isNewCustomer
        ];

        return httpPostJson($url, $rrParams);
    }
}
