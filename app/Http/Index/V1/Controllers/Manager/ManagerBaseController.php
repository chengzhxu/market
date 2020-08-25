<?php
/**
 * User: Sean
 * Date: 2020/8/17
 * Time: 10:52
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Base\Controllers\BaseController;

class ManagerBaseController extends BaseController
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * 请求返回
     *
     * @param array|string $data
     * @param string $msg
     * @param string $code
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function response($data = [], $msg = 'success', $code = '200')
    {
        if (!empty($data) && (is_array($data) || is_object($data))) {
            $data = json_decode(json_encode($data), true);
            transformToCameKeys($data);
        }

        return response()->json([
            'code'      => $code,
            'data'      => $data,
            'msg'       => $msg,
            'timestamp' => time()
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
