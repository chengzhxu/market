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
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\SFE\DistributionService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\DocInviteActivityModel;
use App\Http\Index\V1\Models\Activity\DocInviteLogModel;
use Illuminate\Support\Facades\Redis;
use function PHPSTORM_META\elementType;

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
            'title'          => $params['title'],
            'share_title'    => $params['shareTitle'],
            'desc'           => $params['desc'],
            'share_thumbimg' => $params['shareThumbimg'],
            'start_time'     => $params['startTime'],
            'end_time'       => $params['endTime'],
        ];

        $model = new DocInviteActivityModel();
        foreach ($params['rulesArr'] as $v) {
            $rules[$v['departmentId']] = $v;
        }

        $data['rules'] = json_encode($rules, 256);

        if ( !empty($params['id'])) {
            $item = $model->first(['id' => $params['id']]);

            if (strtotime($item->end_time) < time()) {
                return ['code' => 41001, 'msg' => '活动已结束不允许编辑', 'data' => []];
            }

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
        !empty($params['title']) && $filter['title'] = $params['title'];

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
        $filter = ['id' => $params['activityId']];

        $model = new DocInviteActivityModel();
        $item  = $model->first($filter);

        if ( !empty($item)) {
            if ( !empty($params['isMobile'])) {
                $item->isOver = strtotime($item->end_time) < time() ? TRUE : FALSE;
                $rulesText    = [];
                foreach (json_decode($item->rules, TRUE) as $k => $v) {
                    $rulesText[$v['score']][] = $v['departmentName'];
                }

                foreach ($rulesText as $k => $v) {
                    $item->rulesArr[] = [
                        'score' => $k,
                        'text'  => "在" . implode('、', $v) . "，可得{$k}学分"
                    ];
                }
            } else {
                $item->rulesArr = array_values(json_decode($item->rules, TRUE));
            }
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

        !empty($params['inviterAccountId']) && $filter[] = ['inviter_account_id', '=', $params['inviterAccountId']];
        !empty($params['inviterMobile']) && $filter[] = ['inviter_mobile', '=', $params['inviterMobile']];
        !empty($params['activityId']) && $filter[] = ['activity_id', '=', $params['activityId']];
        !empty($params['status']) && $filter[] = ['status', '=', $params['status']];
        !empty($params['mobile']) && $filter[] = ['mobile', '=', $params['mobile']];
        !empty($params['realName']) && $filter[] = ['real_name', 'like', "%{$params['realName']}%"];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        if ( !empty($params['createTime'])) {
            $filter[] = ['create_time', '>=', $params['createTime'][0]];
            $filter[] = ['create_time', '<=', $params['createTime'][1]];
        }

        $middleService = new MiddleService();
        $model         = new DocInviteLogModel();
        $items         = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count         = $model->count($filter);

        foreach ($items as &$v) {
            if ( !empty($v->account_id)) {
                $middleDocInfo = $middleService->getMiddleDocInfo($v->account_id);
                if ( !empty($middleDocInfo)) {
                    !empty($middleDocInfo['avatar']) && $v->avatar = $middleDocInfo['avatar'];

                    if ($v->status < 5) {
                        $this->syncVerifyStatus($middleDocInfo['verifyStatus'], $v->status, $v->id);
                    }
                }
            }
        }

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 我的邀请记录
     * @param array $params
     * app审核状态verifyStatus 0初始,1待审核,2审核失败,3审核通过
     * @return array
     */
    public function myInviteUsers(array $params)
    {
        if (empty($params['accountId'])) {
            return [];
        }

        $filter   = [];
        $filter[] = ['activity_id', '=', $params['activityId']];
        $filter[] = ['inviter_account_id', '=', $params['accountId']];
        $filter[] = ['status', '<>', 10];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $model         = new DocInviteLogModel();
        $columns       = ['id', 'real_name', 'mobile', 'create_time', 'status', 'score', 'account_id'];
        $items         = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id', $columns);
        $count         = $model->count($filter);
        $middleService = new  MiddleService();

        foreach ($items as &$v) {
            $v->avatar = "https://appimg.doctopia.com.cn/goodsposter/docinvite-defulthead.png";

            if ( !empty($v->account_id)) {
                $middleDocInfo = $middleService->getMiddleDocInfo($v->account_id);
                if ( !empty($middleDocInfo)) {
                    !empty($middleDocInfo['avatar']) && $v->avatar = $middleDocInfo['avatar'];

                    if ($v->status < 5) {
                        $this->syncVerifyStatus($middleDocInfo['verifyStatus'], $v->status, $v->id);
                    }
                }
            }

            $v->mobile = substr_replace($v->mobile, '****', 3, 4);
            $v->remark = $this->inviteSatusRemark($v->status);

            if ($v->status == 8) {
                $v->remark = "+{$v->score}学分";
            }
        }

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    public function syncVerifyStatus($verifyStatus, &$status, $id)
    {
        $beginStatus = $status;

        if ($verifyStatus == 0) {
            $status = 2;
        } else if ($verifyStatus == 1) {
            $status = 3;
        } else if ($verifyStatus == 2) {
            $status = 4;
        }

        if ($beginStatus != $status) {
            (new DocInviteLogModel())->modifyStatus(['status' => $status], $id);
        }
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

        $middleService = new  MiddleService();
        $logModel      = new DocInviteLogModel();
        $acModel       = new DocInviteActivityModel();

        $activity = $acModel->first(['id' => $params['activityId']]);

        if (empty($activity)) {
            return ['code' => 41018, 'msg' => '活动不存在', 'data' => []];
        }

        $checkCode = $middleService->verifySmsCode($params['mobile'], $params['verificationcode']);
        if ($checkCode == FALSE) {
            return ['code' => 41017, 'msg' => '请填写正确的验证码', 'data' => []];
        }

        $data = [
            'activity_id'        => $params['activityId'],
            'mobile'             => $params['mobile'],
            'real_name'          => $params['realName'],
            'inviter_account_id' => $params['inviterId'],
            'status'             => 1
        ];

        $inviterDoc = $middleService->getMiddleDocInfo($params['inviterId']);
        if ( !empty($inviterDoc)) {
            $data['inviter_mobile'] = $inviterDoc['phone'];
        }

        $isRegister = 0;
        $middleUser = $middleService->getMiddleUserByMobile($params['mobile']);
        !empty($middleUser['data']['id']) && $data['account_id'] = $middleUser['data']['id'];

        $middlDoc = [];
        if ( !empty($middleUser) && !empty($middleUser['data']['id'])) {
            $middlDoc = $middleService->getMiddleDocInfo($middleUser['data']['id']);
            if ( !empty($middlDoc)) {
                $isRegister = 1;
            }
        }

        $userLog = $logModel->first([
            'activity_id'        => $params['activityId'],
            'mobile'             => $params['mobile'],
            'inviter_account_id' => $params['inviterId']
        ]);

        if(!empty($userLog)){
            return ['code' => 200, 'msg' => 'success', 'data' => ['isRegister' => $isRegister]];
        }

        if (strtotime($activity->end_time) < time()) {
            $data['status'] = 10;
        } else if ( !empty($logModel->first(['activity_id' => $params['activityId'], 'mobile' => $params['mobile']]))) {
            $data['status'] = 7;
        } else if ( !empty($middlDoc)) {
            $data['status'] = 6;
        }

        $id = $logModel->addDataGetId($data);

        if ( !$id) {
            return ['code' => 41017, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        if ($data['status'] != 10) {
            $targetUrl = config('yly.officetmpapp.host') . "/main/doctor-invite/index?activityId={$params['activityId']}";

            $pushData = [
                'accountId' => $params['inviterId'],
                'link'      => $targetUrl,
                'realName'  => $params['realName'],
            ];

            $middleService->pushJiguangMsg($pushData, 'PS_DOCTINVITE_RERUIT', 'doctor');
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['isRegister' => $isRegister]];
    }

    /**
     * 生成医生邀请医生海报
     * @param array $params
     * @return array
     */
    public
    function userShareData(array $params)
    {
        if (empty($params['accountId'] || empty($params['activityId']))) {
            return ['data' => [], 'code' => 62016, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $middleService = new MiddleService();
        $qrcodeModel   = new PartnerQrcodeModel();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['accountId']);

        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
            return ['data' => [], 'code' => 76003, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $activity = (new DocInviteActivityModel())->first(['id' => $params['activityId']]);

        if (empty($activity)) {
            return ['data' => [], 'code' => 76004, 'msg' => '活动不存在'];
        }

        $realName  = urlencode(mb_substr($middleDocInfo['realName'], 0, 1));
        $targetUrl = config('yly.officetmpapp.host') . '/main/doctor-invite/register';
        $targetUrl .= "?activityId={$params['activityId']}&inviterId={$params['accountId']}&realName={$realName}";
        $shareData = [
            'title'  => $activity->share_title,
            'desc'   => $activity->desc,
            'imgUrl' => $activity->share_thumbimg,
            'link'   => $targetUrl
        ];

        $qrcodeId = md5($targetUrl);
        $item     = $qrcodeModel->first(['account_id' => $params['accountId'], 'type' => 4, 'qrcode_id' => $qrcodeId]);

        if ( !empty($item) && !empty($item->poster_url)) {
            $shareData['posterUrl'] = $item->poster_url;

            return ['data' => $shareData, 'code' => 200, 'msg' => 'success'];
        }

        $imgParams = [
            'targetUrl' => $targetUrl,
            'masterImg' => 'https://appimg.doctopia.com.cn/goodsposter/docinviteMaterImg.png'
        ];

        $data = [
            'account_id'  => $params['accountId'],
            'mobile'      => $middleDocInfo['phone'],
            'user_name'   => $middleDocInfo['realName'],
            'type'        => 4,
            'attend_time' => date("Y-m-d H:i:s"),
        ];

        $url = (new ImageHelperService())->getDocInvitePosterImage($imgParams);

        if (empty($url) || $url['code'] != 200) {
            return ['data' => [], 'code' => 62019, 'msg' => '系统繁忙请稍后再试'];
        }
        $data['qr_code']    = $url['data']['posterUrl'];
        $data['poster_url'] = $url['data']['posterUrl'];
        $data['qrcode_id']  = $qrcodeId;
        $qrcodeModel->addDataGetId($data);
        $shareData['posterUrl'] = $url['data']['posterUrl'];

        return ['data' => $shareData, 'code' => 200, 'msg' => 'success'];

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

    /**
     * 二级审核通过发放学分
     * @param int $accountId
     * @return array
     */
    public function makeInviteScore($accountId)
    {
        $middleService = new MiddleService();
        $middleDocInfo = $middleService->getMiddleDocInfo($accountId);

        if (empty($middleDocInfo)) {
            return ['data' => [], 'code' => 62020, 'msg' => '您还未注册布谷医生，暂不能参加此活动'];
        }

        $logMode = new DocInviteLogModel();
        $log     = $logMode->getItem(['l.mobile' => $middleDocInfo['phone']], ['l.id', 'asc']);

        if (empty($log)) {
            return ['data' => [], 'code' => 62021, 'msg' => 'HCP未参加活动'];
        }

        if (strtotime($log->end_time) < strtotime($middleDocInfo['createTime'])) {
            return ['data' => [], 'code' => 62022, 'msg' => '活动已结束'];
        }

        $inheritRes = (new DistributionService())->inheritDpDistrbution($log->inviter_account_id, $accountId);
        Log::info('inheritDpDistrbution', ['params' => [$log->inviter_account_id, $accountId], 'res' => $inheritRes]);

        if ($log->score > 0 || in_array($log->status, [5, 6, 8, 9])) {
            return ['data' => [], 'code' => 62024, 'msg' => '学分已发放'];
        }

        $rules = json_decode($log->rules, TRUE);
        if ( !array_key_exists($middleDocInfo['firstLevelDepartmentCode'], $rules)) {

            $setData = [
                'status'     => 5,
                'account_id' => $accountId
            ];

            $logMode->modifyStatus($setData, $log->id);

            return ['data' => [], 'code' => 62025, 'msg' => '不符合活动规则'];
        }

        $jifenParams = [
            'module'     => 'market',
            'account_id' => $log->inviter_account_id,
            'store_id'   => 77,
            'uniqueId'   => $accountId . '-docinvite',
            'score'      => $rules[$middleDocInfo['firstLevelDepartmentCode']]['score'],
            'remark'     => "name={$middleDocInfo['realName']};被邀请的医生审核通过",
        ];

        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        if ($jifenRes['code'] == 200) {
            $setData = [
                'status'     => 8,
                'account_id' => $accountId,
                'score'      => $rules[$middleDocInfo['firstLevelDepartmentCode']]['score']
            ];

            $logMode->modifyStatus($setData, $log->id);
            $targetUrl = config('yly.officetmpapp.host') . "/main/doctor-invite/index?activityId={$log->activity_id}";

            $pushData = [
                'accountId' => $log->inviter_account_id,
                'link'      => $targetUrl,
                'realName'  => $middleDocInfo['realName'],
            ];

            $middleService->pushJiguangMsg($pushData, 'PS_DOCTINVITE_SCORE', 'doctor');

        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 用户注销回收学分
     * @param int $accountId
     * @return array
     */
    public
    function regainScore($accountId)
    {
        $logMode = new DocInviteLogModel();

        $log = $logMode->first([
            ['account_id', '=', $accountId],
            ['score', '>', 0]
        ]);
        if (empty($log)) {
            return ['data' => [], 'code' => 62025, 'msg' => '未找到已发放的学分记录'];
        }

        $jifenParams = [
            'module'     => 'market',
            'account_id' => $log->inviter_account_id,
            'store_id'   => 77,
            'uniqueId'   => $accountId . '-docinvite',
            'score'      => $log->score,
            'remark'     => "name={$log->real_name};被邀请的医生注销回收学分",
        ];

        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams, 0);

        if ($jifenRes['code'] == 200) {
            $setData = ['status' => 9, 'score' => 0];
            $logMode->modifyStatus($setData, $log->id);
        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /***
     * 处理中台用户创建
     * @param array $params
     * @return array
     */
    public
    function milddleUserRegister(array $params)
    {
        if (empty($params['mobile']) || empty($params['accountId'])) {
            return ['data' => [], 'code' => 62026, 'msg' => '参数传入失败'];
        }

        (new DocInviteLogModel())->updateDataKV(['mobile' => $params['mobile']], ['account_id' => $params['accountId']]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    private
    function inviteSatusRemark($status)
    {
        $remark = [
            1  => '未注册',
            2  => '未认证',
            3  => '认证审核中',
            4  => '未通过审核',
            5  => '不符合活动规则',
            6  => '邀请前已注册',
            7  => '已被他人邀请',
            8  => '学分已发放',
            9  => '账号注销，学分已扣除',
            10 => '活动已结束'
        ];

        return $remark[$status];
    }
}