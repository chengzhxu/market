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

        return $this->response();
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

        return $this->response();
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

        return $this->response();
    }

    /**
     * 抽奖
     * @return \App\Http\Base\Controllers\json
     */
    public function toDraw()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        return $this->response();
    }

    /**
     * 获取抽奖记录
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

        return $this->response();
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

        return $this->response();
    }
}