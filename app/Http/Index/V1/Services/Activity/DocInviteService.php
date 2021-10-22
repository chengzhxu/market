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

use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\DocInviteActivityModel;
use App\Http\Index\V1\Models\Activity\DocInviteLogModel;
use Illuminate\Support\Facades\Redis;

class DocInviteService
{
    const  BUSINESSID = 3;

    public function saveActivity(array $params)
    {

    }


    public function activityItems(array $params)
    {

    }


    public function activityItem(array $params)
    {
        $filter = ['id' => $params['itemId']];

        $model = new DocInviteActivityModel();
        $item = $model->first($filter);

        return $item;
    }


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

}