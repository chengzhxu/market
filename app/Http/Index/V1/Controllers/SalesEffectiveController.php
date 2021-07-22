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
use App\Http\Index\V1\Services\SFE\DistributionService;
use App\Http\Index\V1\Services\SFE\TeamService;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\SFE\CreditsService;
use App\Http\Index\V1\Services\SFE\UsersService;

class SalesEffectiveController extends BaseController
{
    private $request;
    private $disService;
    private $sfeUserId;
    private $teamService;
    private $userService;

    public function __construct(Request $Request, DistributionService $disService, TeamService $teamService, UsersService $userService)
    {
        $this->request     = $Request;
        $this->disService  = $disService;
        $this->teamService = $teamService;
        $this->userService = $userService;
        $qyWechatUser      = $this->request->qyWechatUser;

        if ($user = (new UsersService())->getUserItem(['mobile' => $qyWechatUser->mobile])) {
            $this->sfeUserId = $user->id;
        } else {
            echo "暂无权限请联系管理员";
        }
    }

    /**
     * 移动端入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function index()
    {
        //@TODO 等待接入移动端地址
        print_r($this->request->qyWechatUser);
        exit;

        return redirect('https://www.doctopia.com.cn');
    }

    /**
     * 个人信息
     * @return \App\Http\Base\Controllers\json
     */
    public function userInfo()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $result = $this->userService->getUserByAccount($user['accountId']);

        return $this->response($result);
    }

    /**
     * 我的拜访码
     * @return \App\Http\Base\Controllers\json
     */
    public function myVisitQrcode()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $result = $this->userService->getUserQrCode($user['accountId']);

        return $this->response($result);
    }

    /**
     * HCP扫码后访问的地址
     * @return \App\Http\Base\Controllers\json
     */
    public function scanResult()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->disService->bindDistribution($params['userId'], $user['accountId']);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 我的HCP列表
     * @return \App\Http\Base\Controllers\json
     */
    public function myHcpList()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $params = $this->request->input();

        $result = $this->disService->getHcpListByAccount($user['accountId'], $params);

        return $this->response($result);
    }


    /**
     * 我的HCP列表
     * @return \App\Http\Base\Controllers\json
     */
    public function myTeam()
    {
        $user = $this->request->ylyAuthUser;

        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71001);
        }

        $result = $this->teamService->findTeamByAccount($user['accountId']);

        return $this->response($result);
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