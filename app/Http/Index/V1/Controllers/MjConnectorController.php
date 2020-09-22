<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Market\MjOrderService;
use App\Http\Index\V1\Services\Market\OrderRights;
use Illuminate\Http\Request;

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
        $res    = (new MjOrderService())->pushOrder($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function syncRefundOrder(Request $request)
    {
        $params = $request->json()->all();
        $res    = (new MjOrderService())->pushRefundOrder($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function orderRefundAgree(Request $request)
    {
        $params = $request->json()->all();

        $res = (new OrderRights())->refundAgree($params);

        return $this->response([], $res['msg'], $res['code']);
    }
}
