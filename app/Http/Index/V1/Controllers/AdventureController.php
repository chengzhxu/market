<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 18:43
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\AdventureService;

class AdventureController extends BaseController
{
    private $request;
    private $adventureService;

    public function __construct(Request $Request, AdventureService $adventureService)
    {
        $this->request          = $Request;
        $this->adventureService = $adventureService;
    }

    /**
     * 活动入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function index()
    {
        $params      = $this->request->input();
        $adventureId = $params['adventureId'] ?? 1;
        $url         = config('yly.officetmpapp.host') . '/user-activity/#/?adventureId=' . $adventureId;

        return redirect($url);
    }

    /**
     * 活动详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->item($params['adventure_id']);

        return $this->response($data);
    }

    /**
     * 获取用户详情
     * @return \App\Http\Base\Controllers\json
     */
    public function getUserInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $user = $this->request->ylyAuthUser;

        return $this->response($user);
    }

    /**
     * 获取本轮抽奖商品
     * @return \App\Http\Base\Controllers\json
     */
    public function getGoodsItems()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['page'] = 0;
        $data           = $this->adventureService->activityGoodsItems($params);

        return $this->response($data);
    }

    /**
     * 参加抽奖活动
     * @return \App\Http\Base\Controllers\json
     */
    public function playing()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['account_id'] = $this->request->ylyAuthUser['accountId'];
        $params['nickname']   = $this->request->ylyAuthUser['nickname'];
        $res                  = $this->adventureService->adventure(intval($params['adventure_id']), $params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 参加抢购
     * @return \App\Http\Base\Controllers\json
     */
    public function panicBuying()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'adventure_id,goods_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['account_id'] = $this->request->ylyAuthUser['accountId'];
        $params['nickname']   = $this->request->ylyAuthUser['nickname'];
        $res                  = $this->adventureService->adventure(intval($params['adventure_id']), $params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 获取用户参加的活动记录
     * @return \App\Http\Base\Controllers\json
     */
    public function getAdventrueLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $user                 = $this->request->ylyAuthUser;
        $params['account_id'] = $user['accountId'];

        $data = $this->adventureService->adventureLog($params);

        return $this->response($data);
    }

    /**
     * 获取广播记录
     * @return \App\Http\Base\Controllers\json
     */
    public function getBroadcastLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->adventureLog($params);

        return $this->response($data);
    }
}