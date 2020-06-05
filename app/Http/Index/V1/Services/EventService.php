<?php

namespace App\Http\Index\V1\Services;


class EventService
{

    public function register($prams)
    {
        $accountId = 0;
        // 1. 如果同步新客事件
        (new NewCustomerService())->syncNewCustomer($accountId);
    }

    public function order($prams)
    {
        $mobile = '15155390732';

        (new NewCustomerService())->syncNewCustomerToYouZan($mobile, 0);
        (new NewCustomerService())->syncNewCustomerToRenRen($mobile, 0);
    }
}
