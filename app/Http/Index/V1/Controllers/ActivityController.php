<?php
/**
 * User: Sean
 * Date: 2020/8/10
 * Time: 15:51
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\ActivityService;
use App\Http\Index\V1\Services\Activity\Actuator;
use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use App\Utils\ToolsUtil;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\DocInviteService;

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
            if ( !empty($mobile) && $method == 'signIn') {
                if ( !ToolsUtil::redisLock($lockKey)) {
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

    /**
     * 获取小程序招募海报
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function getMiniPoster(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'type');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 81007);
        }

        $params['accountId'] = $request->ylyAuthUser['accountId'];
        $params['mobile']    = $request->ylyAuthUser['phone'];

        $res = (new ActivityService())->getHcpMiniPoster($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 查询HCP已参与的活动
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function hcpCampaignList(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'accountId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $res = (new ActivityService())->getCampaignList($params);

        return $this->camelResponse($res);
    }

    /**
     * 获取商品海报
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function getGoodsPoster(Request $request)
    {
        $params = $request->input();

        if (empty($params) || (empty($params['itemId']) && empty($params['targetUrl']))) {
            return $this->response([], '参数错误', 82007);
        }

        $params['accountId'] = $params['accountId'] ?? NULL;

        if ( !empty($request->ylyAuthUser['accountId'])) {
            $params['accountId'] = $request->ylyAuthUser['accountId'];
        }

        $res = (new ActivityService())->createGoodsPoster($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 医生邀请医生—活动详情
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function docInviteItem(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'activityId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $params['isMobile'] = TRUE;

        $res = (new DocInviteService())->activityItem($params);

        return $this->camelResponse($res);
    }

    /**
     * 医生邀请医生—邀请记录
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function docInviteLogs(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'activityId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $params['accountId'] = $params['accountId'] ?? NULL;
        if ( !empty($request->ylyAuthUser['accountId'])) {
            $params['accountId'] = $request->ylyAuthUser['accountId'];
        }

        $res = (new DocInviteService())->myInviteUsers($params);

        return $this->camelResponse($res);
    }

    /**
     * 医生邀请医生—获取分享参数
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function docInviteShareData(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'activityId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $params['accountId'] = $params['accountId'] ?? NULL;

        if ( !empty($request->ylyAuthUser['accountId'])) {
            $params['accountId'] = $request->ylyAuthUser['accountId'];
        }

        $res = (new DocInviteService())->userShareData($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 医生邀请医生—登记信息
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function docInviteAppoint(Request $request)
    {
        $valida = $this->validateCheck($params = $request->json()->all(),
            'mobile,verificationcode,realName,inviterId,activityId'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $res = (new DocInviteService())->attendActivity($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 获取短信验证码
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function verificationcode(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'mobile');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $res = (new DocInviteService())->smsCode($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 查询是否跳过推荐码界面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function queryIsShowCode(Request $request)
    {
        $valida = $this->validateCheck($params = $request->input(), 'mobile');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $res = (new DocInviteService())->checkShowCode($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }
}
