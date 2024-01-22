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

namespace App\Http\Index\V1\Services\Common;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class MiddleService
{
    private $mpconfig;

    public function __construct($config = [])
    {
        $this->mpconfig['appId']     = !empty($config['appId']) ? $config['appId'] : config('yly.wxconfig.consumer.appId');
        $this->mpconfig['mpAuthUrl'] = !empty($config['mpAuthUrl']) ? $config['mpAuthUrl'] : config('app.pushMsg.host');
    }

    /**
     * 请求中台接口
     * @params $apiurl
     * @params $params
     * @params string $apiVersion
     * @return array|bool|string
     */
    private function request($apiurl, $params, $requestType = 'post', $diyHeaer = [])
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = config('app.pushMsg.host') . $apiurl;
        }

        $header = [
            'Authorization: ' . config('app.pushMsg.auth')
        ];

        if ( !empty($diyHeaer)) {
            $header = array_merge($header, $diyHeaer);
        }

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $apiurl .= "?" . $params;
            }

            return httpCurl($apiurl, '', $header);
        }

        return httpPostJson($apiurl, $params, $header);
    }

    /**
     * 通过account_id 查询用户信息
     * @param $accountId
     * @return array|bool|string
     */
    public function getMiddleUser($accountId)
    {
        $result = $this->request('/yly-user/v1/users/queryUserByAccountId', ['accountId' => $accountId], 'get');
        $result = json_decode($result, TRUE);

        if (empty($result) || $result['code'] != 200) {
            Log::error('getMiddleUser', ['params' => $accountId, 'res' => $result]);

            return [];
        }

        return $result['data'];
    }

    /**
     * 发送赠送布谷花通知
     *
     * @param array $params {"flowerAccount": 0,"fromAccount": "","toAccount": ""}
     * @return array|bool|string
     */
    public function sendFlower(array $params)
    {
        $result = $this->request('/yly-im/imSending/sendFlower', json_encode($params));

        Log::info('sendFlower', ['params' => $params, 'result' => $result]);
    }

    /**
     * 获取商城三合一带货商品列表
     *
     * @param array $params
     * @return array|mixed
     */
    public function getMarketSalesGoods(array $params)
    {
        $result = $this->request('/yly-goods/v1/goods/list', $params);
        $result = json_decode($result, TRUE);
        if (empty($result) || $result['code'] != 200) {
            return [];
        }

        return $result;
    }

    /**
     * 获取商城三合一带货商品列表
     *
     * @param string $itemId
     * @return array|mixed
     */
    public function getMarketSalesGoodsItem($itemId)
    {
        $result = $this->request('/yly-goods/v1/goods/detail', ['itemId' => $itemId], 'get');
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }


    /**
     * 通过account_id 查询用户信息
     * @params $accountId
     * @return array|bool|string
     */
    public function getMiddleUserByMobile($mobile)
    {
        $result = $this->request('/yly-user/v1/users/selectUser', ['phone' => $mobile]);
        $result = json_decode($result, TRUE);

        if (empty($result) || $result['code'] != 200 || empty($result['data']['id'])) {
            Log::debug('getMiddleUserByMobile', ['params' => $mobile, 'res' => $result]);

            return [];
        }

        return $result;
    }


    /**
     * 通过account_id 查询BabyList
     * @params $accountId
     * @return array|bool|string
     */
    public function getMiddleBabyList($accountId)
    {
        $result = $this->request('/yly-user/v1/babyInfo/listByAccountId', ['accountId' => $accountId], 'get');
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];

    }


    /**
     * 获取当前宝宝信息
     * @params $accountId
     * @return array|bool|string
     */
    public function getUserCurrentBaby($accountId)
    {
        $result = $this->request('/yly-user/v1/babyInfo/currentBaby', ['accountId' => $accountId], 'get');
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 验证中台管理后台 Blade-Auth 的合法性
     * @params $accountId
     * @return array|bool|string
     */
    public function saberCheckToken($blade_Auth)
    {
        $diyHeaer = ['Blade-Auth: ' . $blade_Auth];
        $url      = config('yly.saberHost');
        $url      .= '/api/blade-system/authtoken/checkToken';

        $result = $this->request($url, [], 'get', $diyHeaer);
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 为用户发放零钱
     * @param $accountId
     * @return array
     */
    public function sendCoin($accountId)
    {
        $result = $this->request('', ['accountId' => $accountId]);
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 向中台推送自定义任务记录
     */
    public function pushActivityLog($params)
    {
        $result = $this->request('', $params);
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 通知中台某用户完成了任务
     * @param $accountId
     * @param $taskCode
     * @return array|bool|string
     */
    public function pushTaskResult($accountId, $taskCode)
    {
        $dada = [
            'accountId' => $accountId,
            'taskCode'  => $taskCode,
        ];

        $result = $this->request('/yly-system/usertask/finishTask', $dada);
        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'];
    }


    /**
     * 通过account_id 查询用户信息
     * @param $accountId
     * @return array|bool|string
     */
    public function getMiddleUserByCache($accountId)
    {
        $cacheKey = 'market:getMiddleUserByCache:' . $accountId;
        if (Redis::exists($cacheKey)) {
            return Redis::command('hGetAll', [$cacheKey]);
        }

        $result = $this->request('/yly-user/v1/users/queryUserByAccountId', ['accountId' => $accountId], 'get');

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        Redis::hmset($cacheKey, $result['data']);
        Redis::command('expire', [$cacheKey, 7200]);

        return $result['data'];
    }

    /**
     * 为用户添加余额
     * @param $params
     * @return array|bool|mixed|string
     */
    public function addMoneyReward($params)
    {
        $data = [
            'salt'        => randomKeys(8),
            'accountId'   => intval($params['accountId']),
            'description' => $params['description'],
            'title'       => $params['title'],
            'rewardType'  => 2,
            'rewardValue' => $params['money'],
            'status'      => 5,
            'uniqueId'    => $params['uniqueId'],
        ];

        $data['sign'] = $this->getAddMoneyRewardSign($data);
        $result       = $this->request('/yly-system/usertask/addMoneyReward', $data);
        Log::debug('addMoneyReward', ['params' => $data, 'res' => $result]);
        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result;
    }

    /**
     * 获取加余额签名
     * @param $params
     * @return string
     */
    private function getAddMoneyRewardSign($params)
    {
        ksort($params);
        $salt = substr($params['salt'], 0, 6);
        $str  = json_encode($params, 256) . $salt;
        $str  .= config('yly.addMoneySecret');

        return md5($str);
    }

    /**
     * 推送任务明细到中台
     * @params $rewardType 1布谷花, 2 现金
     * @params $title  任务标题
     * @return array
     */
    public function addTaskDetail($params)
    {
        $dada = [
            'accountId' => $params['accountId'],
            'title'     => $params['title'],
            'uniqueId'  => $params['uniqueId'],
            'status'    => $params['status'],
        ];

        !empty($params['rewardType']) && $dada['rewardType'] = $params['rewardType'];
        !empty($params['rewardValue']) && $dada['rewardValue'] = $params['rewardValue'];
        !empty($params['url']) && $dada['url'] = $params['url'];

        $result = $this->request('/yly-system/usertask/addTaskDetail', $dada);
        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            Log::debug('addTaskDetail', ['params' => $dada, 'res' => $result]);

            return [];
        }

        return $result['data'];
    }

    /**
     * 查询大牌运营列表
     * @return array
     */
    public function selectOperateActivity(int $kindType = 0)
    {
        $data = [];
        if ($kindType) $data['kindType'] = $kindType;

        $result = $this->request('/yly-system/operateactivity/selectOperateActivity', $data, 'get');

        $result = json_decode($result, TRUE);
        if ( !$result) {
            return [];
        }

        return $result['data'] ?? $result;
    }

    /**
     * 检验是否符合添加学分条件
     *
     * @return array
     */
    public function checkTakeCredits($params)
    {
        $data = [
            'scoreType'         => $params['code'],
            'consumerAccountId' => $params['consumerid'],
            'createDate'        => $params['date'],
            'doctorAccountId'   => $params['doc_account_id'],
        ];

        $result = $this->request('/yly-user/v1/score/check', $data);

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200 || $result['data']['vaildResult'] == 'false') {
            Log::debug('checkTakeCredits', ['params' => $data, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }

    /**
     * 发送学分添加记录到中台
     * @param $params
     * @return bool
     */
    public function sendTakeCreditsLog($params)
    {
        $data = [
            'scoreType'         => $params['code'],
            'consumerAccountId' => $params['consumerid'],
            'createDate'        => $params['date'],
            'doctorAccountId'   => $params['doc_account_id'],
        ];

        $result = $this->request('/yly-user/v1/score/reissueScore', $data);

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            Log::debug('checkTakeCredits', ['params' => $data, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }

    /**
     * push 事件到中台
     *
     * @param array $eventData 消息内容
     * @param string $eventCategory 一级分类
     * @param string $eventType 详细分类
     * @param int $version 版本
     * @param string $eventSource 来源
     * @return bool
     */
    public function pushEvent(array $eventData, $eventCategory, $eventType, $version = 1, $eventSource = 'market')
    {
        $event = [
            'eventData'     => $eventData,
            'eventCategory' => $eventCategory,
            'eventType'     => $eventType,
            'eventVersion'  => $version,
            'eventTime'     => date('Y-m-d H:i:s'),
            'signature'     => md5(json_encode($eventData)),
            'eventSource'   => $eventSource
        ];

        $result = $this->request('/yly-push/v1/event/publish', $event);

        $result = json_decode($result, TRUE);

        if ( !$result || $result['code'] != 200) {
            Log::error('pushEvent', ['params' => $event, 'res' => $result]);

            return FALSE;
        }

        return TRUE;

    }


    /**
     * 通过account_id 查询医生信息
     * @param $accountId
     * @return array|bool|string
     */
    public function getMiddleDocInfo($accountId)
    {
        $result = $this->request('/yly-user/v1/doctorInfo/docdetail', ['accountId' => $accountId], 'get');

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 通过 mobile 查询医生信息
     * @param $accountId
     * @return array|bool|string
     */
    public function getMiddleDocInfoByMobile($mobile)
    {
        $data = [
            'identityType' => 1,
            'identifier'   => $mobile,
            'identity'     => 'doctor'
        ];

        $result = $this->request('/yly-user/user/getDoctorInfo', $data, 'get');

        $result = json_decode($result, TRUE);

        Log::info('getMiddleDocInfoByMobile', ['params' => $data, 'res' => $result]);

        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result['data']['users'];
    }


    /**
     * 通过 account_id 批量查询医生信息
     * @param array $accountIdList
     *
     * @return array
     */
    public function getMiddleDocList($accountIdList = [])
    {
        $result = $this->request('/yly-user/v1/doctorInfo/detailList', $accountIdList, 'post');

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 通过 account_id 批量查询用户信息
     * @param array $accountIdList
     *
     * @return array
     */
    public function getMiddleUserList($accountIdList = NULL)
    {
        if ( !$accountIdList) return [];

        $result = $this->request('/yly-user/v1/users/userDetailList', $accountIdList, 'post');

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result['data'];
    }


    /**
     * 注册用户
     * @param array $data
     *
     * @return array
     */
    public function createUser($data = [])
    {
        if ( !$data) return [];

        $result = $this->request('/yly-user/v1/users/registerPhone', $data);

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        return $result['data'];
    }

    /**
     * 生成小程序码
     * @param array $params
     * @return array
     */
    public function getMiniQRCode(array $params)
    {
        $data = [
            'appId'         => $params['appId'],
            'inviterId'     => $params['inviterId'],
            'inviterRole'   => $params['inviterRole'],
            'inviteChannel' => $params['inviteChannel']
        ];

        !empty($params['page']) && $data['page'] = $params['page'];
        !empty($params['sceneExtendJson']) && $data['sceneExtendJson'] = $params['sceneExtendJson'];

        $result = $this->request('/yly-wx/wx/app/createBusinessQRCode', $data);

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            Log::error('getMiniQRCode', ['params' => $params, 'res' => $result]);

            return [];
        }

        return $result['data'];
    }

    /**
     * 生成公众号码
     * @param array $params
     * @return array
     */
    public function createOfficialQrCode(array $data)
    {
        if ( !$data) return [];

        $result = $this->request('/yly-wx/v1/wxKeFu/getGzhQrcode', $data);

        $result = json_decode($result, TRUE);
        if ( !$result || $result['code'] != 200) {
            Log::error('createOfficialQrCode', ['params' => $data, 'res' => $result]);

            return [];
        }

        return $result['data'];
    }


    /**
     * 查询小程序用户风险等级
     * @param $accountId
     * @return array
     */
    public function getUserRiskRank($accountId)
    {
        $data = ['accountId' => $accountId];

        $result = $this->request('/yly-wx/wx/app/getUserReisterRisk', $data, 'get');
        $result = json_decode($result, TRUE);
        Log::info('getUserRiskRank', ['params' => $data, 'res' => $result]);
        if ( !$result || $result['code'] != 200) {
            return [];
        }

        if (env('SQL_LOG_QUERY')) {
            $result['data']['risk'] = 0;
        }

        return $result['data'];
    }

    /**
     * 获取短信验证码
     * @param string $mobile
     * @param int $businessId 1注册 2找回密码 3登录 4绑定手机号
     * @return bool
     */
    public function getSmsCode($mobile, $businessId = 3)
    {
        $data = [
            'businessId' => $businessId,
            'identifier' => $mobile,
        ];

        $result = $this->request('/yly-push/v1/sms/sendCode', $data);
        $result = json_decode($result, TRUE);

        if ( !$result || $result['code'] != 200) {
            Log::error('getSmsCode', ['params' => $mobile, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }


    /**
     * 验证短信验证码的合法性
     * @param string $mobile
     * @param string $code
     * @param int $businessId 1注册 2找回密码 3登录 4绑定手机号
     * @return bool
     */
    public function verifySmsCode($mobile, $code, $businessId = 3)
    {
        $data = [
            'businessId' => $businessId,
            'identifier' => $mobile,
            'code'       => $code
        ];

        $result = $this->request('/yly-push/v1/sms/verifyCode', $data);
        $result = json_decode($result, TRUE);

        if ( !$result || $result['code'] != 200) {
            Log::error('getSmsCode', ['params' => $mobile, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }

    /**
     * 推送IM消息到医生端
     * @param array $params
     * @param string $code
     * @return mixed
     */
    public function imSendToDoc(array $params, $code = 'SMS_32891123')
    {
        $data = [
            'msgCode'         => $code,
            'toUserAccountId' => $params['accountId'],
            'templateParam'   => [
                'content' => $params['content']
            ]
        ];

        $result = $this->request('/yly-user/v1/msg/imSend', $data);
        $result = json_decode($result, TRUE);

        if ( !$result || $result['code'] != 200) {
            Log::error('imSendToDoc', ['params' => $data, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }

    /**
     * 极光PUSH接口
     * @param array $params
     * @param string $dentity
     * @return bool
     */
    public function pushJiguangMsg(array $params, $templateCode, $dentity = 'consumer')
    {
        if (empty($params['accountId'])) {
            return FALSE;
        }

        $data = [
            'accountId'     => intval($params['accountId']),
            'templateCode'  => $templateCode,
            'identity'      => $dentity,
            'templateParam' => $params
        ];

        if ( !empty($params['title'])) $data['title'] = $params['title'];

        $result = $this->request('/yly-push/v1/Jpush/sendJPush', $data);
        $result = json_decode($result, TRUE);

        if ( !$result || $result['code'] != 200) {
            Log::error('pushEvent', ['params' => $data, 'res' => $result]);

            return FALSE;
        }

        return TRUE;
    }
}
