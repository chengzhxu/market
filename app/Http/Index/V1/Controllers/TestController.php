<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\MarketService;
use Illuminate\Http\Request;

class TestController extends BaseController
{
    public function index(Request $request)
    {
        $res = (new MarketService())->handle($request->campaignCode, $request->param);
        if ($res['code'] != 200) {
            return $this->response([], $res['msg'], $res['code']);
        }

        return $this->response(isset($res['data']) ? $res['data'] : []);
    }
}
