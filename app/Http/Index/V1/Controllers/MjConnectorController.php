<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Market\MjOrderService;
use App\Http\Index\V1\Services\Market\OrderRights;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MjConnectorController extends BaseController
{
    public function getMjorderLogistics(Request $request)
    {
        $params = $request->json()->all();

        $res = (new MjOrderService())->getLogistics($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function syncOrder(Request $request)
    {
        $params = $request->json()->all();

        $valida = $this->validateCheck($params, 'order_sn');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 68001);
        }

        $res = (new MjOrderService())->pushOrder($params['order_sn']);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function syncRefundOrder(Request $request)
    {
        $params = $request->json()->all();

        $valida = $this->validateCheck($params, 'order_sn');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 68001);
        }

        $res    = (new MjOrderService())->pushRefundOrder($params['order_sn']);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function orderRefundAgree(Request $request)
    {
        $params = $request->json()->all();
        Log::info('orderRefundAgree', $params);
        $valida = $this->validateCheck($params,
            'tid,oid,refund_id,check_type,api_id,timestamp,sign'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 68001);
        }

        if ($params['sign'] != (new MjOrderService())->getMjSign($params)) {
            //return $this->response([], 'sign is error', 68002);
        }

        if (intval($params['check_type']) == 1) {
            $res = (new OrderRights())->refundAgree($params);
        } else {
            $res = (new OrderRights())->refundRefuse($params);
        }

        return $this->response([], $res['msg'], $res['code']);
    }
}
