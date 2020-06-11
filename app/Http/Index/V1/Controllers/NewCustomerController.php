<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\NewCustomerService;
use Illuminate\Http\Request;

class NewCustomerController extends BaseController
{

    // 同步新客数据
    public function sync(Request $request)
    {
        // account_id获取手机号
        $mobile = $request->json()->get('phone');
        if(empty($mobile) || !preg_match("/^1\d{10}$/", $mobile)){
            return $this->response([], '手机号格式错误', 3005001);
        }

        return (new NewCustomerService())->sync($mobile);
    }

}
