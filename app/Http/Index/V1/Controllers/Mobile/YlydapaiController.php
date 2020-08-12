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

class YlydapaiController extends BaseController
{
    private $request;
    private $activityService;

    public function __construct(Request $Request, ActivityService $activityService)
    {
        $this->request         = $Request;
        $this->activityService = $activityService;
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

        $res = $this->activityService->getMyactivityItems($params);

        $data = [
            'items' => $res['data']
        ];

        return $this->response($data, $res['msg'], $res['code']);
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
        $valida = $this->validateCheck($params, 'userId,periodsId,prizesId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->attendActivity($params);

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
        $valida = $this->validateCheck($params, 'userId,periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->getAttendHistory($params);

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
        $valida = $this->validateCheck($params, 'userId,periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->getWinningHistory($params);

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
        $valida = $this->validateCheck($params, 'userId,periodsId,prizesId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $res = $this->activityService->getAttendItem($params);

        return $this->response($res['data']);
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
}