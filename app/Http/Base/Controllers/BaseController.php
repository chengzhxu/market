<?php

namespace App\Http\Base\Controllers;

use App\Http\Base\Traits\BaseResponseTrait;
use Laravel\Lumen\Routing\Controller;
use Illuminate\Support\Facades\Validator;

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
    public function response($data = [] , $msg = 'success', $code = 200)
    {
        return response()->json([
            'code'      => $code ? $code : 200,
            'data'      => $data,
            'msg'       => $msg ? $msg : 'success',
            'timestamp' => time()
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function camelResponse($data = [], $msg = 'success', $code = 200)
    {
        if (!empty($data) && (is_array($data) || is_object($data))) {
            $data = json_decode(json_encode($data), true);
            transformToCameKeys($data);
        }

        return response()->json([
            'code'      => $code ? $code : 200,
            'data'      => $data,
            'msg'       => $msg ? $msg : 'success',
            'timestamp' => time()
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    protected function validateCheck(array $params, $rule)
    {

        if (is_string($rule)) {
            $rule = array_map(function () {
                return 'required';
            }, array_flip(explode(',', $rule)));
        }
        $validate = Validator::make($params, $rule);
        if ($validate->fails()) {
            return $validate->errors()->first();
        }

        return TRUE;
    }
}
