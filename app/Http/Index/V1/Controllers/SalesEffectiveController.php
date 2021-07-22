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
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\SFE\CreditsService;
use App\Http\Index\V1\Services\SFE\UsersService;

class SalesEffectiveController extends BaseController
{
    private $request;
    private $disService;
    protected $sfeUser;

    public function __construct(Request $Request, DistributionService $disService)
    {
        $this->request    = $Request;
        $this->disService = $disService;
        $qyWechatUser     = $this->request->qyWechatUser;
        $user             = (new UsersService())->getUserItem(['mobile' => $qyWechatUser->mobile]);

        if (!empty($user)) {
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
     * HCP扫码后访问的地址
     * @return \App\Http\Base\Controllers\json
     */
    public function scanResult()
    {
        $accountId = (isset($this->request->ylyAuthUser) && $this->request->ylyAuthUser['accountId']) ? $this->request->ylyAuthUser['accountId'] : 0;  // 当前用户
        if ( !$accountId) {
            return self::response([], '当前用户解析失败', 400);
        }

        $valida = $this->validateCheck($params = $this->request->input(),
            ['userId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        $result = $this->disService->bindDistribution($params['userId'], $accountId);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 我的HCP列表
     * @return \App\Http\Base\Controllers\json
     */
    public function myHcpList()
    {
        $accountId = (isset($this->request->ylyAuthUser) && $this->request->ylyAuthUser['accountId']) ? $this->request->ylyAuthUser['accountId'] : 0;  // 当前用户
        if ( !$accountId) {
            return self::response([], '当前用户解析失败', 400);
        }

        $result = $this->disService->getHcpListByAccount($accountId);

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

        $user = $this->request->ylyAuthUser;
        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 71002);
        }
        $params['page']      = !empty($params['page']) ? $params['page'] : 1;
        $params['pageSize']  = !empty($params['pageSize']) ? $params['pageSize'] : 10;
        $params['accountId'] = $this->sfeUser->accountId;

        $res = (new CreditsService())->getMyCredits($params, TRUE);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }


}