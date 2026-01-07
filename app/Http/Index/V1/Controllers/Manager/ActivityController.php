<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  Activity.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 10:16
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Activity\DocInviteService;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\ActivityService;

class ActivityController extends BaseController
{
    private $request;
    private $activityService;

    public function __construct(Request $Request, ActivityService $activityService)
    {
        $this->request         = $Request;
        $this->activityService = $activityService;
    }

    //创建活动商品
    public function createSubActivityGoods()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params,
            'periodsId,goodsId,lotteryTime,lotteryType,lotteryAsset,assetNumber,sort,receiveEndtime,lotteryAmount,title,content,picUrl'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = $this->activityService->storeActivityGoods($params);

        return $this->response([], $data['msg'], $data['code']);
    }

    /**
     * 获取活动商品列表
     * @return \App\Http\Base\Controllers\json
     */
    public function subActivityGoodsItems()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'periodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = $this->activityService->getActivityGoods($params);

        return $this->response($data['data'], $data['msg'], $data['code']);
    }

    /**
     * 获取活动商品详情
     * @return \App\Http\Base\Controllers\json
     */
    public function subActivityGoodsItem()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'subGoodsId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = $this->activityService->getActivityGoodsInfo($params);

        return $this->response($data['data'], $data['msg'], $data['code']);
    }

    /**
     * 修改活动商品
     * @return \App\Http\Base\Controllers\json
     */
    public function updateSubActivityGoods()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params,
            'subGoodsId'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = $this->activityService->updateActivityGoods($params);

        return $this->response([], $data['msg'], $data['code']);
    }


    /**
     * 修改活动商品
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function updateGoodsStatus()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params,
            'subGoodsId'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = $this->activityService->updateGoodsStatus($params);

        return $this->response([], $data['msg'], $data['code']);
    }


    /**
     * 医生邀请医生活动详情
     * @return \App\Http\Base\Controllers\json
     */
    public function docInviteActivityItem()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'activityId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = (new DocInviteService())->activityItem($params);

        return $this->camelResponse($data);
    }


    /**
     * 医生邀请医生活动列表
     * @return \App\Http\Base\Controllers\json
     */
    public function docInviteActivityList()
    {
        $params = $this->request->input();

        $data = (new DocInviteService())->activityItems($params);

        return $this->camelResponse($data);
    }


    /**
     * 创建医生邀请医生活动
     * @return \App\Http\Base\Controllers\json
     */
    public function createDocInviteActivity()
    {
        $params = $this->request->json()->all();
        $valida = $this->validateCheck($params, 'title,rulesArr,startTime,endTime');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = (new DocInviteService())->saveActivity($params);

        return $this->response([], $data['msg'], $data['code']);
    }


    /**
     * 修改医生邀请医生活动
     * @return \App\Http\Base\Controllers\json
     */
    public function saveDocInviteActivity()
    {
        $params = $this->request->json()->all();
        $valida = $this->validateCheck($params, 'id,title,rulesArr,startTime,endTime');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = (new DocInviteService())->saveActivity($params);

        return $this->response([], $data['msg'], $data['code']);
    }

    /**
     * 活动记录
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDocInviteLos()
    {
        $params = $this->request->input();

        $data = (new DocInviteService())->inviteLogs($params);

        if ( !empty($data['list'])) {
            foreach ($data['list'] as &$v) {
                $v->inviter_account_id = (string)$v->inviter_account_id;
            }
        }

        return $this->camelResponse($data);
    }
}