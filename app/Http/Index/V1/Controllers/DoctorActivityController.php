<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\DoctorActivityService;
use App\Http\Index\V1\Services\Activity\DoctorActivitySquareService;
use App\Http\Index\V1\Services\Activity\PfizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DoctorActivityController extends BaseController
{
    private $request;
    private $service;

    public function __construct(Request $request, DoctorActivityService $service)
    {
        $this->request = $request;
        $this->service = $service;
    }

    /**
     * 获取医生运营活动详情
     */
    public function findDoctorActivityDetail()
    {
        $valida = $this->validateCheck($params = $this->request->input(), 'activityId');

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $params['accountId'] = $params['hcpAccountId'] ?? NULL;
        if ( !$params['accountId']) {
            if ( !empty($this->request->ylyAuthUser['accountId'])) $params['accountId'] = $this->request->ylyAuthUser['accountId'];
        }

        $result = $this->service->getDoctorActivityDetail($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 立即领奖 - 用户领取奖励
     */
    public function getReward()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            [
                'activityId' => 'required|int|gt:0',
                'stageId'    => 'required|int|gt:0',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $params['accountId'] = $params['hcpAccountId'] ?? NULL;
        if ( !$params['accountId']) {
            if ( !empty($this->request->ylyAuthUser['accountId'])) $params['accountId'] = $this->request->ylyAuthUser['accountId'];
        }

        $result = $this->service->doctorActivityReward($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 我的奖品列表
     */
    public function myRewards()
    {

        $accountId = $this->request->input('hcpAccountId') ?? NULL;
        if ( !$accountId) {
            $accountId = !empty($this->request->ylyAuthUser['accountId']) ? $this->request->ylyAuthUser['accountId'] : '';
        }

        $result = $this->service->myRewardList($accountId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 获取分享内容
     */
    public function getActivityShareInfo()
    {
        $activityId = $this->request->input('activityId') ?? 0;

        $result = (new DoctorActivityService())->getActivityShareInfo($activityId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 医生活动中心 - 活动列表
     */
    public function getSquareActivityList()
    {
        $result = (new DoctorActivitySquareService())->getSquareActivityList();

        return $this->response($result, '', 200);
    }

    /**
     * 医生活动中心 - 活动详情
     */
    public function findSquareActivity()
    {
        $activityId = $this->request->input('activityId') ?? 0;

        $result = (new DoctorActivitySquareService())->findSquareActivity($activityId);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 辉瑞保险项目 活动详情
     */
    public function findPfizerInsurance()
    {
        $docAccountId = $this->request->ylyAuthUser['accountId'];
        $result       = (new PfizerService())->findActivityInfo($docAccountId);
        $data         = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 辉瑞保险项目 用户参与记录
     */
    public function joinPfizerInsurance()
    {
        $params = $this->request->input();

        $result = (new PfizerService())->joinActivity($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        Log::info(__METHOD__, ['return' => $result]);

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 辉瑞保险项目 医生记录页面数据概览
     */
    public function docPfizerOverview()
    {
        $params                 = $this->request->input();
        $params['docAccountId'] = $this->request->ylyAuthUser['accountId'];

        $result = (new PfizerService())->pfizerOverview($params);

        return $this->response($result);
    }

    /**
     * 辉瑞保险项目 创建保单
     */
    public function createPfizerOrder()
    {
        $params = $this->request->input();

        $result = (new PfizerService())->createOrder($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        Log::info(__METHOD__, ['return' => $result]);

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 辉瑞保险项目 上传保单发票
     */
    public function uploadOrderInvoice()
    {
        $params = $this->request->input();

        $result = (new PfizerService())->uploadInvoice($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        Log::info(__METHOD__, ['return' => $result]);

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 辉瑞保险项目 审核保单发票
     */
    public function auditOrderInvoice()
    {
        $params = $this->request->input();

        $result = (new PfizerService())->auditInvoice($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        Log::info(__METHOD__, ['return' => $result]);

        return $this->response($data, $result['msg'], $result['code']);
    }

}
