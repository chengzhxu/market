<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\CgmService;
use Illuminate\Http\Request;

class CgmController extends BaseController
{
    private $request;
    private $service;

    public function __construct(Request $request, CgmService $service)
    {
        $this->request = $request;
        $this->service = $service;
    }


    /**
     * 获取硅基活动详情（医生端）
     */
    public function findCgmActivityInfo()
    {
        $docAccountId = $this->request->ylyAuthUser['accountId'];
        $result       = $this->service->findCgmActivityInfo($docAccountId);
        $data         = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 硅基活动用户参与记录（医生端）
     */
    public function getCgmActivityRecords()
    {
        $params                 = $this->request->input();
        $params['docAccountId'] = $this->request->ylyAuthUser['accountId'];

        $result = $this->service->getActivityHcpRecords($params);

        return $this->response($result);
    }

    /**
     * 绑定 hcp & 用户
     */
    public function bingCgmMember()
    {
        $params = $this->request->input();

        $result = $this->service->bindHcp($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 获取硅基任务列表（用户端）
     */
    public function getCgmTaskList()
    {
        $params = $this->request->input();

        $data = $this->service->getEduTaskList($params);

        return $this->response($data);
    }

    /**
     * 完成硅基任务（用户端）
     */
    public function completeCgmTask()
    {
        $params = $this->request->input();

        $result = $this->service->completeEduTask($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 硅基活动 - 激活设备
     */
    public function activateDevice()
    {
        $params       = $this->request->input();
        $appId        = $this->request->header('appId', '');
        $nonce        = $this->request->header('nonce', '');
        $signatureApp = $this->request->header('signature-app', '');

        $result = $this->service->activateCgmDevice($params, $appId, $nonce, $signatureApp);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 硅基活动数据总览（SFE）
     */
    public function cgmOverView()
    {

    }

    /**
     * 硅基活动数据详情（SFE）
     */
    public function cgmDataInfo()
    {

    }
}
