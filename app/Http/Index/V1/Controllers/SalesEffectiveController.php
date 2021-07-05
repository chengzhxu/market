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

class SalesEffectiveController extends BaseController
{
    private $request;

    public function __construct(Request $Request)
    {
        $this->request = $Request;
    }

    /**
     * 角色列表
     * @return \App\Http\Base\Controllers\json
     */
    public function roleList()
    {

        return $this->response();
    }

    /**
     * 添加角色
     * @return \App\Http\Base\Controllers\json
     */
    public function createRole()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'title,remark'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 400);
        }

        return $this->response();
    }

    /**
     * 修改角色
     * @return \App\Http\Base\Controllers\json
     */
    public function saveRole()
    {
        return $this->response();
    }

    /**
     * 用户列表
     * @return \App\Http\Base\Controllers\json
     */
    public function userList()
    {
        return $this->response();
    }

    /**
     * 用户详情
     * @return \App\Http\Base\Controllers\json
     */
    public function userItem()
    {
        return $this->response();
    }

    /**
     * 添加用户
     * @return \App\Http\Base\Controllers\json
     */
    public function createUser()
    {
        return $this->response();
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
     * 删除用户
     * @return \App\Http\Base\Controllers\json
     */
    public function destoryUser()
    {
        return $this->response();
    }

    /**
     * 查看团队结构(树状结构)
     * @return \App\Http\Base\Controllers\json
     */
    public function scanTeams()
    {
        return $this->response();
    }

    /**
     * 团队列表
     * @return \App\Http\Base\Controllers\json
     */
    public function teamsList()
    {
        return $this->response();
    }

    /**
     * 团队详情
     * @return \App\Http\Base\Controllers\json
     */
    public function teamInfo()
    {
        return $this->response();
    }

    /**
     * 修改团队
     * @return \App\Http\Base\Controllers\json
     */
    public function saveTeams()
    {
        return $this->response();
    }

    /**
     * 设置商品、招C等渠道各个角色对应的佣金
     * @return \App\Http\Base\Controllers\json
     */
    public function creditsSetting()
    {
        return $this->response();
    }

    /**
     * 修改佣金设置
     * @return \App\Http\Base\Controllers\json
     */
    public function saveCredits()
    {
        return $this->response();
    }

    /**
     * 佣金配置列表
     * @return \App\Http\Base\Controllers\json
     */
    public function creditsList()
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

        return $this->response();
    }

    /**
     * 我的佣金明细
     * @return \App\Http\Base\Controllers\json
     */
    public function myRewardLog()
    {
        return $this->response();
    }


}