<?php

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\DoctorActivityService;
use App\Http\Index\V1\Services\Activity\DoctorActivitySquareService;
use Illuminate\Http\Request;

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
     * 医生运营活动列表
     */
    public function getDoctorActivityList()
    {
        $params = $this->request->input();

        $result = $this->service->getDoctorActivityList($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }

    /**
     * 医生运营活动枚举选择信息
     */
    public function getDoctorActivityEnumList()
    {
        $data = $this->service->selfEnumList();

        return $this->response($data, '', 200);
    }


    /**
     * 创建医生运营活动
     */
    public function createDoctorActivity()
    {
        $params    = $this->request->json()->all();
        $saberUser = $this->request->saberUser;

        $valida = $this->validateCheck($params,
            [
                'title'           => 'required',
                'remark'          => '',
                'description'     => 'required',
                'shareThumbImg'   => 'required',
                'rulesText'       => 'required',
                'rewardingType'   => 'required|int|gt:0|lt:3',
                'startTime'       => 'required',
                'endTime'         => 'required',
                'rewardStartTime' => '',                    //开始领奖时间
                'lastTime'        => 'required',            //领奖截止时间
                'isShow'          => 'int|gt:0|lt:3',
                'detailUrl'       => '',                      //活动详情地址
                'headerFiles'     => '',                      //头部 Banner
                'footFiles'       => '',                      //底部 Banner
                'picImg'          => 'required',              //背景图
                'myrewardImg'     => 'required',              //我的奖品背景图
                'receiveImg'      => 'required',              //【立即领奖】 按钮背景图
                'rulesImg'        => 'required',              //活动规则背景图
                'stageData'       => ''                       //活动阶段
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $params['managerName'] = !empty($saberUser['real_name']) ? $saberUser['real_name'] : '';
        $params['managerId']   = !empty($saberUser['user_id']) ? $saberUser['user_id'] : 0;
        $result                = $this->service->createDoctorActivity($params);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 获取指定医生运营活动详情
     */
    public function findDoctorActivityInfo()
    {
        $id = $this->request->input('id') ?? 0;

        $result = $this->service->findDoctorActivity($id);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 更新医生运营活动
     */
    public function updateDoctorActivity()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'id'              => 'required|int|gt:0',
                'title'           => 'required',
                'remark'          => 'required',
                'description'     => 'required',
                'shareThumbImg'   => 'required',
                'rulesText'       => 'required',
                'rewardingType'   => 'required|int|gt:0|lt:3',
                'startTime'       => 'required',
                'endTime'         => 'required',
                'rewardStartTime' => '',                    //开始领奖时间
                'lastTime'        => 'required',            //领奖截止时间
                'isShow'          => 'int|gt:0|lt:3',
                'detailUrl'       => '',                      //活动详情地址
                'headerFiles'     => '',                      //头部 Banner
                'footFiles'       => '',                      //底部 Banner
                'picImg'          => 'required',              //背景图
                'myrewardImg'     => 'required',              //我的奖品背景图
                'receiveImg'      => 'required',              //【立即领奖】 按钮背景图
                'rulesImg'        => 'required',              //活动规则背景图
                'stageData'       => ''                       //活动阶段
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->service->updateDoctorActivity($params);

        return $this->response([], $result['msg'], $result['code']);
    }

    /**
     * 医生运营活动上下架
     */
    public function updateDoctorActivityShow()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            [
                'id'     => 'required|int|gt:0',
                'isShow' => 'required|int|gt:0|lt:3',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = $this->service->updateDoctorActivityShowStatus($params['id'], $params['isShow']);

        return $this->response([], $result['msg'], $result['code']);
    }


    private function doctorActivityValidateMsg(): array
    {
        return [
            'title.required'         => '标题不能为空',
            'remark.required'        => '备注不能为空',
            'description.required'   => '描述不能为空',
            'shareThumbImg.required' => '分享图片不能为空',
            'rulesText.required'     => '活动规则不能为空',
            'rewardingType.required' => '活动类型不能为空',
            'rewardingType.integer'  => '活动类型必须为整型',
            'startTime.required'     => '开始时间不能为空',
            'endTime.required'       => '结束时间不能为空',
            'lastTime.required'      => '最后领奖时间不能为空',
        ];
    }


    /**
     * 医生活动中心活动列表
     */
    public function getSquareDoctorActivityList()
    {
        $params = $this->request->input();

        $result = (new DoctorActivitySquareService())->getDoctorActivityList($params);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 医生活动中心枚举选择信息
     */
    public function getSquareDoctorActivityEnumList()
    {
        $data = (new DoctorActivitySquareService())->selfEnumList();

        return $this->response($data, '', 200);
    }


    /**
     * 创建医生活动中心活动
     */
    public function createSquareDoctorActivity()
    {
        $params    = $this->request->input();
        $saberUser = $this->request->saberUser;

        $valida = $this->validateCheck($params,
            [
                'title'       => 'required',
                'description' => '',
                'type'        => 'required|int|gt:0|lt:3',
                'startTime'   => '',
                'endTime'     => '',
                'isShow'      => 'required|int|gt:0|lt:3',
                'picUrl'      => 'required',
                'targetUrl'   => 'required',
                'sort'        => 'required|int|gt:0',
                'buttonDesc'  => '',                            //按钮文字
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $params['managerName'] = !empty($saberUser['real_name']) ? $saberUser['real_name'] : '';
        $params['managerId']   = !empty($saberUser['user_id']) ? $saberUser['user_id'] : 0;
        $result                = (new DoctorActivitySquareService())->createDoctorActivity($params);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 获取指定医生活动中心活动详情
     */
    public function findSquareDoctorActivityInfo()
    {
        $id = $this->request->input('id') ?? 0;

        $result = (new DoctorActivitySquareService())->findDoctorActivity($id);
        $data   = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }


    /**
     * 更新医生活动中心活动
     */
    public function updateSquareDoctorActivity()
    {
        $params = $this->request->input();

        $valida = $this->validateCheck($params,
            [
                'id'          => 'required|int|gt:0',
                'title'       => 'required',
                'description' => 'required',
                'type'        => 'required|int|gt:0|lt:3',
                'startTime'   => 'required',
                'endTime'     => 'required',
                'isShow'      => 'int|gt:0|lt:3',
                'picUrl'      => 'required',
                'targetUrl'   => 'required',
                'sort'        => 'int|gt:0',
                'buttonDesc'  => '',                            //按钮文字
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = (new DoctorActivitySquareService())->updateDoctorActivity($params);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 医生活动中心活动上下架
     */
    public function updateSquareDoctorActivityShow()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            [
                'id'     => 'required|int|gt:0',
                'isShow' => 'required|int|gt:0|lt:3',
            ]
        );

        if ($valida !== TRUE) return $this->response([], $valida, 400);

        $result = (new DoctorActivitySquareService())->updateActivityShowStatus($params['id'], $params['isShow']);

        return $this->response([], $result['msg'], $result['code']);
    }


    /**
     * 活动事件触发 - test
     */
    public function testActivityEvent()
    {
        $params = $this->request->input();

        if ( !empty($params['activityId'])) {
            $result = (new DoctorActivityService())->addActivityRecord($params);            //单个活动
        } else {
            $result = (new DoctorActivityService())->doctorJoinActivity($params);           //所有活动
        }

        $data = !empty($result['data']) ? $result['data'] : [];

        return $this->response($data, $result['msg'], $result['code']);
    }
}
