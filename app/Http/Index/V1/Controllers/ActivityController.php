<?php
/**
 * User: Sean
 * Date: 2020/8/10
 * Time: 15:51
 */

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\Actuator;
use Illuminate\Http\Request;

class ActivityController extends BaseController
{
    /**
     * 签到活动入口
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function signIn(Request $request)
    {
        $postParams = $request->post();
        try {
            $result = (new Actuator())->handle($postParams, $request->ylyAuthUser ?? []);
            return $this->response((isset($result['data']) && !empty($result['data'])) ? $result['data'] : (object)[], $result['msg'] ?? 'success', $result['code'] ?? 200);
        } catch (\Exception $e) {
            return $this->response((object)[], $e->getMessage(), $e->getCode() ?: 500);
        }
    }
}
