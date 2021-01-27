<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlydapaiController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/10 16:46
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Mobile;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\ActivityService;
use App\Http\Index\V1\Services\Activity\ActivityUserService;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Common\MiddleService;

class YlydapaiController extends BaseController
{
    private $request;
    private $activityService;
    private $userId;

    public function __construct(Request $Request, ActivityService $activityService)
    {
        $this->request         = $Request;
        $this->activityService = $activityService;

        $requestUrl = urlencode($this->request->root() . $this->request->getRequestUri());

        if (empty($this->request->ylyAuthUser['phone']) && strpos($this->request->userAgent(), 'MicroMessenger') !== FALSE) {
            $url = config('yly.consumer.register_url');
            $url .= $requestUrl;

            header("Location: $url");
            exit();
        }

        if (empty($this->request->ylyAuthUser['phone'])) {
            $this->userId = -1;
        } else {
            $this->userId = (new ActivityUserService())->getUserId($this->request->ylyAuthUser);
        }

    }

    /**
     * 活动入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function index()
    {
        $params    = $this->request->input();
        $periodsId = $params['periodsId'] ?? 1;
        $url       = config('yly.officetmpapp.host') . '/user-activity/#/?periodsId=' . $periodsId;

        return redirect($url);
    }


    /**
     * 中奖页面
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function myActivityRes()
    {
        $params     = $this->request->input();
        $periodsId  = $params['periodsId'] ?? 1;
        $prizesId   = $params['prizesId'] ?? 1;
        $subGoodsId = $this->activityService->getSubGoodsId(['periodsId' => $periodsId, 'prizesId' => $prizesId]);
        $url        = config('yly.officetmpapp.host');
        $url        .= "/user-activity/#/win-result?periodsId=$periodsId&prizesId=$prizesId&subGoodsId=$subGoodsId";

        return redirect($url);
    }

    /**
     * 获取当前活动抽奖商品列表
     *
     * @params Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getThisActivity()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $params['userId'] = $this->userId;
        $res              = $this->activityService->getMyactivityItems($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 参加抽奖活动进行一次抽奖
     *
     * @params Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function attendLottery()
    {
        $params = $this->request->json()->all();
        $valida = $this->validateCheck($params, 'subGoodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }
        $params['userId'] = $this->userId;
        $res              = $this->activityService->attendActivity($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 获取用户的抽奖记录
     *
     * @params Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getAttendLog()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $params['userId'] = $this->userId;
        $res              = $this->activityService->getAttendHistory($params);

        return $this->response($res['data']);
    }

    /**
     * 获取用户的中奖记录
     *
     * @params Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getWinningLog()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }
        $params['userId'] = $this->userId;
        $res              = $this->activityService->getWinningHistory($params);

        return $this->response($res['data']);
    }


    /**
     * 查询抽奖详情(返回参与状态，中奖状态)
     *
     * @params Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getAttendInfo()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'subGoodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $params['userId'] = $this->userId;
        $res              = $this->activityService->getAttendItem($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    public function getUserId()
    {
        $user = (new ActivityUserService())->checkUserInfo($this->request->ylyAuthUser);

        //@TODO 跳转到填写手机号界面
        if ( !$user || !$user->mobile) {
            return $this->response(['userId' => 0], '用户未授权手机号', 63001);
        }

        return $this->response(['userId' => $user->id]);
    }

    /**
     * 查询某场次某商品的抽奖用户
     * @return \App\Http\Base\Controllers\json
     */
    public function getAttendUsers()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->getAttendUserList($params);

        return $this->response($res['data']);
    }


    /**
     * 查询某场次某商品的中奖用户
     * @return \App\Http\Base\Controllers\json
     */
    public function getWinningUsers()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->getWinningUserList($params);

        return $this->response($res['data']);
    }

    /**
     * 获取抽奖用户详情
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function getUserItem()
    {

        $userService = new ActivityUserService();

        if (strpos($this->request->userAgent(), 'MicroMessenger') !== FALSE) {
            $user = $userService->getUserInfo(['mobile' => $this->request->ylyAuthUser['phone']]);
        } else {
            $user       = [];
            $accountId  = $this->request->ylyAuthUser['accountId'] ?? 1000;
            $middleUser = (new MiddleService())->getMiddleUser($accountId);
            $middleUser = json_decode($middleUser, TRUE);

            if ( !empty($middleUser) && $middleUser['code'] == 200) {
                $user       = $middleUser['data'];
                $updateUser = [
                    'app_nickname'   => $user['nickName'],
                    'app_headimgurl' => $user['avatar'],
                ];

                $userService->updateUserInfo($updateUser, ['mobile' => $user['phone']]);
                $user = $userService->getUserInfo(['mobile' => $this->request->ylyAuthUser['phone']]);

            } else {
                $user['mobile'] = '0000';
                log::error('getMiddleUser', ['accountId' => $accountId, 'res' => $middleUser]);
            }
        }
        object2array($user);
        transformToCameKeys($user);

        if (empty($user['appHeadimgurl'])) {
            $user['appHeadimgurl'] = 'https://101onlinetest.doctopia.com.cn/defaultheader.png';
        }

        if (empty($user['appNickname'])) {
            $user['appNickname'] = '布谷妈妈';
        }

        $buguhua = (new BuguhuaService())->getBuguhua(['mobile' => $user['mobile'], 'user_role' => 3]);

        $user['buguhua'] = $buguhua['data']['totalNum'];

        return $this->response($user);
    }

    /**
     * 获取物流信息
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function getExpressInfo()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'winId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $params['mobile'] = $this->request->ylyAuthUser['phone'];

        $res = $this->activityService->getUserExpressInfo($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 立即领取奖品地址
     */
    public function getCreateOrderUrl()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'winId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $params['mobile'] = $this->request->ylyAuthUser['phone'];

        $res = $this->activityService->receiveAward($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 活动汇总
     * @return \App\Http\Base\Controllers\json
     */
    public function activitySummary()
    {
        $params              = $this->request->input();
        $params['userId']    = $this->userId;
        $params['periodsId'] = $params['periodsId'] ?? 1;
        $data                = $this->activityService->activitySummary($params);
        $middle              = (new MiddleService())->selectOperateActivity();

        return $this->response([
            'activityNum'     => $data['data']['activityNum'],
            'userActivityNum' => $data['data']['userActivityNum'],
            'headerList'      => $middle,
        ], '', 200);
    }
}