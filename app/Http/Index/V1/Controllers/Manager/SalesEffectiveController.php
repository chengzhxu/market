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

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\SFE\CreditsService;
use App\Http\Index\V1\Services\SFE\RoleService;
use App\Http\Index\V1\Services\SFE\TeamService;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Http\Request;

class SalesEffectiveController extends BaseController
{
    private $request;
    private $roleService;
    private $creditsService;
    private $teamService;
    private $userService;

    public function __construct(Request $Request, RoleService $roleService, CreditsService $creditsService, TeamService $teamService, UsersService $userService)
    {
        $this->request        = $Request;
        $this->roleService    = $roleService;
        $this->creditsService = $creditsService;
        $this->teamService    = $teamService;
        $this->userService    = $userService;
    }

    /**
     * 角色列表
     * @return \App\Http\Base\Controllers\json
     */
    public function roleList()
    {
        $result = $this->roleService->getRoleList();

        return $this->response($result);
    }

    /**
     * 保存角色 - 新增、编辑
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function saveRole()
    {
        $params = $this->request->json()->all();

        $valida = $this->validateCheck($params,
            [
                'id'     => 'int',
                'title'  => 'required',
                'remark' => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->roleService->saveRole($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 获取指定角色信息
     */
    public function findRole()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $role = $this->roleService->findRoleById($params['id']);

        return $this->response($role);
    }


    /**
     * 用户列表
     * @return \App\Http\Base\Controllers\json
     */
    public function userList()
    {
        $params = $this->request->input();

        $result = $this->userService->getUsersList($params);

        return $this->response($result);
    }

    /**
     * 用户详情
     * @return \App\Http\Base\Controllers\json
     */
    public function findUser()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $user = $this->userService->findUserById($params['id']);

        return $this->response($user);
    }

    /**
     * 添加用户
     * @return \App\Http\Base\Controllers\json
     */
    public function saveUser()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'id'           => 'int',
                'accountId'    => 'int|required',
                'mobile'       => 'required',
                'realName'     => 'required',
                'headImg'      => 'required',
                'roleId'       => 'int',
                'parentId'     => 'int',
                'isLock'       => 'int|between:0,1',
                'isShowReward' => 'int|between:0,1',
                'qrcodeUrl'    => '',
                'teamId'       => 'int',
                'introducerId' => 'int'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->userService->saveUser($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 生成销售个人二维码
     */
    public function createUserQrCode()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

//        $target_url = $this->request->getHost() .  $this->request->getPathInfo();

        $result = $this->userService->createRoleQrCode($params['userId']);

        return $this->response($result['data'], $result['msg'], $result['code']);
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
     * 禁用/启用 用户
     */
    public function updateUserStatus()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            [
                'id'     => 'int|required',
                'isLock' => 'int|required|between:0,1'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->userService->updateUserStatus($params['id'], $params['isLock']);

        return $this->response([], $result['msg'], $result['code']);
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
        $params = $this->request->input();

        $result = $this->teamService->getTeamList($params);

        return $this->response($result);
    }

    /**
     * 获取指定团队信息
     * @return \App\Http\Base\Controllers\json
     */
    public function findTeam()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $team = $this->teamService->findTeamById($params['id']);

        return $this->response($team);
    }

    /**
     * 保存团队信息
     * @return \App\Http\Base\Controllers\json
     */
    public function saveTeam()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'id'           => 'int',
                'teamName'     => 'required',
                'description'  => 'required',
                'announcement' => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->teamService->saveTeam($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 设置商品、招C等渠道各个角色对应的佣金
     * @return \App\Http\Base\Controllers\json
     */
    public function creditsSetting()
    {
        $params = $this->request->json()->all();

        $valida = $this->validateCheck($params,
            [
                'itemId'   => 'int|required',
                'scoreArr' => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->creditsService->addItemCredits($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 获取指定商品佣金配置
     * @return \App\Http\Base\Controllers\json
     */
    public function findItemCredits()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['itemId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->creditsService->getCreditsByItem($params['itemId']);

        return $this->response($result);
    }

    /**
     * 佣金配置列表
     * @return \App\Http\Base\Controllers\json
     */
    public function creditsList()
    {
        $params = $this->request->input();

        $result = $this->creditsService->getCreditsList($params);

        return $this->response($result);
    }


}
