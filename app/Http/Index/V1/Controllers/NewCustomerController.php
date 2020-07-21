<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Market\DTC;
use Illuminate\Http\Request;

class NewCustomerController extends BaseController
{

    // 同步新客数据
    public function sync(Request $request, string $type)
    {
        $mobile = $request->json()->get('phone');
        if (empty($mobile) || !preg_match("/^1\d{10}$/", $mobile)) {
            return $this->response([], '手机号格式错误', 3005001);
        }

        return (new DTC())->getIsNewCustomer($mobile, $type);
    }

}
