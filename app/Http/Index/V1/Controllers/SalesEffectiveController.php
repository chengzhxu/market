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
    private $teamService;
    private $userService;
    protected $sfeUser;

    public function __construct(Request $Request, DistributionService $disService, TeamService $teamService, UsersService $userService)
    {
        $this->request     = $Request;
        $this->disService  = $disService;
        $this->teamService = $teamService;
        $this->userService = $userService;
        $qyWechatUser      = $this->request->qyWechatUser;
        $user              = (new UsersService())->getUserItem(['mobile' => $qyWechatUser->mobile]);

        if ( !empty($user)) {
            $this->sfeUser = $user;
        } else {
            exit('暂无访问权限');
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
        $result = $this->userService->getUserByAccount($this->sfeUser->accountId);

        return $this->response($result);
    }

    /**
     * 我的拜访码
     * @return \App\Http\Base\Controllers\json
     */
    public function myVisitQrcode()
    {
        $result = $this->userService->getQrcodeByAccount($this->sfeUser->accountId);

        return $this->response($result);
    }

    /**
     * 我的招募码
     */
    public function myRecruitCode()
    {
        $result = $this->userService->getUserRecruitCode($this->sfeUser->accountId);

        return $this->response(isset($result['data']) ? $result['data'] : [], $result['msg'], $result['code']);
    }

    /**
     * 刷新拜访码
     */
    public function refreshMyVisitQrcode()
    {
        $result = $this->userService->getQrcodeByAccount($this->sfeUser->accountId);

        return $this->response($result);
    }

    /**
     * HCP扫码后访问的地址
     * @return \App\Http\Base\Controllers\json
     */
    public function scanResult()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->disService->bindDistribution($params, $this->sfeUser->accountId);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 我的活跃HCP个数
     */
    public function myHcpCounts()
    {
        $counts = $this->disService->getHcpCountsByAccount($this->sfeUser->accountId);

        return $this->response(['counts' => $counts]);
    }

    /**
     * 我的HCP列表
     * @return \App\Http\Base\Controllers\json
     */
    public function myHcpList()
    {
        $params = $this->request->input();

        $result = $this->disService->getHcpListByAccount($this->sfeUser->accountId, $params);

        return $this->response($result);
    }

    /**
     * 我的团队
     */
    public function myTeam()
    {
        $result = $this->teamService->findTeamByAccount($this->sfeUser->accountId);

        return $this->response($result);
    }

    /**
     * 设置团队佣金
     */
    public function setTeamReward()
    {
        $params = $this->request->json()->all();

        $result = $this->teamService->setTeamReward($this->sfeUser->accountId, $params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 我的佣金
     * @return \App\Http\Base\Controllers\json
     */
    public function myReward()
    {
        $params['accountId'] = $this->sfeUser->accountId;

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

        $params['page']      = !empty($params['page']) ? $params['page'] : 1;
        $params['pageSize']  = !empty($params['pageSize']) ? $params['pageSize'] : 10;
        $params['accountId'] = $this->sfeUser->accountId;

        $res = (new CreditsService())->getMyCredits($params, TRUE);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }


}