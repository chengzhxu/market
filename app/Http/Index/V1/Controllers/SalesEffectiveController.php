<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  SalesEffectiveController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 12:59
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\SFE\CreditsService;

class SalesEffectiveController extends BaseController
{
    private $request;

    public function __construct(Request $Request)
    {
        $this->request = $Request;
    }

    /**
     * 用户注册
     * @return \App\Http\Base\Controllers\json
     */
    public function userRegister()
    {
        return $this->response();
    }

    /**
     * 修改用户
     * @return \App\Http\Base\Controllers\json
     */
    public function saveUser()
    {
        return $this->response();
    }

    /**
     * 个人信息
     * @return \App\Http\Base\Controllers\json
     */
    public function userInfo()
    {
        return $this->response();
    }

    /**
     * 我的拜访码
     * @return \App\Http\Base\Controllers\json
     */
    public function myVisitQrcode()
    {
        return $this->response();
    }

    /**
     * 刷新拜访码
     * @return \App\Http\Base\Controllers\json
     */
    public function refreshVisitQrcode()
    {
        return $this->response();
    }

    /**
     * HCP扫码后访问的地址
     * @return \App\Http\Base\Controllers\json
     */
    public function scanResult()
    {
        return $this->response();
    }

    /**
     * 我的HCP列表
     * @return \App\Http\Base\Controllers\json
     */
    public function myHcpList()
    {
        return $this->response();
    }

    /**
     * 我的佣金
     * @return \App\Http\Base\Controllers\json
     */
    public function myReward()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $params['accountId'] = $user['accountId'];

        $res = (new CreditsService())->getMyCredits($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 我的佣金明细
     * @return \App\Http\Base\Controllers\json
     */
    public function myRewardLog()
    {
        $params = $this->validate($this->request, [
            'page'     => 'int',
            'pageSize' => 'int',
        ]);

        $user = $this->request->ylyAuthUser;
        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71002);
        }
        $params['page']      = !empty($params['page']) ? $params['page'] : 1;
        $params['pageSize']  = !empty($params['pageSize']) ? $params['pageSize'] : 10;
        $params['accountId'] = $user['accountId'];

        $res = (new CreditsService())->getMyCredits($params, TRUE);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }


}