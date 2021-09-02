<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  PartnerController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/4/20 18:02
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\MarketingAssistantService;

class PartnerController extends BaseController
{
    private $request;

    public function __construct(Request $Request)
    {
        $this->request = $Request;
    }

    /**
     * 获取海报图片
     * @return \App\Http\Base\Controllers\json
     */
    public function getQrcodePoster()
    {
        $params              = $this->request->input();
        $params['accountId'] = $this->request->ylyAuthUser['accountId'];
        $params['mobile']    = $this->request->ylyAuthUser['phone'];
        $params['type']      = isset($params['type']) ? $params['type'] : 1;
        $res                 = (new MarketingAssistantService())->getPosterUrl($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 查询参与状态
     * @return \App\Http\Base\Controllers\json
     */
    public function getAttendStatus()
    {
        $params              = $this->request->input();
        $params['accountId'] = $this->request->ylyAuthUser['accountId'];
        $params['type']      = isset($params['type']) ? $params['type'] : 1;
        $res                 = (new MarketingAssistantService())->getRate($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 轻咨询小程序查是是否参与喜宝活动
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function webCheckStatus()
    {
        $valida = $this->validateCheck($params = $this->request->input(), 'accountId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82007);
        }

        $params['type'] = 1;
        $res            = (new MarketingAssistantService())->getRate($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 获取获取二维码列表
     * @return \App\Http\Base\Controllers\json
     */
    public function getQrcodeList()
    {
        $params         = $this->request->input();
        $params['type'] = 1;

        $data = (new MarketingAssistantService())->qrcodeItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 喜宝招募记录列表
     */
    public function getHipplogList()
    {
        $params = $this->request->input();

        $data = (new MarketingAssistantService())->hippLogItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 通过待审核记录
     */
    public function inviteLogCheck()
    {
        $valida = $this->validateCheck($params = $this->request->input(), 'ids,type');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82001);
        }

        $params['ids'] = explode(',', ltrim($params['ids'], ','));

        $res = (new MarketingAssistantService())->checkHippLog($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 渠道码状态审核
     */
    public function partnerqrcodeCheck()
    {
        $valida = $this->validateCheck($params = $this->request->input(), 'id');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 82001);
        }

        $res = (new MarketingAssistantService())->checkQrcode(['id' => $params['id']]);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 拉取渠道招募日志
     * @return \App\Http\Base\Controllers\json
     */
    public function getInviteLog()
    {
        $params = $this->request->input();
        $res    = (new MarketingAssistantService())->getHippInviteLog($params);

        return $this->response($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 喜宝积分发放
     * @return \App\Http\Base\Controllers\json
     */
    public function jifenGrant()
    {
        $res = (new MarketingAssistantService())->hippJifenGrant();

        return $this->response($res['data'], $res['msg'], $res['code']);
    }
}