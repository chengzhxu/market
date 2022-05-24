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
use App\Http\Index\V1\Services\SFE\DistributionService;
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
    private $disService;

    public function __construct(Request     $Request, RoleService $roleService, CreditsService $creditsService,
                                TeamService $teamService, UsersService $userService, DistributionService $disService)
    {
        $this->request        = $Request;
        $this->roleService    = $roleService;
        $this->creditsService = $creditsService;
        $this->teamService    = $teamService;
        $this->userService    = $userService;
        $this->disService     = $disService;
    }

    /**
     * 角色列表
     * @return \App\Http\Base\Controllers\json
     */
    public function roleList()
    {
        $params = $this->request->input();

        $result = $this->roleService->getRoleList($params);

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
                'id'                 => 'int',
                'title'              => 'required',
                'roleJifenKey'       => 'required',
                'roleCategory'       => 'required',
                'jifenCode'          => 'required',
                'jifenEffectDays'    => 'int|gt:0',
                'hcpEffectDays'      => 'int|gt:0',
                'hcpRecruitDays'     => 'int|gt:0',
                'hasAdvisoryRewards' => 'int|between:0,1',
                'remark'             => ''
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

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

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $role = $this->roleService->findRoleById($params['id']);

        return $this->response($role);
    }

    /**
     * 获取角色选择列表
     */
    public function getRoleSelect()
    {
        $params = $this->request->input();

        $title = (isset($params['title']) && !empty($params['title'])) ? $params['title'] : '';

        $result = $this->roleService->getRoleSelect($title);

        return $this->response($result);
    }

    /**
     * 用户列表
     * @return \App\Http\Base\Controllers\json
     */
    public function userList()
    {
        $params = $this->request->input();

        $result = $this->userService->getUsersList($params);

        if ( !empty($result['list'])) {
            foreach ($result['list'] as &$v) {
                $v->accountId           = (string)$v->accountId;
                $v->introducerAccountId = (string)$v->introducerAccountId;
            }
        }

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

        if ($valida !== TRUE) return $this->response([], $valida, 400);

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
                'id'               => 'int',
                'accountId'        => 'int',
                'mobile'           => 'required',
                'realName'         => 'required',
                'title'            => '',
                'headImg'          => '',
                'roleId'           => 'int|required',
                'parentId'         => 'int',
                'isLock'           => 'int|between:0,1',
                'isEnable'         => 'int|between:0,1',
                'isShowReward'     => 'int|between:0,1',
                'qrcodeUrl'        => '',
                'teamId'           => 'int',
                'introducerId'     => 'int',
                'permissionsLevel' => 'int',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->userService->saveUser($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 用户移除团队
     */
    public function removeUserFromTeam()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'userId' => 'int|required'
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->userService->removeUserFromTeam($params['userId']);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 获取用户选择列表
     */
    public function getUserSelect()
    {
        $params = $this->request->input();

        $result = $this->userService->getUserSelect($params);

        return $this->response($result);
    }

    /**
     * 生成销售个人二维码
     */
    public function createUserQrCode()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->userService->createUserQrCode($params['userId']);

        return $this->response($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 检查用户招募码 - 中台使用
     */
    public function checkUserRecruitCode()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['recruitCode' => 'required']
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->userService->checkUserRecruitCode($params['recruitCode']);

        return $this->response($result['data'], $result['msg'], $result['code']);
    }


    /**
     * 获取销售和HCP的绑定关系列表
     */
    public function getDistributionList()
    {
        $params = $this->request->input();

        $result = $this->disService->getDistributionList($params);

        return $this->response($result);
    }


    /**
     * 创建销售与HCP的维护关系
     */
    public function createDistribution()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            [
                'userId'    => 'int|required',
                'hcpMobile' => 'required',
                'scanTime'  => 'required',
                'days'      => 'required',
                'remark'    => 'required',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);
        $lastTime = date("Y-m-d H:i:s", strtotime($params['scanTime']) + $params['days'] * 86400);

        $params['lastTime'] = $lastTime;
        $result             = $this->disService->createDistribution($params);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 更新销售与HCP的绑定关系
     */
    public function updateDistribution()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'id'       => 'int|required',
                'userId'   => 'int|required',
                'scanTime' => 'required',
                'lastTime' => 'required',
                'remark'   => 'required',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->disService->updateDistribution($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * HCP扫码后访问的地址
     */
    public function scanResult()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $accountId = $this->request->ylyAuthUser['accountId'];

        $result = $this->disService->bindDistribution($params, $accountId);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 检查销售和HCP的维护关系
     */
    public function checkHcpDistribution()
    {
        $this->disService->checkHcpDistribution();

        return $this->response();
    }


    /**
     * 获取销售和hcp拜访记录
     */
    public function getVisitingList()
    {
        $params = $this->request->input();

        $result = $this->disService->getUserVisitingList($params);

        return $this->response($result);
    }


    /**
     * 招募列表
     */
    public function getRecruitLog()
    {
        $params = $this->request->input();

        $result = $this->disService->getRecruitList($params);

        return $this->response($result);
    }


    /**
     * 创建招募关系
     */
    public function createRecruit()
    {
        $params = $this->request->input();

        $valida = $this->validateCheck($params,
            [
                'hcpMobile' => 'required',
                'userId'    => 'required|int',
                'remark'    => 'required',
                'isBind'    => '',
                'scanTime'  => '',
                'days'      => '',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);
        if ( !preg_match("/^1\d{10}$/", $params['hcpMobile'])) {
            return $this->response([], '手机号格式错误', 3005001);
        }

        $result = $this->disService->createDisRecruit($params);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 维护关系列表
     */
    public function correlationLog()
    {
        $params = $this->request->input();

        $result = $this->disService->getCorrelationList($params);

        return $this->response($result);
    }

    /**
     * 维护关系信息
     */
    public function findCorrelation()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->disService->findCorrelation($params['id']);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 更新用户状态 - 锁定 / 启用
     */
    public function updateUserStatus()
    {
        $valida = $this->validateCheck($params = $this->request->all(),
            [
                'id'       => 'int|required',
                'isEnable' => 'int|between:0,1',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->userService->updateUserStatus($params['id'], $params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 查看团队结构(树状结构)
     * @return \App\Http\Base\Controllers\json
     */
    public function scanTeam()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['teamId' => 'int|required']
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->teamService->getTeamTree($params['teamId']);

        return $this->response($result);
    }

    /**
     * 团队列表
     * @return \App\Http\Base\Controllers\json
     */
    public function teamList()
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

        if ($valida !== TRUE) return $this->response([], $valida, 400);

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
                'teamId'        => 'required|int',
                'teamName'      => 'required',
                'managerId'     => 'int',
                'description'   => '',
                'announcement'  => '',
                'teamAltitude'  => 'int',
                'rewardSetting' => '',
                'rewardType'    => 'required'
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->teamService->saveTeam($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 设定Team管理者
     */
    public function setTeamManager()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'teamId'    => 'required|int',
                'managerId' => 'required|int'
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->teamService->setTeamManager($params['teamId'], $params['managerId']);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 查看指定用户团队
     */
    public function getTeamByUser()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->teamService->getTeamByUser($params['userId']);

        return $this->response($result);
    }

    /**
     * 获取团队选择列表
     */
    public function getTeamSelect()
    {
        $params = $this->request->input();

        $teamName = isset($params['teamName']) ?? '';

        $result = $this->teamService->getTeamSelect($teamName);

        return $this->response($result);
    }

    /**
     * 设置商品、招C等渠道各个角色对应的佣金
     * @return \App\Http\Base\Controllers\json
     */
    public function creditsSetting()
    {
        $params = $this->validate($this->request,
            [
                'itemId'          => 'int|required',
                'title'           => 'required',
                'detailUrl'       => '',
                'thumbImg'        => '',
                'type'            => 'required',
                'scoreArr'        => 'required',
                'roleCategoryArr' => ''
            ], [
                'scoreArr.required' => '佣金设置不能为空'
            ]
        );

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

        if ($valida !== TRUE) return $this->response([], $valida, 400);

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


    /**
     * 删除商品佣金配置
     */
    public function delCreditsItem()
    {
        $params = $this->request->input();

        $valida = $this->validateCheck($params,
            [
                'itemId' => 'int|required',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->creditsService->delCreditsItem($params['itemId']);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 检查品牌活动医生资格信息
     */
    public function checkDocVaccineIdentity()
    {
        $params = $this->request->input();

        $valida = $this->validateCheck($params,
            [
                'docAccountId' => 'required',
                'brand'        => 'required',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->disService->checkDocBrandVaccineIdentity($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

}
