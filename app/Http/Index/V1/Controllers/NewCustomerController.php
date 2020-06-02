<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\NewCustomerService;

class NewCustomerController extends BaseController
{

    // 同步新客数据
    public function sync()
    {

        $mobile = '15155390732';

        // account_id获取手机号

        return (new NewCustomerService())->sync($mobile);
    }

}
