<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityBindModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityHcpModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityItemModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityRecordsModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmCallbackLogModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmTaskBannerModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmTaskModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmTaskRecordsModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmWithdrawApplyModel;
use App\Http\Index\V1\Models\SFE\DistributionModel;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Models\SFE\RoleModel;
use App\Http\Index\V1\Models\SFE\TeamSettingModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\GjService;
use App\Http\Index\V1\Services\SFE\DistributionService;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CgmService
{

    private $cgmConfig;

    public function __construct()
    {
        $this->cgmConfig = config('app.cgm_config');
    }

    /**
     * 硅基活动详情（医生端）
     */
    public function findCgmActivityInfo($docAccountId = NULL)
    {
        DB::beginTransaction();
        try {
            if (empty($docAccountId)) return ['code' => 810001, 'msg' => '医生AccountId不能为空'];

            $activity = (new CgmActivityModel())->findActivityInfo();       //活动详情
            if ( !$activity) return ['code' => 810002, 'msg' => '未找到对应的活动信息'];

            //获取二维码
            $qrCode = $this->createDoctorQrCode($activity->id, $docAccountId);
            if ( !$qrCode) return ['code' => 810003, 'msg' => '活动二维码生成失败'];

            $result = [
                'activityInfo' => $activity,
                'docQrCode'    => $qrCode
            ];

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['docAccountId' => $docAccountId, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'data' => $result];
    }

    private function createDoctorQrCode($cgmId = 0, $docAccountId = '')
    {
        try {
            if ( !$cgmId || !$docAccountId) return FALSE;

            $model = new CgmActivityHcpModel();
            $row   = $model->findHcpRecord($cgmId, $docAccountId);
            if ($row && !empty($row->qrCode) && !empty($row->overdueTime) && strtotime($row->overdueTime) > time()) {
                return $row->qrCode;
            }

            if ( !$this->cgmConfig) return FALSE;

            $middleService = new MiddleService();
            $doctorName    = '';
            $doctorInfo    = $middleService->getMiddleDocInfo($docAccountId);
            if ($doctorInfo) $doctorName = $doctorInfo['realName'];

            //生成二维码
            $scene      = 'wx_h5_cgm_activity';
            $identity   = 'h5_cgm_' . $cgmId . '_' . $docAccountId;
            $paramArr   = ['docAccountId' => strval($docAccountId), 'docName' => $doctorName, 'cgmId' => $cgmId];
            $qrCodeData = [
                'appId'       => $this->cgmConfig['officialAppid'],                //公众号 APPID
                'scene'       => $scene,                        //场景值
                'accountId'   => $docAccountId,       //医生 accountId
                'identity'    => $identity,                      //角色
                'sceneExtend' => json_encode($paramArr),        //参数 - json
                'seconds'     => 365 * 24 * 3600,                //有效时间 - 秒
                'foreverFlag' => TRUE
            ];
            $qrCodeRes  = $middleService->createOfficialQrCode($qrCodeData);
            if ( !$qrCodeRes) return FALSE;

            $qrcodeUrl  = $qrCodeRes['qrcodePath'];
            $expireDate = !empty($qrCodeRes['expireDate']) ? $qrCodeRes['expireDate'] : date('Y-m-d H:i:s', time() + 3600 * 24 * 365);

            if ( !$qrcodeUrl) return FALSE;

            $data = ['qr_code' => $qrcodeUrl, 'overdue_time' => $expireDate];
            if ($row) {
                $flag = $model->updateData([['id', $row->id]], $data);
            } else {
                $data['cgm_id']         = $cgmId;
                $data['hcp_account_id'] = $docAccountId;
                $flag                   = $model->addData($data);
            }
            if ( !$flag) return FALSE;

            return $qrcodeUrl;
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['docAccountId' => $docAccountId, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }
    }


    /**
     * 绑定 hcp & consumer
     */
    public function bindHcp(array $params)
    {
        DB::beginTransaction();
        try {
            $docAccountId      = !empty($params['docAccountId']) ? $params['docAccountId'] : $this->cgmConfig['defaultDoctorId'];
            $consumerAccountId = !empty($params['consumerAccountId']) ? $params['consumerAccountId'] : NULL;
//            $mobile            = !empty($params['mobile']) ? $params['mobile'] : NULL;
            $openid = !empty($params['openid']) ? $params['openid'] : NULL;

            //todo 同步用户到硅基
//            $isNew = !empty($params['isNew']) ? $params['isNew'] : 0;

//            $cgmUser = $this->syncCgmUser($mobile);
//            if ( $cgmUser) {
//                $isNew = $cgmUser['isNew'];
//            }

            if ( !$docAccountId || !$consumerAccountId) return ['code' => 820001, 'msg' => '参数传入失败'];

            //check 是否存在绑定关系
            $bindModel  = new CgmActivityBindModel();
            $checkWhere = ['consumer_account_id' => $consumerAccountId];
            $checkRow   = $bindModel->fetchRow($checkWhere);
            if ( !$checkRow) {          //不存在绑定关系 - 新增
                $bindData = [
                    'hcp_account_id'      => $docAccountId,
                    'consumer_account_id' => $consumerAccountId,
//                    'mobile'              => $mobile,
                    'openid'              => $openid,
//                    'is_new'              => $isNew,
                    'bind_time'           => date("Y-m-d H:i:s")
                ];
                $flag     = $bindModel->addData($bindData);

                if ( !$flag) return ['code' => 820002, 'msg' => '关系绑定失败'];

                //生成参与记录
                $this->createActivityRecords($docAccountId, $consumerAccountId);
            } else if ($checkRow->hcp_account_id != $docAccountId) {            //已存在绑定关系 & check是否当前doc
                return ['code' => 820888, 'msg' => '您已扫码绑定其他医生，不能重复绑定'];
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 同步用户信息到硅基
     */
    private function syncCgmUser($mobile = NULL)
    {
        if ( !$mobile) return [];

        $nonce       = randomKeys(10, TRUE);
        $params      = ['mobile' => $mobile,];
        $mySignature = md5($this->cgmConfig['gjAppKey'] . $nonce . json_encode($params) . $this->cgmConfig['signSecret']);
        $header      = [
            'Content-Type: application/json',
            'appId: ' . $this->cgmConfig['gjAppKey'],
            'nonce: ' . $nonce,
            'signature-app: ' . $mySignature
        ];

        $response = httpPost($this->cgmConfig['gjHost'] . $this->cgmConfig['gjSyncUserRoute'], $params, $header);
        $response = json_decode($response, TRUE);
        if ( !empty($response) && $response['code'] == 200) return $response['data'];

        return [];
    }

    /**
     * 生成用户&hcp 参与记录
     */
    private function createActivityRecords($docAccountId = NULL, $consumerAccountId = NULL)
    {
        try {
            if ( !$docAccountId || !$consumerAccountId) return FALSE;

            $iWhere  = [['type', '!=', CgmActivityItemModel::TASK_TYPE_AR]];
            $items   = (new CgmActivityItemModel())->fetchAll($iWhere);
            $records = [];
            $record  = [
                'hcp_account_id'      => $docAccountId,
                'consumer_account_id' => $consumerAccountId,
                'status'              => CgmActivityRecordsModel::STATUS_ON
            ];
            foreach ($items as $item) {
                $record['cgm_item_id'] = $item->id;
                $record['credits']     = $item->credits;

                $records[] = $record;
            }

            (new CgmActivityRecordsModel())->insertData($records);

        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }

        return TRUE;
    }

    /**
     * 生成用户&hcp 参与记录
     */
    public function getActivityHcpRecords(array $params)
    {
        try {
            $docAccountId = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $type         = !empty($params['type']) ? $params['type'] : 0;      //0：全部；1：已完成；2：未完成
            $page         = !empty($params['page']) ? $params['page'] : 1;
            $pageSize     = !empty($params['pageSize']) ? $params['pageSize'] : 20;

            if ( !$docAccountId) return [];

            $model      = new CgmActivityRecordsModel();
            $countWhere = ['hcp_account_id' => $docAccountId];
            $totalCount = $model->fetchCounts($countWhere);

            $countWhere['is_finish'] = 1;
            $finishCount             = $model->fetchCounts($countWhere);            //完成数
            $unFinishCount           = $totalCount - $finishCount;              //未完成数
            $credits                 = $model->fetchSum($countWhere);                   //已获得学分

            //获取列表
            $records       = $model->fetchList($docAccountId, $page, $pageSize, $type);
            $consumerIdArr = array_unique(array_column($records, 'consumerAccountId'));
            $consumerLists = (new MiddleService())->getMiddleUserList(array_values($consumerIdArr));
            $consumerArr   = [];
            foreach ($consumerLists as $c) {
                $sex                   = $c['sex'] == 1 ? '男' : ($c['sex'] == 2 ? '女' : '未知');
                $mobile                = !empty($c['phone']) ? substr_replace($c['phone'], '****', 3, 4) : '';
                $consumerArr[$c['id']] = ['nickName' => $c['nickName'], 'sex' => $sex, 'mobile' => $mobile];
            }
            foreach ($records as &$row) {
                $row->showTime = $row->isFinish == 1 ? $row->finishTime : $row->createTime;
                $row->showTime = date("Y-m-d", strtotime($row->showTime));

                if (isset($consumerArr[$row->consumerAccountId])) {
                    $row = array_merge((array)$row, $consumerArr[$row->consumerAccountId]);
                }
            }

            return [
                'totalCount'    => $totalCount,
                'finishCount'   => $finishCount,
                'unFinishCount' => $unFinishCount,
                'totalCredits'  => $credits,
                'list'          => $records,
                'page'          => $page,
                'pageSize'      => $pageSize
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }


    /**
     * 获取宣教任务列表 - 用户端H5
     */
    public function getEduTaskList(array $params)
    {
        try {
            $docAccountId      = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $consumerAccountId = !empty($params['consumerAccountId']) ? $params['consumerAccountId'] : NULL;

            $fields   = ['id', 'title', 'short_desc as shortDesc', 'desc', 'icon', 'picture', 'link', 'type'];
            $taskList = (new CgmTaskModel())->fetchList($fields);

            $fTaskIds = [];
            if ($consumerAccountId) {        //check 完成情况
                $eWhere     = [
//                    'hcp_account_id' => $docAccountId,
                    'consumer_id' => $consumerAccountId
                ];
                $finishList = (new CgmTaskRecordsModel())->fetchList($eWhere, ['task_id']);
                if ($finishList) $fTaskIds = array_column($finishList, 'task_id');
            }
            foreach ($taskList as &$task) {
                $task->isFinish = in_array($task->id, $fTaskIds) ? 1 : 0;
            }

            $consumer = (new CgmActivityBindModel())->fetchRow(['consumer_account_id' => $consumerAccountId], ['hcp_account_id', 'is_authorized']);

            if ( !$docAccountId) {
                if ($consumer) $docAccountId = $consumer->hcp_account_id;
            }

            $doctorInfo = $docAccountId ? (new MiddleService())->getMiddleDocInfo($docAccountId) : [];
            $bannerList = (new CgmTaskBannerModel())->fetchList(['title', 'desc', 'picture', 'link']);

            return [
                'taskList'     => $taskList,
                'doctorName'   => !empty($doctorInfo['realName']) ? $doctorInfo['realName'] : (!empty($doctorInfo['nickName']) ? $doctorInfo['nickName'] : ''),
                'bannerList'   => $bannerList,
                'isAuthorized' => $consumer ? $consumer->is_authorized : 0
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }

    /**
     * 完成硅基任务（用户端）
     */
    public function completeEduTask(array $params)
    {
        try {
//            $docAccountId      = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $consumerAccountId = !empty($params['consumerAccountId']) ? $params['consumerAccountId'] : NULL;
            $taskId            = !empty($params['taskId']) ? $params['taskId'] : 0;

            if ( !$consumerAccountId || !$taskId) return ['code' => 830001, 'msg' => '参数缺失'];

            $rModel = new CgmTaskRecordsModel();
            $bModel = new CgmActivityBindModel();

            $bind = $bModel->fetchRow(['consumer_account_id' => $consumerAccountId], ['hcp_account_id']);
            if ( !$bind) return ['code' => 830002, 'msg' => '未找到对应的HCP信息'];

            $rWhere   = ['consumer_id' => $consumerAccountId];
            $records  = $rModel->fetchList($rWhere, ['task_id']);
            $fTaskIds = $records ? array_column($records, 'task_id') : [];

            if ( !in_array($taskId, $fTaskIds)) {
                $record = [
                    'hcp_account_id' => $bind->hcp_account_id,
                    'consumer_id'    => $consumerAccountId,
                    'task_id'        => $taskId
                ];
                $rModel->addData($record);
                $flag = $this->completeDocTask($bind->hcp_account_id, $consumerAccountId);           //首次完成科教任务
                if ( !$flag) return ['code' => 830003, 'msg' => '任务完成失败'];
            }

            return ['code' => 200, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 完成宣教任务
     */
    private function completeDocTask($docAccountId = NULL, $consumerAccountId = NULL)
    {
        try {
            if ( !$docAccountId || !$consumerAccountId) return FALSE;

            //check 是否有完成记录
            $rModel = new CgmActivityRecordsModel();
            $task   = $rModel->checkTask($consumerAccountId, CgmActivityItemModel::TASK_TYPE_EDU);
            $cgm    = (new CgmActivityModel())->findActivityInfo();
            if ( !$cgm) return FALSE;
            if ( !$task) {            //添加一条完成记录
                $itemWhere = [
                    'cgm_id' => $cgm->id,
                    'type'   => CgmActivityItemModel::TASK_TYPE_EDU
                ];
                $item      = (new CgmActivityItemModel())->fetchRow($itemWhere, ['id', 'credits']);
                if ($item) {
                    $flag = $this->issueRewards($consumerAccountId, $docAccountId, $cgm->id, CgmActivityItemModel::TASK_TYPE_EDU);
                    if ( !$flag) return FALSE;

                    $record = [
                        'hcp_account_id'      => $docAccountId,
                        'consumer_account_id' => $consumerAccountId,
                        'cgm_item_id'         => $item->id,
                        'credits'             => $item->credits,
                        'is_finish'           => 1,
                        'finish_time'         => date("Y-m-d H:i:s")
                    ];
                    $rModel->addData($record);
                }
            } else if ($task->isFinish == 0) {       //完成记录
                $flag = $this->issueRewards($consumerAccountId, $docAccountId, $cgm->id, CgmActivityItemModel::TASK_TYPE_EDU);
                if ( !$flag) return FALSE;

                $set = [
                    'is_finish'   => 1,
                    'finish_time' => date("Y-m-d H:i:s")
                ];
                $rModel->updateData(['id' => $task->id], $set);
            }

            return TRUE;
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }
    }

    /**
     * 硅基激活设备
     */
    public function activateCgmDevice(array $params, $appId = NULL, $nonce = NULL, $signatureApp = NULL)
    {
        $logModel = new CgmCallbackLogModel();
        $log      = [
            'params'       => $params,
            'appId'        => $appId,
            'nonce'        => $nonce,
            'signatureApp' => $signatureApp
        ];
        $isTry    = 0;
        $logId    = $logModel->addData(['params' => json_encode($log, TRUE)]);

        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params, 'appId' => $appId, 'nonce' => $nonce, 'signatureApp' => $signatureApp]);

            if ( !$nonce || !$signatureApp) return FALSE;

            $type    = !empty($params['type']) ? $params['type'] : NULL;
            $content = !empty($params['content']) ? $params['content'] : NULL;

            if ( !$type || !$content) return FALSE;

            //解析签名
            $signSecret  = $this->cgmConfig['signSecret'];
            $appKey      = $appId ? $appId : $this->cgmConfig['gjAppKey'];
            $jData       = ['content' => $content, 'type' => $type];
            $mySignature = md5($appKey . $nonce . json_encode($jData) . $signSecret);

            Log::info(__METHOD__, ['mySignature' => $mySignature, 'signatureApp' => $signatureApp]);

            //校验签名
            if (strtoupper($mySignature) != strtoupper($signatureApp)) return FALSE;

            $bizId = 0;                                                                    //硅基资源ID
            $flag  = FALSE;
            switch ($type) {
                case 201:
                    $bizIds = !empty($content['bizIds']) ? $content['bizIds'] : [];
                    if ( !empty($bizIds)) {
                        $bizId = is_array($bizIds) ? $bizIds[0] : $bizIds;
                    }
                    $thirdBizId   = !empty($content['thirdBizId']) ? $content['thirdBizId'] : 0;           //用户 accountId
                    $isAuthorized = !empty($content['isAuthorized']) ? $content['isAuthorized'] : FALSE; //用户是否授权第三方获取硅基资源数据
                    $grantTime    = !empty($content['grantTime']) ? $content['grantTime'] / 1000 : NULL;           //硅基授权时间
                    $flag         = $this->cgmAuth($bizId, $thirdBizId, $isAuthorized, $grantTime);
                    break;
                case 20901:
                    if ( !empty($content['bizId'])) $bizId = $content['bizId'];
                    $deviceId     = !empty($content['deviceId']) ? $content['deviceId'] : 0;           //设备ID
                    $deviceName   = !empty($content['deviceName']) ? $content['deviceName'] : '';    //设备名称
                    $blueToothNum = !empty($content['blueToothNum']) ? $content['blueToothNum'] : '';    //蓝牙连接码
                    $deviceStatus = isset($content['status']) ? $content['status'] : 99;           //设备状态 - 0:未开始监测；1:监测中；2:过期；3:初始化；4:异常
                    $flag         = $this->cgmAddDevice($bizId, $deviceId, $deviceName, $deviceStatus, $blueToothNum);
                    break;
                case 20902:
                    if ( !empty($content['bizId'])) $bizId = $content['bizId'];
                    $deviceId     = !empty($content['deviceId']) ? $content['deviceId'] : 0;           //设备ID
                    $deviceStatus = isset($content['status']) ? $content['status'] : 99;           //设备状态 - 0:未开始监测；1:监测中；2:过期；3:初始化；4:异常

                    $lastTime   = !empty($content['lastTime']) ? $content['lastTime'] : 0;
                    $enableTime = !empty($content['enableTime']) ? $content['enableTime'] : 0;
                    $tryFlag    = $this->checkCgmIsTry($lastTime, $enableTime);
                    if ( !$tryFlag) {
                        //todo check 设备佩戴起止时间 enableTime（判断新老用户）
                        $flag = $this->cgmUpdateDevice($bizId, $deviceId, $deviceStatus);
                    } else {
                        $flag  = TRUE;
                        $isTry = 1;
                    }
                    break;
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return FALSE;
        }
        $logSet['return'] = $flag ? 1 : 0;
        if ($isTry) $logSet['is_try'] = $isTry;
        $logModel->updateData(['id' => $logId], $logSet);

        return $flag;
    }

    //判断硅基设备是否为试戴
    private function checkCgmIsTry($lastTime = 0, $enableTime = 0)
    {
        if ( !$lastTime || !$enableTime) return FALSE;

        $diffTime  = $lastTime - $enableTime;
        $checkTime = 24 * 60 * 60 * 7 * 1000;               // <=7天为试戴

        if ($diffTime <= $checkTime) return TRUE;

        return FALSE;
    }

    //硅基授权回调
    private function cgmAuth($bizId = 0, $thirdBizId = 0, $isAuthorized = FALSE, $grantTime = NULL)
    {
        if ( !$bizId || !$thirdBizId) return FALSE;

        //获取用户信息
        $bindModel  = new CgmActivityBindModel();
        $where      = ['consumer_account_id' => $thirdBizId];
        $bindFields = ['consumer_account_id', 'biz_id', 'is_new', 'activate_time', 'hcp_account_id', 'bind_time'];
        $consumer   = $bindModel->fetchRow($where, $bindFields);

        Log::info(__METHOD__, ['consumerInfo' => $consumer]);

        if ( !$consumer) return FALSE;

        if (empty($consumer->biz_id)) {
            $isNew                = 1;
            $set                  = ['biz_id' => $bizId];
            $set['is_authorized'] = $isAuthorized ? 1 : 0;
            if ($grantTime) $set['grant_time'] = date('Y-m-d H:i:s', $grantTime);

            $deviceList = (new GjService())->getDeviceList($bizId);
            Log::info(__METHOD__, ['deviceList' => $deviceList]);

            if ($deviceList && $consumer->bind_time) {
                $enableTimeArr = array_column($deviceList, 'enableTime');
                sort($enableTimeArr);
                $enableTime = $enableTimeArr ? intval($enableTimeArr[0] / 1000) : 0;

                if ($enableTime && $enableTime < strtotime($consumer->bind_time)) $isNew = 0;
            }

            $set['is_new'] = $isNew;
            $bindModel->updateData($where, $set);

            //新客 - 下架老客激活任务 or 老客 - 下架新客激活任务
            $itemType = $isNew ? CgmActivityItemModel::TASK_TYPE_AO : CgmActivityItemModel::TASK_TYPE_AN;
            $item     = (new CgmActivityItemModel())->fetchRow(['type' => $itemType], ['id']);
            if ($item) {
                $rWhere = ['consumer_account_id' => $thirdBizId, 'cgm_item_id' => $item->id];
                $rSet   = ['status' => CgmActivityRecordsModel::STATUS_OFF];
                (new CgmActivityRecordsModel())->updateData($rWhere, $rSet);
            }
        }

        return TRUE;
    }

    //硅基添加设备回调
    private function cgmAddDevice($bizId = 0, $deviceId = 0, $deviceName = NULL, $deviceStatus = 99, $blueToothNum = NULL)
    {
        try {
            if ( !$bizId || !$deviceId) return FALSE;

            //获取用户信息
            $bindModel  = new CgmActivityBindModel();
            $where      = ['biz_id' => $bizId];
            $bindFields = ['consumer_account_id', 'is_new', 'activate_time', 'hcp_account_id'];
            $consumer   = $bindModel->fetchRow($where, $bindFields);

            Log::info(__METHOD__, ['consumerInfo' => $consumer]);

            if ( !$consumer) return FALSE;

            $cgm = (new CgmActivityModel())->findActivityInfo();

            //check 是否有完成记录
            $bindSet = ['last_activate_time' => date("Y-m-d H:i:s")];
            $rModel  = new CgmActivityRecordsModel();
            if (strtotime($consumer->activate_time) > 0) {           //重复激活 - 奖励可重复发放
                $taskType = CgmActivityItemModel::TASK_TYPE_AR;
                $task     = [];
            } else {
                $bindSet['activate_time'] = date("Y-m-d H:i:s");
                $taskType                 = $consumer->is_new == 1 ? CgmActivityItemModel::TASK_TYPE_AN : CgmActivityItemModel::TASK_TYPE_AO;
                $task                     = $rModel->checkTask($consumer->consumer_account_id, $taskType);
            }

            $isFinish = 1;//$deviceStatus == 0 ? 1 : 0;
            $set      = [];
            $rId      = 0;
            if ( !$task) {            //添加一条完成记录
                $itemWhere = ['type' => $taskType];
                if ($cgm) $itemWhere['cgm_id'] = $cgm->id;
                $item = (new CgmActivityItemModel())->fetchRow($itemWhere, ['id', 'credits']);
                if ($item) {
                    $record = [
                        'hcp_account_id'      => $consumer->hcp_account_id,
                        'consumer_account_id' => $consumer->consumer_account_id,
                        'cgm_item_id'         => $item->id,
                        'credits'             => $item->credits,
                        'device_code'         => $deviceId,
                        'device_name'         => $deviceName,
                        'device_status'       => $deviceStatus,
                        'blue_tooth_num'      => $blueToothNum,
                        'is_finish'           => 0,
                        'finish_time'         => date("Y-m-d H:i:s")
                    ];
                    $rId    = $rModel->addData($record);
                    if ($isFinish) {
                        $flag = $this->issueRewards($consumer->consumer_account_id, $consumer->hcp_account_id, $cgm->id, $taskType, $deviceId);
                        if ( !$flag) return TRUE;       //回调返回成功，但是不执行逻辑

                        $set['is_finish'] = $isFinish;
                    }
                }
            } else if ($task->isFinish == 0 && $isFinish) {       //完成记录
                $set  = [
                    'device_code'    => $deviceId,
                    'device_name'    => $deviceName,
                    'device_status'  => $deviceStatus,
                    'blue_tooth_num' => $blueToothNum,
                    'finish_time'    => date("Y-m-d H:i:s")
                ];
                $flag = $this->issueRewards($consumer->consumer_account_id, $consumer->hcp_account_id, $cgm->id, $taskType, $deviceId);
                if ( !$flag) return TRUE;       //回调返回成功，但是不执行逻辑

                $rId              = $task->id;
                $set['is_finish'] = $isFinish;
            }

            if ($bindSet) $bindModel->updateData($where, $bindSet);
            if ($set && $rId) $rModel->updateData(['id' => $rId], $set);
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }

        return TRUE;
    }

    //硅基更新设备回调
    private function cgmUpdateDevice($bizId = 0, $deviceId = 0, $deviceStatus = 99)
    {
        try {
            if ( !$bizId || !$deviceId) return FALSE;

            //获取用户信息
            $bindModel  = new CgmActivityBindModel();
            $where      = ['biz_id' => $bizId];
            $bindFields = ['consumer_account_id', 'is_new', 'activate_time', 'hcp_account_id'];
            $consumer   = $bindModel->fetchRow($where, $bindFields);

            Log::info(__METHOD__, ['consumerInfo' => $consumer]);

            $rModel  = new CgmActivityRecordsModel();
            $rFields = ['credits', 'is_finish', 'device_status'];
            $record  = $rModel->fetchRow(['device_code' => $deviceId], $rFields);
            if ( !$record || $record->credits == 0 || $record->is_finish == 1) return TRUE;

            $cgm = (new CgmActivityModel())->findActivityInfo();
            if ( !$cgm) return FALSE;

            $set = ['device_status' => $deviceStatus];
            if ($deviceStatus == 0 || $deviceStatus == 1) {
                if (strtotime($consumer->activate_time) > 0) {           //重复激活 - 奖励可重复发放
                    $taskType = CgmActivityItemModel::TASK_TYPE_AR;
                } else {
                    $taskType = $consumer->is_new == 1 ? CgmActivityItemModel::TASK_TYPE_AN : CgmActivityItemModel::TASK_TYPE_AO;
                }
                $flag = $this->issueRewards($consumer->consumer_account_id, $consumer->hcp_account_id, $cgm->id, $taskType, $deviceId);
                if ( !$flag) return TRUE;       //回调返回成功，但是不执行逻辑

                $set['is_finish'] = 1;
            }

            $rModel->updateData(['device_code' => $deviceId], $set);
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }

        return TRUE;
    }

    //发放奖励
    private function issueRewards($consumerAccountId = NULL, $docAccountId = NULL, $cgmId = 0, $type = 0, $deviceCode = NULL)
    {
        if ( !$consumerAccountId || !$docAccountId || !$cgmId) return FALSE;

        $itemModel = new CgmActivityItemModel();
        $where     = [
            'cgm_id' => $cgmId,
            'type'   => $type
        ];
        $item      = $itemModel->fetchRow($where, ['title', 'credits', 'score']);
        if ( !$item) return FALSE;

        $remark = "name=CGM{$item->title};活动奖励";

        if ($item->credits) {        //todo 发放 hcp 学分
            $uniqueId = $docAccountId . '_cgm_' . time() . '_' . randomKeys(6);
            $cParams  = [
                'account_id' => $docAccountId,
                'module'     => 'market',
                'remark'     => $remark,
                'store_id'   => 78,
                'uniqueId'   => $uniqueId,
                'score'      => $item->credits,
            ];
            $cRes     = (new YlyxuefenService())->addXuefen($cParams);
            Log::info('cgmConsumerIssueRewards', [$cParams, $cRes]);

            if (empty($cRes['code']) || $cRes['code'] != 200) return FALSE;
        }

        $where  = [
            'd.hcp_accountid'  => $docAccountId,
            'd.is_effective'   => 1,
            'r.role_jifen_key' => RoleModel::CGM_GJ_KEY                  //todo 硅基key
        ];
        $fields = ['d.user_id', 'd.user_accountid', 'r.jifen_effect_days', 'r.role_jifen_code', 'u.team_id as teamId'];
        $user   = (new DistributionModel())->getDisItem($where, $fields);
        if ( !$user) {          //给到默认 PC
            $pcAccountId = $this->cgmConfig['defaultPcAccountId'];
            if ( !$pcAccountId) return FALSE;

            $fields = [
                'user.id as user_id', 'user.account_id as user_accountid', 'user.team_id as teamId',
                'role.jifen_effect_days', 'role.role_jifen_code'
            ];
            $user   = (new UsersModel())->findUserRoleByAccountId($pcAccountId, $fields);
        }

        $this->grantSalesScore($user, $item->score, $consumerAccountId, $docAccountId, $deviceCode, $remark, $item->title);

        return TRUE;
    }

    //团队分佣 （上级分完，剩余全部分给当前 pc，同级不分）
    private function grantSalesScore($user = NULL, $score = 0, $consumerAccountId = 0, $docAccountId = 0, $deviceCode = NULL, $remark = '', $itemTitle = '')
    {
        if ( !$user || !$consumerAccountId) return FALSE;

        $reportModel = new ReportsModel();
        $reScore     = $score;
        if ( !empty($user->teamId)) {
            $teamSetting = (new TeamSettingModel())->queryTeamReward(['team_id' => $user->teamId, 'reward_type' => 'sellGoods']);

            if ( !empty($teamSetting->reward_setting)) {
                $scoreSetting = json_decode($teamSetting->reward_setting, TRUE);
                krsort($scoreSetting);
                $userTeams  = (new UsersService())->getUserTeams($user->teamId);
                $userParent = [];
                (new UsersService())->getUserParent($user->user_id, $userParent);

                $userLevelCount = [];
                foreach ($userTeams as $ut) {
                    if (isset($userLevelCount[$ut->level])) {
                        $userLevelCount[$ut->level]++;
                    } else {
                        $userLevelCount[$ut->level] = 1;
                    }
                }

                $myLevel = 99;
                if (isset($userTeams[$user->user_accountid])) {
                    $myLevel = $userTeams[$user->user_accountid]->level;
                }

                $fields      = ['u.id', 'u.account_id', 'r.role_jifen_code', 'r.jifen_effect_days'];
                $userRoles   = (new UsersModel())->getUserByTeam($user->teamId, $fields);
                $userRoleArr = [];
                foreach ($userRoles as $ur) {
                    $userRoleArr[$ur->account_id] = $ur;
                }

                foreach ($userParent as $list) {
                    $userLevel = $userTeams[$list->account_id]->level;

                    if ( !isset($scoreSetting[$userLevel]) || empty($scoreSetting[$userLevel]) || $userLevel >= $myLevel) {
                        continue;
                    }

                    $userRole = !empty($userRoleArr[$list->account_id]) ? $userRoleArr[$list->account_id] : [];
                    if ( !$userRole) continue;

                    $levelScore = $score * ($scoreSetting[$userLevel] / 100);
                    if (isset($userLevelCount[$userLevel]) && $userLevelCount[$userLevel] > 1) {
                        $levelScore = sprintf("%.2f", $levelScore / $userLevelCount[$userLevel]);
                    }

                    if ($levelScore >= 0) {
                        if ($levelScore > 0) {
                            $jifenParams = [
                                'remark'             => $remark,
                                'module'             => 'market',
                                'store_id'           => $userRole->role_jifen_code,
                                'account_id'         => $userRole->account_id,
                                'score'              => $levelScore,
                                'effectiveStartTime' => date("Y-m-d 23:59:00", time() + $userRole->jifen_effect_days * 86400),
                                'consumerid'         => $consumerAccountId
                            ];
                            $jifenRes    = (new YlyxuefenService())->addXuefen($jifenParams);
                            Log::info('grantSalesScoreTeam', [$jifenParams, $jifenRes]);
                        }

                        $data = [
                            'user_id'             => $userRole->id,
                            'hcp_account_id'      => $docAccountId,
                            'account_id'          => $userRole->account_id,
                            'consumer_account_id' => $consumerAccountId,
                            'item_id'             => $deviceCode,
                            'score'               => $levelScore,
                            'title'               => 'CGM_' . $itemTitle,
                            'reward_res'          => 2,
                            'type'                => ReportsModel::TYPE_CGM
                        ];
                        $reportModel->addDataGetId($data);

                        $reScore = $reScore - $levelScore;
                    }
                }
            }
        }

        if ($reScore >= 0) {
            if ($reScore > 0) {
                $jifenParams = [
                    'remark'             => $remark,
                    'module'             => 'market',
                    'store_id'           => $user->role_jifen_code,
                    'account_id'         => $user->user_accountid,
                    'score'              => $reScore,
                    'effectiveStartTime' => date("Y-m-d 23:59:00", time() + $user->jifen_effect_days * 86400),
                    'consumerid'         => $consumerAccountId
                ];
                $jifenRes    = (new YlyxuefenService())->addXuefen($jifenParams);
                Log::info('grantSalesScorePc', [$jifenParams, $jifenRes]);
            }

            $data = [
                'user_id'             => $user->user_id,
                'hcp_account_id'      => $docAccountId,
                'account_id'          => $user->user_accountid,
                'consumer_account_id' => $consumerAccountId,
                'item_id'             => $deviceCode,
                'score'               => $reScore,
                'title'               => 'CGM_' . $itemTitle,
                'reward_res'          => 2,
                'type'                => ReportsModel::TYPE_CGM
            ];
            $reportModel->addDataGetId($data);
        }
    }

    /**
     * 活动数据总览
     */
    public function cgmOverView(array $params)
    {
        try {
            $userId    = !empty($params['userId']) ? $params['userId'] : 0;
            $startTime = !empty($params['startTime']) ? $params['startTime'] : NULL;
            $endTime   = !empty($params['endTime']) ? $params['endTime'] : NULL;

            if ( !$userId) return [];

            $fields = ['user.account_id', 'role.role_jifen_key as roleJifenKey'];
            $user   = (new UsersModel())->findUserRole($userId, $fields);
            if ( !$user || $user->roleJifenKey != RoleModel::CGM_GJ_KEY) return [];

            $totalScore = (new ReportsModel())->sumScore($userId, $startTime, $endTime);               //获得佣金

            //绑定用户数
            $bindUserCount = (new CgmActivityBindModel())->countBindByUser($userId, $startTime, $endTime);

            //用户任务数据
            $rModel        = new CgmActivityRecordsModel();
            $eduUserCount  = $rModel->fetchEduTaskCounts($userId, $startTime, $endTime);           //教育用户数
            $anUserCount   = 0;               //新客激活设备数
            $aoUserCount   = 0;               //老客激活设备数
            $arUserCount   = 0;             //重复激活设备数
            $deviceRecords = (new CgmActivityRecordsModel())->fetchActivateTaskCounts($userId, $startTime, $endTime);
            foreach ($deviceRecords as $d) {
                switch ($d->type) {
                    case CgmActivityItemModel::TASK_TYPE_AN:
                        $anUserCount = $d->counts;
                        break;
                    case CgmActivityItemModel::TASK_TYPE_AO:
                        $aoUserCount = $d->counts;
                        break;
                    case CgmActivityItemModel::TASK_TYPE_AR:
                        $arUserCount = $d->counts;
                        break;
                }
            }

            //hcp 数
            $hcpCount = (new DistributionService())->getHcpCountsByAccount($user->account_id, $startTime, $endTime);

            return [
                'predictScore'  => $bindUserCount * $this->cgmConfig['cgmScoreRandomNum'],      //预计获得佣金数    todo 待定
                'totalScore'    => floatval($totalScore),
                'bindUserCount' => $bindUserCount,
                'eduUserCount'  => $eduUserCount,
                'anUserCount'   => $anUserCount,
                'aoUserCount'   => $aoUserCount,
                'arUserCount'   => $arUserCount,
                'hcpCount'      => $hcpCount
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }

    /**
     * 硅基活动数据列表
     */
    public function cgmDataList(array $params)
    {
        try {
            $userId    = !empty($params['userId']) ? $params['userId'] : 0;
            $startTime = !empty($params['startTime']) ? $params['startTime'] : NULL;
            $endTime   = !empty($params['endTime']) ? $params['endTime'] : NULL;
            $page      = !empty($params['page']) ? $params['page'] : 1;
            $pageSize  = !empty($params['pageSize']) ? $params['pageSize'] : 20;
            //排序类型 - 0：hcp招募时间；1：绑定用户数；2：科普完成数；3：激活完成数
            $orderType = !empty($params['orderType']) ? $params['orderType'] : 0;
            $orderSort = !empty($params['orderSort']) ? $params['orderSort'] : 0;   //排序方式 - 0：倒序；1：正序

            if ( !$userId) return [];

            $fields = ['role.role_jifen_key as roleJifenKey'];
            $user   = (new UsersModel())->findUserRole($userId, $fields);
            if ( !$user || $user->roleJifenKey != RoleModel::CGM_GJ_KEY) return [];

            $list = (new CgmActivityRecordsModel())->getCgmDataByUser($userId, $startTime, $endTime, $orderType, $orderSort, $page, $pageSize);

            //补充 hcp 信息
            if ( !empty($list)) {
                $hcpAccountIdArr = array_column($list, 'hcpAccountId');
                $hcpAccountList  = (new MiddleService())->getMiddleDocList($hcpAccountIdArr);
                $hcpAccountArr   = [];
                foreach ($hcpAccountList as $v) {
                    $hcpAccountArr[$v['accountId']] = [
//                        'accountId'      => $v['accountId'],
                        'realName'       => $v['realName'],
                        'hospitalName'   => $v['hospitalName'],
                        'departmentName' => $v['departmentName'],
                        'positionName'   => $v['positionName'],
                        'verifyStatus'   => $v['verifyStatus'],
                        'createTime'     => $v['createTime'],
                        'avatar'         => $v['avatar'],
                    ];
                }
                foreach ($list as &$row) {
                    if (isset($hcpAccountArr[$row->hcpAccountId])) {
                        $row = array_merge((array)$row, $hcpAccountArr[$row->hcpAccountId]);
                    }
                }
            }

            return $list;
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }

    /**
     * 团队数据统计
     */
    public function getTeamDataList(array $params)
    {
        try {
            $userId    = !empty($params['userId']) ? $params['userId'] : 0;
            $startTime = !empty($params['startTime']) ? $params['startTime'] : NULL;
            $endTime   = !empty($params['endTime']) ? $params['endTime'] : NULL;
            $page      = !empty($params['page']) ? $params['page'] : 1;
            $pageSize  = !empty($params['pageSize']) ? $params['pageSize'] : 10;

            if ( !$userId) return [];

            $userModel = new UsersModel();
            $where     = [
                'user.id'             => $userId,
                'role.role_jifen_key' => RoleModel::CGM_GJ_KEY                  //todo 硅基key
            ];
            $fields    = ['user.account_id', 'user.team_id as teamId'];
            $user      = $userModel->findUser($where, $fields);
            if ( !$user || !$user->teamId) return [];

            //获取团队当前pc的下级（含跨级）
            $childRes     = (new UsersService())->getUserChildByTeam($user->teamId, $userId);
            $childIdArr   = array_column($childRes, 'id');
            $childIdArr[] = $userId;

            $totalScore = (new ReportsModel())->sumTeamScore($user->teamId, $childIdArr, $startTime, $endTime);  //团队总佣金
            $hcpCount   = (new DistributionModel())->getTeamHcpCounts($user->teamId, $startTime, $endTime, $childIdArr);   //招募hcp数量
            $ucWhere    = [['team_id', '=', $user->teamId]];
            if ($startTime && $endTime) {
                $ucWhere[] = ['join_team_time', '>=', $startTime];
                $ucWhere[] = ['join_team_time', '<=', $endTime];
            }
            $userCount     = count($childIdArr);//$userModel->getUserCounts($ucWhere);       //pc注册数
            $bindCount     = (new CgmActivityBindModel())->countBindByTeam($user->teamId, $startTime, $endTime);    //绑定用户数
            $recordModel   = new CgmActivityRecordsModel();
            $activateCount = $recordModel->activateCountByTeam($user->teamId, $startTime, $endTime, $childIdArr); //激活设备数

            $list = $recordModel->getPcDataByTeam($user->teamId, $childIdArr, $startTime, $endTime, $page, $pageSize);
            foreach ($list as &$row) {
                if ( !empty($row->mobile)) $row->mobile = substr_replace($row->mobile, '****', 3, 4);
                $row->totalScore  = number_format($row->totalScore, 2);
                $row->hcpCount    = number_format($row->hcpCount);
                $row->bindCount   = number_format($row->bindCount);
                $row->eduCount    = number_format($row->eduCount);
                $row->deviceCount = number_format($row->deviceCount);
                if ($row->joinTeamTime) {
                    $row->joinTeamTime = date('Y.m.d', strtotime($row->joinTeamTime));
                } else {
                    $row->joinTeamTime = date('Y.m.d', strtotime($row->createTime));
                }

                unset($row->createTime);
            }

            return [
                'totalScore'    => number_format($totalScore, 2),
                'hcpCount'      => number_format($hcpCount),
                'userCount'     => number_format($userCount),
                'bindCount'     => number_format($bindCount),
                'activateCount' => number_format($activateCount),
                'list'          => $list
            ];

        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }

    /**
     * 提现申请
     */
    public function withdraw($params, $userId)
    {
        Log::info(__METHOD__, ['params' => $params]);

        if ( !$userId) ['code' => 850001, 'msg' => '参数传入失败'];

        $type = !empty($params['type']) ? $params['type'] : 0;  //0:all; 1:只发送邮件

        $user = (new UsersModel())->findUserById($userId);
        if ( !$user) return ['code' => 850002, 'msg' => '未找到对应的用户信息'];
        if ( !$user->is_enable) return ['code' => 850003, 'msg' => '用户未启用，请联系管理员'];

        $subject = "=?UTF-8?B?" . base64_encode("提现申请") . "?=";
        $text    = $user->real_name . "（" . $user->mobile . "）" . "申请提现!";

        // 设置邮件头部信息
        $headers = "From: " . $this->cgmConfig['cgmWithdrawFromMail'] . "\r\n";
        $headers .= "Reply-To: " . $this->cgmConfig['cgmWithdrawFromMail'] . "\r\n";
        $headers .= "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";

        $flag = mail($this->cgmConfig['cgmWithdrawToMail'], $subject, $text, $headers);

        $mailParams = [
            'toMail'  => $this->cgmConfig['cgmWithdrawToMail'],
            'subject' => $subject,
            'text'    => $text,
            'headers' => $headers,
            'flag'    => $flag
        ];
        Log::info(__METHOD__, ['mailParams' => $mailParams]);

        if ($type == 1) {
            if ( !$flag) return ['code' => 850004, 'msg' => '申请失败'];

            return ['code' => 200, 'msg' => '申请成功'];
        }

        $logs = [
            'user_id'         => $userId,
            'user_account_id' => $user->account_id,
            'real_name'       => $user->real_name,
            'mobile'          => $user->mobile
        ];
        (new CgmWithdrawApplyModel())->addData($logs);

        $content = "运营通知： \n有销售申请提现，销售信息如下\n姓名：{$user->real_name}\n电话：{$user->mobile}\n";

        dingNotify($content, config('app.dingNotify.yunying_robot_token'));

        return ['code' => 200, 'msg' => '申请成功！'];
    }
}
