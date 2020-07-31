<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Customer\CustomerService;
use App\Http\Index\V1\Services\Customer\WyethService;
use App\Http\Index\V1\Services\Market\DTC;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class NewCustomerController extends BaseController
{

    /**
     * 同步新客数据
     * @param Request $request
     * @param string $type
     * @return array|\Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function sync(Request $request, string $type)
    {
        $mobile = $request->json()->get('phone');
        if (empty($mobile) || !preg_match("/^1\d{10}$/", $mobile)) {
            return $this->response([], '手机号格式错误', 3005001);
        }

        return (new DTC())->syncNewCustomer($mobile, $type);
    }

    /**
     *  查询会员是否为新客
     * @param string $mobile
     * @return array
     */
    public function queryMember(string $mobile)
    {
        $result = (new WyethService())->getIsNewCustomer($mobile);
        $result['data']['is_new_customer'] = $result['data']['isNew'];
        unset($result['data']['isNew']);
        return $result;
    }

}
