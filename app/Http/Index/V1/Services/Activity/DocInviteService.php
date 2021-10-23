<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DocInviteService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/10/21 15:43
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Market\PartnerQrcodeModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\DocInviteActivityModel;
use App\Http\Index\V1\Models\Activity\DocInviteLogModel;
use Illuminate\Support\Facades\Redis;

class DocInviteService
{
    const  BUSINESSID = 3;

    /**
     * 创建/修改活动
     * @param array $params
     * @return array
     */
    public function saveActivity(array $params)
    {
        $rules = [];
        $data  = [
            'title'      => $params['title'],
            'start_time' => $params['startTime'],
            'end_time'   => $params['endTime'],
        ];

        $model = new DocInviteActivityModel();
        foreach ($params['rulesArr'] as $v) {
            $rules[$v['departmentId']] = $v;
        }

        $data['rules'] = json_encode($rules);

        if ( !empty($params['id'])) {
            $model->updateDataKV(['id' => $params['id']], $data);
        } else {
            $model->addData($data);
        }

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }

    /**
     * 活动列表
     * @param array $params
     * @return array
     */
    public function activityItems(array $params)
    {
        $filter = [];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $model = new DocInviteActivityModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 活动详情
     * @param array $params
     * @return mixed
     */
    public function activityItem(array $params)
    {
        $filter = ['id' => $params['itemId']];

        $model = new DocInviteActivityModel();
        $item  = $model->first($filter);

        if ( !empty($item)) {
            $item->rules = json_decode($item->rules, TRUE);
        }

        return $item;
    }

    /**
     * 活动参与记录
     * @param array $params
     * @return array
     */
    public function inviteLogs(array $params)
    {
        $filter = [];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $model = new DocInviteLogModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 获取短信验证码
     * @param array $params
     * @return array
     */
    public function smsCode(array $params)
    {
        if ( !preg_match("/^1\d{10}$/", $params['mobile'])) {
            return ['code' => 41015, 'msg' => '请输入正确的手机号', 'data' => []];
        }

        $cacheKey = 'market:smsCode:' . $params['mobile'];
        if (Redis::exists($cacheKey)) {
            return ['code' => 41016, 'msg' => '验证码已发送,请稍等', 'data' => []];
        }

        $result = (new MiddleService())->getSmsCode($params['mobile']);

        if ($result == FALSE) {
            return ['code' => 41017, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        Redis::setex($cacheKey, 60, json_encode($result));

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }

    /**
     * 参加医生邀请医生活动
     * @param array $params
     * @return array
     */
    public function attendActivity(array $params)
    {
        if (empty($params['mobile']) || empty($params['verificationcode']) || empty($params['realName'])
            || empty($params['inviterId'])) {
            return ['code' => 41017, 'msg' => '参数错误,请检查', 'data' => []];
        }

        $checkCode = (new MiddleService())->verifySmsCode($params['mobile'], $params['verificationcode']);
        if ($checkCode == FALSE) {
            return ['code' => 41017, 'msg' => '请填写正确的验证码', 'data' => []];
        }

        $data = [
            'mobile'             => $params['mobile'],
            'real_name'          => $params['realName'],
            'inviter_account_id' => $params['inviterId']
        ];

        $model = new DocInviteLogModel();
        $id    = $model->addDataGetId($data);

        if ( !$id) {
            return ['code' => 41017, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }

    /**
     * 生成医生邀请医生海报
     * @param array $params
     * @return array
     */
    public function userPoster(array $params)
    {
        if (empty($params['accountId'] || empty($params['itemId']))) {
            return ['data' => [], 'code' => 62016, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $middleService = new MiddleService();
        $qrcodeModel   = new PartnerQrcodeModel();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['accountId']);

        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
            return ['data' => [], 'code' => 76003, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $item = $qrcodeModel->first(['account_id' => $params['accountId'], 'type' => 4]);

        if ( !empty($item) && !empty($item->poster_url)) {
            return ['data' => ['poster_url' => $item->poster_url], 'code' => 200, 'msg' => 'success'];
        }

    }


    /**
     * 查询是否展示邀请码界面
     * @param array $params
     * @return array
     */
    public function checkShowCode(array $params)
    {
        $data = ['isShowCode' => TRUE];

        if (empty($params['mobile'])) {
            return ['data' => $data, 'code' => 400, 'msg' => 'success'];
        }

        $item = (new DocInviteLogModel())->getItem(['l.mobile' => $params['mobile']]);

        if ( !empty($item) && $item->end_time > date("Y-m-d H:i:s")) {
            $data['isShowCode'] = FALSE;
        }

        return ['data' => $data, 'code' => 200, 'msg' => 'success'];
    }
}