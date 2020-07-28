<?php

namespace App\Http\Base\Controllers;

use App\Http\Base\Traits\BaseResponseTrait;
use Laravel\Lumen\Routing\Controller;

class BaseController extends Controller
{
    use BaseResponseTrait;

    public function __construct()
    {

    }


    /**
     * 请求返回
     *
     * @param  array|string $data
     * @param  string $msg
     * @param  string $code
     *
     * @return json
     */
    public function response($data, $msg = 'success', $code = '200')
    {
        return response()->json([
            'code' => $code,
            'data' => $data,
            'msg'  => $msg,
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
