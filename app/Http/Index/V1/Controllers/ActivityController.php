<?php
/**
 * User: Sean
 * Date: 2020/8/10
 * Time: 15:51
 */

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\Actuator;
use App\Utils\ToolsUtil;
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
        $method     = $postParams['method'] ?? '';
        $source     = $postParams['source'] ?? '';
        $user       = $request->ylyAuthUser ?? [];
        $mobile     = $user['phone'] ?? ($postParams['data']['mobile'] ?? '');
        $lockKey    = 'market:' . $method . ':' . $source . ':' . $mobile;

        try {
            /**
             * 签到加锁，防止并发操作
             */
            if (!empty($mobile) && $method == 'signIn') {
                if (!ToolsUtil::redisLock($lockKey)) {
                    return $this->response((object)[], '请勿重复操作', 500);
                }
            }

            $result = (new Actuator())->handle($postParams, $user);

            ToolsUtil::redisUnLock($lockKey);
            return $this->response((isset($result['data']) && !empty($result['data'])) ? $result['data'] : (object)[], $result['msg'] ?? 'success', $result['code'] ?? 200);
        } catch (\Exception $e) {
            ToolsUtil::redisUnLock($lockKey);
            return $this->response((object)[], $e->getMessage(), $e->getCode() ?: 500);
        }
    }
}
