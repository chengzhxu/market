<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityBindModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityHcpModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityItemModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmActivityRecordsModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmTaskModel;
use App\Http\Index\V1\Models\Activity\Cgm\CgmTaskRecordsModel;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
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

            //生成二维码
            $scene      = 'doctor_cgm_activity';
            $identity   = 'cgm_' . $cgmId . '_' . $docAccountId;
            $paramArr   = ['docAccountId' => strval($docAccountId)];
            $qrCodeData = [
                'appId'       => $this->cgmConfig['officialAppid'],                //公众号 APPID
                'scene'       => $scene,                        //场景值
                'accountId'   => $docAccountId,       //医生 accountId
                'identity'    => $identity,                      //角色
                'sceneExtend' => json_encode($paramArr),        //参数 - json
                'seconds'     => 365 * 24 * 3600,                //有效时间 - 秒
                'foreverFlag' => TRUE
            ];
            $qrCodeRes  = (new MiddleService())->createOfficialQrCode($qrCodeData);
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
            $docAccountId      = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $consumerAccountId = !empty($params['consumerAccountId']) ? $params['consumerAccountId'] : NULL;
            $mobile            = !empty($params['mobile']) ? $params['mobile'] : NULL;
            $openid            = !empty($params['openid']) ? $params['openid'] : NULL;

            //todo 同步用户到硅基
            $isNew = !empty($params['isNew']) ? $params['isNew'] : 0;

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
                    'mobile'              => $mobile,
                    'openid'              => $openid,
                    'is_new'              => $isNew,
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
        $mySignature = md5($this->cgmConfig['gjAppKey'] . $nonce . json_encode($params) . $this->cgmConfig['sign_secret']);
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
            $consumerLists = (new MiddleService())->getMiddleUserList($consumerIdArr);
            $consumerArr   = [];
            foreach ($consumerLists as $c) {
                $sex                   = $c['sex'] == 1 ? '男' : ($c['sex'] == 2 ? '女' : '未知');
                $mobile                = !empty($c['phone']) ? substr_replace($c['phone'], '****', 3, 4) : '';
                $consumerArr[$c['id']] = ['nickName' => $c['nickName'], 'sex' => $sex, 'mobile' => $mobile];
            }
            foreach ($records as &$row) {
                $row->showTime = $row->isFinish == 1 ? $row->finishTime : $row->createTime;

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
//            $docAccountId      = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $consumerAccountId = !empty($params['consumerAccountId']) ? $params['consumerAccountId'] : NULL;

            $fields   = ['id', 'title', 'short_desc as shortDesc', 'desc', 'icon', 'picture'];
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

            return $taskList;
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
            if ( !$bind) return ['code' => 830001, 'msg' => '未找到对应的HCP信息'];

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
                $this->completeDocTask($bind->hcp_account_id, $consumerAccountId);           //首次完成科教任务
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
                    $record = [
                        'hcp_account_id'      => $docAccountId,
                        'consumer_account_id' => $consumerAccountId,
                        'cgm_item_id'         => $item->id,
                        'credits'             => $item->credits,
                        'is_finish'           => 1,
                        'finish_time'         => date("Y-m-d H:i:s")
                    ];
                    $rModel->addData($record);
                    $this->issueRewards($consumerAccountId, $docAccountId, $cgm->id, CgmActivityItemModel::TASK_TYPE_EDU);
                }
            } else if ($task->isFinish == 0) {       //完成记录
                $set = [
                    'is_finish'   => 1,
                    'finish_time' => date("Y-m-d H:i:s")
                ];
                $rModel->updateData(['id' => $task->id], $set);
                $this->issueRewards($consumerAccountId, $docAccountId, $cgm->id, CgmActivityItemModel::TASK_TYPE_EDU);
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
        DB::beginTransaction();
        try {
            if ( !$appId || !$nonce || !$signatureApp) return ['code' => 840001, 'msg' => '参数缺失'];

            $mobile       = !empty($params['mobile']) ? $params['mobile'] : NULL;
            $deviceCode   = !empty($params['deviceCode']) ? $params['deviceCode'] : NULL;     //设备码
            $activateTime = !empty($params['activateTime']) ? $params['activateTime'] : date("Y-m-d H:i:s");

            if ( !$mobile || !$deviceCode) return ['code' => 840002, 'msg' => '用户手机号和设备码不能为空'];

            //解析签名
            $signSecret  = $this->cgmConfig['sign_secret'];
            $jData       = ['activateTime' => $activateTime, 'deviceCode' => $deviceCode, 'mobile' => $mobile];
            $mySignature = md5($appId . $nonce . json_encode($jData) . $signSecret);
            //校验签名
            if (strtoupper($mySignature) != $signatureApp) return ['code' => 840003, 'msg' => '签名校验失败'];

            //获取用户信息
            $bindModel  = new CgmActivityBindModel();
            $bindFields = ['consumer_account_id', 'is_new', 'activate_time', 'hcp_account_id'];
            $consumer   = $bindModel->fetchRow(['mobile' => $mobile], $bindFields);

            if ( !$consumer) return ['code' => 840004, 'msg' => '未找到对应的用户信息'];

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
                        'device_code'         => $deviceCode,
                        'is_finish'           => 1,
                        'finish_time'         => date("Y-m-d H:i:s")
                    ];
                    $rModel->addData($record);
                    $this->issueRewards($consumer->consumer_account_id, $consumer->hcp_account_id, $cgm->id, $taskType, $deviceCode);
                }
            } else if ($task->isFinish = 0) {       //完成记录
                $set = [
                    'device_code' => $deviceCode,
                    'is_finish'   => 1,
                    'finish_time' => date("Y-m-d H:i:s")
                ];
                $rModel->updateData(['id' => $task->id], $set);
                $this->issueRewards($consumer->consumer_account_id, $consumer->hcp_account_id, $cgm->id, $taskType, $deviceCode);
            }
            $bindModel->updateData(['mobile' => $mobile], $bindSet);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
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

        if ($item->credits) {        //todo 发放 consumer 学分
            $uniqueId = $consumerAccountId . '_cgm_' . time() . '_' . randomKeys(6);
            $cParams  = [
                'account_id' => $consumerAccountId,
                'module'     => 'market',
                'remark'     => "name=CGM{$item->title};活动奖励",
                'store_id'   => 78,
                'uniqueId'   => $uniqueId,
                'score'      => $item->credits,
            ];
            $cRes     = (new YlyxuefenService())->addXuefen($cParams);

            Log::info('cgmConsumerIssueRewards', [$cParams, $cRes]);
        }

        if ($item->score) {          //todo 发放 hcp 佣金
            $hcpUser = (new UsersModel())->fetchRow(['account_id' => $docAccountId, 'is_enable' => 1], ['id']);
            $data    = [
                'user_id'        => $hcpUser->id,
                'hcp_account_id' => $docAccountId,
                'account_id'     => $consumerAccountId,
                'item_id'        => $deviceCode,
                'score'          => $item->score,
                'title'          => 'CGM_' . $item->title,
                'reward_res'     => 2,
                'type'           => ReportsModel::TYPE_CGM
            ];
            (new ReportsModel())->addDataGetId($data);
        }
    }
}
