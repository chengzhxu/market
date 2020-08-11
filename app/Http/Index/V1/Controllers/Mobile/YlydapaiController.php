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

class YlydapaiController extends BaseController
{
    public function index(Request $Request)
    {

        var_dump($Request->ylyAuthUser);
    }

    /**
     * 获取当前活动抽奖商品列表
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getThisActivity(Request $Request)
    {
        $params = $Request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        

        return $this->response([], '');
    }

    /**
     * 参加抽奖活动进行一次抽奖
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function attendLottery(Request $Request)
    {
        return $this->response([], '');
    }

    /**
     * 获取用户的抽奖记录
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getAttendLog(Request $Request)
    {
        return $this->response([], '');
    }

    /**
     * 获取用户的中奖记录
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getWinningLog(Request $Request)
    {
        return $this->response([], '');
    }


    /**
     * 查询中奖状态
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function checkWinStatus(Request $Request)
    {
        return $this->response([], '');
    }


}