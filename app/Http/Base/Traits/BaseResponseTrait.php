<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 *
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename    BaseResponseTrait.php
 * @author      Dylan.Zhou <Dylan.Zhou@doctopia.com.cn>
 * @datetime    2020/1/11 14:09
 * @license     http://www.doctopia.com.cn/
 * @since       Version 1.0.0
 */

namespace App\Http\Base\Traits;


use Illuminate\Http\JsonResponse;

trait BaseResponseTrait
{
    /**
     * 请求返回
     *
     * @param  array|string  $data
     * @param  string        $msg
     * @param  int           $code
     * @param  array         $headers
     * @return JsonResponse
     */
    protected function response($data = [], $msg = 'success', $code = 200, $headers = [])
    {
        $return['code'] = (int)$code;
        $return['msg'] = $msg;
        $return['data'] = $data;
        $return['timestamp'] = time();

        return response()->json($return, 200, $headers);
    }
}
