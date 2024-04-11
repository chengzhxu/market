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
use App\Http\Index\V1\Services\Activity\CgmService;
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
        if ( !empty($this->request->qyWechatUser)) {
            $user = (new UsersService())->getUserItem(['mobile' => $this->request->qyWechatUser->mobile, 'is_enable' => 1]);
        } else if ( !empty($this->request->ylyAuthUser)) {
            if (empty($this->request->ylyAuthUser['accountId'])) {
                // 中台过来没有用户信息 登录
                $url = config('yly.officetmpapp.host') . '/main/sfe/wxLogin';
                header("Location: $url");
                lumenExit();
            } else {
                $user = (new UsersService())->getUserItem([['account_id', '=' , $this->request->ylyAuthUser['accountId']], ['is_enable', '=', 1], ['role_id', '!=', 1]]);
            }
        }
        if ( !empty($user)) {
            $this->sfeUser = $user;
        } else {
            $url = config('yly.officetmpapp.host') . '/main/sfe/authority';
            header("Location: $url");
            lumenExit();
        }
    }

    /**
     * 移动端入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function index()
    {
        $url = config('yly.officetmpapp.host') . '/main/sfe/index';

        return redirect($url);
    }

    public function mychp()
    {
        $url = config('yly.officetmpapp.host') . '/main/sfe/hcp';

        return redirect($url);
    }

    public function mysalary()
    {
        $url = config('yly.officetmpapp.host') . '/main/sfe/commission';

        return redirect($url);
    }

    /**
     * 个人信息
     * @return \App\Http\Base\Controllers\json
     */
    public function userInfo()
    {
        $result = $this->userService->getUserInfo(['userId' => $this->sfeUser->id]);

        return $this->camelResponse($result);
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
        $result = $this->userService->getUserRecruitCode($this->sfeUser->id);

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

        $result = $this->disService->getHcpListByAccount($this->sfeUser->id, $params);

        return $this->response($result);
    }

    /**
     * 我的团队
     */
    public function myTeam()
    {
        $result = $this->teamService->findTeamByAccount($this->sfeUser->id);

        return $this->response($result);
    }

    /**
     * 获取团队下级成员
     * @return \App\Http\Base\Controllers\json
     */
    public function getRetinue()
    {
        $params = $this->validate($this->request, [
            'parentId' => 'int|required',
        ]);

        $params['userId'] = $this->sfeUser->id;

        $result = $this->teamService->getTeamRetinue($params);

        return $this->response($result);
    }

    /**
     * 根据不同的类型获取团队配置
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRewardSetting()
    {
        $params = $this->validate($this->request, [
            'rewardType' => 'required',
        ]);

        $params['userId'] = $this->sfeUser->id;

        $result = $this->teamService->getTeamRewardSetting($params);

        return $this->camelResponse($result);
    }

    /**
     * 设置团队佣金
     */
    public function setTeamReward()
    {
        $params = $this->validate($this->request, [
            'rewardType'    => 'required',
            'rewardSetting' => 'required',
            'teamId'        => 'required',
        ]);

        $result = $this->teamService->setTeamReward($this->sfeUser->id, $params);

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
            'page'      => 'int',
            'pageSize'  => 'int',
            'type'      => 'int',
            'startTime' => '',
            'endTime'   => ''
        ]);

        $params['userId'] = $this->sfeUser->id;

        $res = (new CreditsService())->getMyCreditsLog($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 硅基活动数据总览
     */
    public function cgmDataOverView()
    {
        $params           = $this->request->input();
        $params['userId'] = $this->sfeUser->id;

        $data = (new CgmService())->cgmOverView($params);

        return $this->response($data);
    }

    /**
     * 硅基活动数据列表
     */
    public function cgmDataList()
    {
        $params           = $this->request->input();
        $params['userId'] = $this->sfeUser->id;

        $data = (new CgmService())->cgmDataList($params);

        return $this->response($data);
    }

    /**
     * 销售团队行为数据统计
     */
    public function myTeamDataList()
    {
        $params           = $this->request->input();
        $params['userId'] = $this->sfeUser->id;

        $data = (new CgmService())->getTeamDataList($params);

        return $this->response($data);
    }

    /**
     * 销售提现申请
     */
    public function withdraw()
    {
        $params = $this->request->input();
        $result = (new CgmService())->withdraw($params, $this->sfeUser->id);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 获取订单统计
     * @return \App\Http\Base\Controllers\json
     */
    public function getRewardStat()
    {
        $params           = $this->request->input();
        $params['userId'] = $this->sfeUser->id;

        $res = (new CreditsService())->statistics($params);

        return $this->response($res);
    }

    /**
     * 获取小程序海报
     * $type  标识需要获取哪个小程序的海报
     * @return \App\Http\Base\Controllers\json
     */
    public function getMiniPoster()
    {
        $params = $this->validate($this->request, [
            'type' => 'required',
        ]);

        $params['userId'] = $this->sfeUser->id;

        $res = (new UsersService())->getMiniRecruitPoster($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }
}
