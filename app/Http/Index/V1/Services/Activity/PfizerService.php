<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceDoctorModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceLog;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceOrderItemModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceOrderModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceTaskModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PfizerService
{
    /**
     * 辉瑞保险项目
     */

    private $pfizerConfig;

    public function __construct()
    {
        $this->pfizerConfig = config('app.pfizer_insurance');
    }


    /**
     * 获取活动详情内容
     */
    public function findActivityInfo($docAccountId = NULL)
    {
        DB::beginTransaction();
        try {
            if (empty($docAccountId)) return ['code' => 810001, 'msg' => '医生AccountId不能为空'];

            //check 医生
            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($docAccountId);
            if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
                return ['code' => 810002, 'msg' => '您还未审核认证，不能参加该活动'];
            }

            $where    = [
                ['status', '=', 1],
                ['dead_time', '>', date('Y-m-d H:s:i')]
            ];
            $activity = (new InsuranceModel())->first($where, ['title', 'desc', 'img', 'credits']);
            if ( !$activity) return ['code' => 810002, 'msg' => '活动已结束'];

            $qrCode = $this->createDoctorQrCode($docAccountId);
            if ( !$qrCode) return ['code' => 810002, 'msg' => '医生活动二维码生成失败'];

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


    /**
     * 参与活动
     */
    public function joinActivity(array $params)
    {
        DB::beginTransaction();
        try {
            if (empty($params['mobile'])) return ['code' => 810001, 'msg' => '手机号不能为空'];
            $docAccountId = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;
            $nickname     = !empty($params['nickname']) ? empty($params['nickname']) : NULL;

            $model = new InsuranceOrderModel();
            if ($docAccountId) {
                $where = [
                    'doc_account_id' => $docAccountId,
                    'mobile'         => $params['mobile'],
                    'card_id'        => $this->pfizerConfig['jzCardId'],
                    'is_delete'      => 0
                ];
                $row   = $model->first($where, ['id']);
                if ( !$row) {
                    $insertData = [
                        'doc_account_id' => $docAccountId,
                        'mobile'         => $params['mobile'],
                        'nickname'       => $nickname,
                        'last_scan_time' => date('Y-m-d H:i:s'),
                        'card_id'        => $this->pfizerConfig['jzCardId']
                    ];
                } else {
                    $model->updateData([['id', $row->id]], ['last_scan_time' => date('Y-m-d H:i:s')]);
                }
            } else {      //获取最后一次扫码医生
                $lastRow = $model->findLastRow($params['mobile'], $this->pfizerConfig['jzCardId'], ['doc_account_id']);
                if ($lastRow) {
                    $docAccountId = $lastRow->doc_account_id;
                } else {
                    $insertData = [
                        'doc_account_id' => $this->pfizerConfig['ylyDocAccountId'],
                        'mobile'         => $params['mobile'],
                        'nickname'       => $nickname,
                        'last_scan_time' => date('Y-m-d H:i:s'),
                        'card_id'        => $this->pfizerConfig['jzCardId']
                    ];
                }
            }

            if ( !empty($insertData)) $model->addData($insertData);
            if ( !$docAccountId) $docAccountId = $this->pfizerConfig['ylyDocAccountId'];
            InsuranceLog::logs($docAccountId, $params['mobile'], 'scan');

            $encryptParams = [
                'phone'      => $params['mobile'],
                'channel'    => $this->pfizerConfig['source'],
                'serverCode' => $this->pfizerConfig['jzCardId'],
                'doctorCode' => $docAccountId
            ];
            $result        = ['encryptParams' => aesEncrypt($encryptParams, $this->pfizerConfig['jzEncryptKey'])];

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => '', 'data' => $result];
    }


    private function createDoctorQrCode($docAccountId = '')
    {
        try {
            if ( !$docAccountId) return FALSE;

            $model = new InsuranceDoctorModel();
            $where = ['doc_account_id' => $docAccountId];
            $row   = $model->first($where, ['id', 'qr_code', 'overdue_time']);
            if ($row && !empty($row->qr_code) && !empty($row->overdue_time) && strtotime($row->overdue_time) > time()) {
                return $row->qr_code;
            }

            if ( !$this->pfizerConfig) return FALSE;

            //生成二维码
            $appid  = $this->pfizerConfig['appid'];
            $path   = $this->pfizerConfig['mpPath'];
            $scene  = ['docAccountId' => strval($docAccountId)];
            $params = [
                'appId'           => $appid,
                'inviterId'       => $docAccountId,
                'inviterRole'     => 'Doctor',
                'inviteChannel'   => 'YLY_APP_HEALTH',
                'page'            => $path,
                'sceneExtendJson' => $scene
            ];
            $qrCode = (new MiddleService())->getMiniQRCode($params);
            if ( !$qrCode) return FALSE;

            $expireDate = !empty($qrCode['expireDate']) ? $qrCode['expireDate'] : date('Y-m-d H:i:s', time() + 3600 * 24 * 365);
            $data       = ['qr_code' => $qrCode['qrCodeUrl'], 'overdue_time' => $expireDate];
            if ($row) {
                $flag = $model->updateData([['id', $row->id]], $data);
            } else {
                $data['doc_account_id'] = $docAccountId;
                $flag                   = $model->addData($data);
            }
            if ( !$flag) return FALSE;

            return $qrCode['qrCodeUrl'];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['docAccountId' => $docAccountId, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return FALSE;
        }
    }

    /**
     * 创建保单
     */
    public function createOrder(array $params)
    {
        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params]);

            $decryptData = $this->decryptParams($params);
            Log::info(__METHOD__, ['decryptData' => $decryptData]);

            if ( !$decryptData) return ['code' => 810020, 'msg' => '请求参数异常'];

            if (empty($decryptData['orderNum'])) return ['code' => 810021, 'msg' => '投保单号不能为空'];
            if (empty($decryptData['mobile'])) return ['code' => 810021, 'msg' => '手机号不能为空'];
            if (empty($decryptData['cardId'])) return ['code' => 810021, 'msg' => '权益卡ID不能为空'];
            $orderTime    = !empty($decryptData['orderTime']) ? $decryptData['orderTime'] : date('Y-m-d H:i:s');
            $docAccountId = !empty($decryptData['doctorCode']) ? $decryptData['doctorCode'] : $this->pfizerConfig['ylyDocAccountId'];

            $model = new InsuranceOrderModel();
            $field = ['id', 'order_num'];

            $orderWhere = ['order_num' => $decryptData['orderNum']];
            $order      = $model->first($orderWhere, $field);
            if ($order) return ['code' => 810021, 'msg' => '投保单号已存在'];

            $where   = [
                'doc_account_id' => $docAccountId,
                'mobile'         => $decryptData['mobile'],
                'card_id'        => $decryptData['cardId'],
                'is_delete'      => 0
            ];
            $lastRow = $model->first($where, $field);

            $insertData = [];
            $updateData = [];
            $task       = $this->findTask(0, FALSE);
            if ( !$lastRow || !empty($lastRow->order_num)) {
                $insertData = [
                    'doc_account_id' => $docAccountId,
                    'mobile'         => $decryptData['mobile'],
                    'last_scan_time' => date('Y-m-d H:i:s'),
                    'card_id'        => $decryptData['cardId'],
                    'order_num'      => $decryptData['orderNum'],
                    'order_time'     => $orderTime,
                    'status'         => InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS,
                    'credits'        => $task->credits,
                    'total_credits'  => $task->credits
                ];
            } else {
                //绑定保单号
                $updateData = [
                    'order_num'     => $decryptData['orderNum'],
                    'order_time'    => $orderTime,
                    'status'        => InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS,
                    'credits'       => $task->credits,
                    'total_credits' => $task->credits
                ];
            }

            $flag = FALSE;
            if ($insertData) $flag = $model->addData($insertData);

            if ($updateData) $flag = $model->updateData([['id', $lastRow->id]], $updateData);

            if ($flag) $this->sendDocCredit($docAccountId, $task->credits);           //发放医生学分

            InsuranceLog::logs($docAccountId, $decryptData['mobile'], 'createOrder', $decryptData);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 审核保单 【废除】
     */
    public function auditOrder(array $params)
    {
        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params]);

            if (empty($params['orderNum'])) return ['code' => 810030, 'msg' => '投保单号不能为空'];
            if (empty($params['mobile'])) return ['code' => 810031, 'msg' => '手机号不能为空'];
            $auditType = !empty($params['auditType']) ? $params['auditType'] : 0;
            if ( !$auditType) return ['code' => 810032, 'msg' => '操作类型不能为空'];
            if ( !in_array($auditType, InsuranceOrderModel::ORDER_AUDIT_TYPE)) {
                return ['code' => 810032, 'msg' => '操作类型错误'];
            }
            $auditRemark = !empty($params['auditRemark']) ? $params['auditRemark'] : '';

            $model = new InsuranceOrderModel();
            $order = $this->checkOrder($params['orderNum'], $params['mobile']);
            if (is_string($order)) return ['code' => 810034, 'msg' => $order];

            $doType = '';
            $set    = [];
            switch ($auditType) {
                case InsuranceOrderModel::ORDER_AUDIT_TYPE_SUCCESS:           //审核通过
                    $task = $this->findTask(0, FALSE);
                    $set  = [
                        'status'        => InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS,
                        'audit_remark'  => $auditRemark,
                        'audit_time'    => date('Y-m-d H:i:s'),
                        'credits'       => $task['credits'],
                        'total_credits' => $task['credits']
                    ];
                    $this->sendDocCredit($order['doc_account_id'], $task['credits']);           //发放医生学分
                    $doType = 'audit_order_success';
                    break;
                case InsuranceOrderModel::ORDER_AUDIT_TYPE_REJECT:            //驳回
                    $set    = [
                        'status'       => InsuranceOrderModel::ORDER_STATUS_AUDIT_FAIL,
                        'audit_remark' => $auditRemark,
                        'audit_time'   => date('Y-m-d H:i:s')
                    ];
                    $doType = 'audit_order_reject';
                    break;
            }
            if ($set) $model->updateData([['id', $order['id']]], $set);

            InsuranceLog::logs($order['doc_account_id'], $order['mobile'], $doType, $params);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 上传发票
     */
    public function uploadInvoice(array $params)
    {
        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params]);

            $decryptData = $this->decryptParams($params);
            Log::info(__METHOD__, ['decryptData' => $decryptData]);

            if ( !$decryptData) return ['code' => 810040, 'msg' => '请求参数异常'];

            if (empty($decryptData['orderNum'])) return ['code' => 810041, 'msg' => '投保单号不能为空'];
            if (empty($decryptData['mobile'])) return ['code' => 810041, 'msg' => '手机号不能为空'];
            if (empty($decryptData['cardId'])) return ['code' => 810041, 'msg' => '权益卡ID不能为空'];
            $invoiceType = !empty($decryptData['invoiceType']) ? $decryptData['invoiceType'] : 0;
            if ( !$invoiceType || !in_array($invoiceType, InsuranceOrderItemModel::INVOICE_TYPE_ARR)) {
                return ['code' => 810042, 'msg' => '发票标识错误'];
            }

            $order = $this->checkOrder($decryptData['orderNum'], $decryptData['mobile'], $decryptData['cardId']);
            if (is_string($order)) return ['code' => 810044, 'msg' => $order];

            $taskId = $this->findTask($invoiceType);

            $itemModel = new InsuranceOrderItemModel();
            $itemWhere = [
                'order_id'  => $order->id,
                'task_id'   => $taskId,
                'is_delete' => 0
            ];
            $item      = $itemModel->first($itemWhere, ['id', 'status']);
            if ($item) return ['code' => 810055, 'msg' => '发票已存在'];

            $itemData = [
                'order_id' => $order->id,
                'task_id'  => $taskId,
                'status'   => InsuranceOrderItemModel::ORDER_STATUS_AUDITING,
            ];
            $itemModel->addDataGetId($itemData);

            InsuranceLog::logs($order->doc_account_id, $decryptData['mobile'], 'uploadInvoice', $decryptData);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 审核发票
     */
    public function auditInvoice(array $params)
    {
        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params]);

            $decryptData = $this->decryptParams($params);
            Log::info(__METHOD__, ['decryptData' => $decryptData]);

            if ( !$decryptData) return ['code' => 810050, 'msg' => '请求参数异常'];

            if (empty($decryptData['orderNum'])) return ['code' => 810051, 'msg' => '投保单号不能为空'];
            if (empty($decryptData['mobile'])) return ['code' => 810051, 'msg' => '手机号不能为空'];
            if (empty($decryptData['cardId'])) return ['code' => 810051, 'msg' => '权益卡ID不能为空'];
            $invoiceType = !empty($decryptData['invoiceType']) ? $decryptData['invoiceType'] : 0;
            $auditType   = !empty($decryptData['auditType']) ? $decryptData['auditType'] : 0;
            if ( !$invoiceType || !in_array($invoiceType, InsuranceOrderItemModel::INVOICE_TYPE_ARR)) {
                return ['code' => 810052, 'msg' => '发票标识错误'];
            }
            if ( !$auditType || !in_array($auditType, InsuranceOrderItemModel::INVOICE_AUDIT_TYPE)) {
                return ['code' => 810053, 'msg' => '审核类型错误'];
            }
            $auditRemark = !empty($decryptData['auditRemark']) ? $decryptData['auditRemark'] : '';

            $orderModel = new InsuranceOrderModel();
            $order      = $this->checkOrder($decryptData['orderNum'], $decryptData['mobile'], $decryptData['cardId'], $orderModel);
            if (is_string($order)) return ['code' => 810054, 'msg' => $order];

            $task = $this->findTask($invoiceType, FALSE);

            $itemModel = new InsuranceOrderItemModel();
            $itemWhere = [
                'order_id'  => $order->id,
                'task_id'   => $task->id,
                'is_delete' => 0
            ];
            $item      = $itemModel->first($itemWhere, ['id', 'status']);
            if ( !$item) {
                $itemData = [
                    'order_id' => $order->id,
                    'task_id'  => $task->id,
                    'status'   => InsuranceOrderItemModel::ORDER_STATUS_AUDITING,
                ];
                $itemId   = $itemModel->addDataGetId($itemData);
            } else {
                if ($item->status == InsuranceOrderItemModel::ORDER_STATUS_SUCCESS) {
                    return ['code' => 810055, 'msg' => '该发票已审核通过，不能重复审核'];
                }
                $itemId = $item->id;
            }

            $set          = [];
            $doType       = '';
            $isSendCredit = FALSE;
            $fCredits     = 0;          //pending 学分
            $isFinish     = 0;          //投保单发票是否全部上传完成且审核通过
            switch ($auditType) {
                case InsuranceOrderItemModel::INVOICE_AUDIT_TYPE_SUCCESS:       //通过
                    $tasks       = (new InsuranceTaskModel())->taskList();
                    $upTaskIdArr = [];
                    $downTaskArr = [];
                    foreach ($tasks as $t) {
                        if ($t->index < $invoiceType) {
                            $upTaskIdArr[] = $t->id;
                        } else if ($t->index != $invoiceType) {
                            $downTaskArr[] = ['id' => $t->id, 'credits' => $t->credits, 'index' => $t->index];
                        }
                    }
                    //判断前置任务是否都已完成
                    $upInvoiceFlag = $itemModel->checkUpInvoice($upTaskIdArr, $order->id);
                    $status        = InsuranceOrderItemModel::ORDER_STATUS_PEND;
                    if ($upInvoiceFlag) {               //通过前置任务
                        $status       = InsuranceOrderItemModel::ORDER_STATUS_SUCCESS;
                        $isSendCredit = TRUE;
                        [$fCredits, $isFinish] = $this->auditUpTask($order->doc_account_id, $order->id, $downTaskArr, $itemModel);
                    }
                    $set    = [
                        'status'       => $status,
                        'audit_remark' => $auditRemark,
                        'audit_time'   => date('Y-m-d H:i:s'),
                    ];
                    $doType = 'audit_invoice_success';
                    break;
                case InsuranceOrderItemModel::INVOICE_AUDIT_TYPE_REJECT:        //驳回
                    $set    = [
                        'status'       => InsuranceOrderItemModel::ORDER_STATUS_AUDIT_FAIL,
                        'audit_remark' => $auditRemark,
                        'audit_time'   => date('Y-m-d H:i:s'),
                    ];
                    $doType = 'audit_invoice_reject';
                    break;
            }
            if ($set) $itemModel->updateData([['id', $itemId]], $set);
            if ($isSendCredit) {
                $this->sendDocCredit($order->doc_account_id, $task->credits, $invoiceType);
                $fCredits += $task->credits;
            }

            $orderSet = [];
            if ($fCredits) $orderSet['total_credits'] = $order->total_credits + $fCredits;
            if ($isFinish) $orderSet['is_finish'] = 1;

            if ($orderSet) $orderModel->updateDataKV(['id' => $order->id], $orderSet);

            InsuranceLog::logs($order->doc_account_id, $decryptData['mobile'], $doType, $decryptData);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    private function decryptParams(array $params)
    {
        if (empty($params['data'])) return FALSE;

        $decryptData = aesDecrypt($params['data'], $this->pfizerConfig['encryptKey']);
        if ( !$decryptData) return FALSE;

        return json_decode($decryptData, TRUE);
    }


    private function checkOrder($orderNum = '', $mobile = '', $cardId = '', $orderModel = NULL)
    {
        if ( !$orderNum || !$mobile) return "投保单号和手机号不能为空";

        if ( !$orderModel) $orderModel = new InsuranceOrderModel();
        $orderWhere = ['order_num' => $orderNum];
        $field      = ['id', 'doc_account_id', 'mobile', 'card_id', 'total_credits'];
        $order      = $orderModel->first($orderWhere, $field);
        if ( !$order) return '未找到对应的投保信息';
        if ($order->mobile != $mobile) return '投保信息与当前用户不匹配';
        if ($cardId && $order->card_id != $cardId) return '投保信息与当前用户不匹配';

        return $order;
    }


    private function findTask($invoiceType = 1, $onlyId = TRUE)
    {
        $taskModel = new InsuranceTaskModel();
        $taskWhere = ['index' => $invoiceType, 'status' => 1];
        $task      = $taskModel->first($taskWhere, ['id', 'credits']);
        if ( !$task) {
            $taskData = [
                'name'   => '第' . $invoiceType . '针',
                'index'  => $invoiceType,
                'status' => 1
            ];
            $taskId   = $taskModel->addDataGetId($taskData);
            $task     = ['id' => $taskId, 'credits' => 0];
        } else {
            $taskId = $task->id;
        }

        return $onlyId ? $taskId : $task;
    }

    //通过前置任务
    private function auditUpTask($docAccountId = '', $orderId = '', $upTaskArr = [], $itemModel = NULL)
    {
        if ( !$docAccountId || !$orderId) return [0, 0];
        if ( !$upTaskArr) return [0, 1];

        if ( !$itemModel) $itemModel = new InsuranceOrderItemModel();

        $where       = [
            'order_id'  => $orderId,
            'is_delete' => 0
        ];
        $field       = ['status', 'id'];
        $totalCredit = 0;
        $count       = 0;
        foreach ($upTaskArr as $row) {
            $where['task_id'] = $row['id'];
            $item             = $itemModel->first($where, $field);
            if ( !$item) continue;
            if ($item->status == InsuranceOrderItemModel::ORDER_STATUS_SUCCESS) $count++;

            if ($item->status == InsuranceOrderItemModel::ORDER_STATUS_PEND) {
                $this->sendDocCredit($docAccountId, $row['credits'], $row['index']);
                $itemModel->updateDataKV(['id' => $item->id], ['status' => InsuranceOrderItemModel::ORDER_STATUS_SUCCESS]);
                $totalCredit += $row['credits'];
                $count++;
            } else {
                break;
            }
        }
        $isFinish = $count == count($upTaskArr) ? 1 : 0;

        return [$totalCredit, $isFinish];
    }

    /**
     * 发放医生学分
     */
    private function sendDocCredit($docAccountId = 0, $credit = 0, $index = 0)
    {
        if ( !$docAccountId || !$credit) return FALSE;

        $middleService = new MiddleService();
        $middleDocInfo = $middleService->getMiddleDocInfo($docAccountId);
        if (empty($middleDocInfo)) FALSE;

        $remark = 'PCV13投保单激活';
        switch ($index) {
            case 1:
                $remark = 'PCV13首次宣教';
                break;
            case 2:
                $remark = 'PCV13第2次宣教';
                break;
            case 3:
                $remark = 'PCV13第3次宣教';
                break;
        }

        $uniqueId    = $docAccountId . '_pfizer_' . time() . '_' . randomKeys(6);
        $jifenParams = [
            'module'     => 'market',
            'account_id' => $docAccountId,
            'store_id'   => 78,
            'uniqueId'   => $uniqueId,
            'score'      => $credit,
            'remark'     => "name={$remark};活动奖励",
        ];

        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        Log::info('docPfizerInsurance', [$jifenParams, $jifenRes]);

        if ($jifenRes['code'] == 200) return TRUE;

        return FALSE;
    }

    /**
     * 医生记录概览
     */
    public function pfizerOverview(array $params)
    {
        try {
            $docAccountId = !empty($params['docAccountId']) ? $params['docAccountId'] : NULL;

            if ( !$docAccountId) return [];

            $model    = new InsuranceOrderModel();
            $type     = !empty($params['type']) ? $params['type'] : 0;          //类型 - 0：全部；1：已完成；2：进行中
            $page     = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

            $where = [
                'doc_account_id' => $docAccountId,
                'is_delete'      => 0
            ];

            $totalUser   = $model->count($where, 'id');
            $totalCredit = $model->sumCredit($docAccountId);
            switch ($type) {
                case 1:
                    $where['is_finish'] = 1;
                    break;
                case 2:
                    $where['is_finish'] = 0;
                    break;
            }

            $orderField = [
                'id', 'mobile', 'nickname', 'status', 'credits', 'total_credits as totalCredits',
                'is_finish as isFinish', 'update_time as lastTime'
            ];
            $orderList  = $model->search($where, ['offset' => $page, 'limit' => $pageSize], 'last_scan_time', $orderField);
            $orderList  = json_decode(json_encode($orderList), TRUE);
            if ($orderList) {
                $orderIdArr = array_column($orderList, 'id');
                $itemModel  = new InsuranceOrderItemModel();
                $taskModel  = new InsuranceTaskModel();

                $itemList = $itemModel->fetchItemList($orderIdArr);
                $itemList = json_decode(json_encode($itemList), TRUE);
                $itemArr  = [];
                foreach ($itemList as $item) {
                    $itemArr[$item['orderId']][$item['taskId']] = $item;
                }

                $taskList  = $taskModel->taskList(FALSE);
                $taskList  = json_decode(json_encode($taskList), TRUE);
                $orderTask = [];
                if ($taskList) {
                    $orderTask = $taskList[0];
                    unset($taskList[0]);
                }
                $taskCreditArr = array_column($taskList, 'credits');
                $taskCredits   = array_sum($taskCreditArr);

                foreach ($orderList as &$row) {
                    if (checkMobile($row['mobile'])) {
                        $row['mobile'] = substr_replace($row['mobile'], '****', 3, 4);
                    }
                    $row['noCredits'] = $taskCredits;
                    $row['lastTime']  = date('Y-m-d H:i', strtotime($row['lastTime']));
                    $nextTips         = '';
                    if ($row['status'] != InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS) {
                        $nextTips         = '待激活';
                        $row['noCredits'] += $row['credits'];
                    }
                    $items = [
                        [
                            'name'    => $orderTask ? $orderTask['name'] : '',
                            'status'  => $row['status'],
                            'credits' => $orderTask ? $orderTask['credits'] : 0
                        ]
                    ];
                    foreach ($taskList as $key => $task) {
                        $item = isset($itemArr[$row['id']][$task['id']]) ? $itemArr[$row['id']][$task['id']] : [];
                        if ($item) {
                            //$nextTips = '';
                            if (empty($row['lastTime']) || $row['lastTime'] < $item['updateTime']) {
                                $row['lastTime'] = date('Y-m-d H:i', strtotime($item['updateTime']));
                            }
                            switch ($item['status']) {
                                case InsuranceOrderItemModel::ORDER_STATUS_SUCCESS:
                                    $row['noCredits'] -= $task['credits'];
                                    break;
                                case InsuranceOrderItemModel::ORDER_STATUS_AUDITING:
                                    if ( !$nextTips) $nextTips = '第' . number2Chinese($key) . '张审核中';
                                    break;
                                case InsuranceOrderItemModel::ORDER_STATUS_AUDIT_FAIL:
                                    if ( !$nextTips) $nextTips = '第' . number2Chinese($key) . '张审核失败';
                                    break;
                                case InsuranceOrderItemModel::ORDER_STATUS_PEND:
                                    if ( !$nextTips) $nextTips = '第' . number2Chinese($key) . '张待通过';
                                    break;
                            }

                            $items[] = [
                                'name'    => $task['name'],
                                'status'  => $item['status'],
                                'credits' => $task['credits']
                            ];
                        } else {
                            $items[] = [
                                'name'    => $task['name'],
                                'status'  => 0,
                                'credits' => $task['credits']
                            ];
                            if ( !$nextTips) $nextTips = '待上传第' . number2Chinese($key) . '张';
                        }
                    }
                    if ($row['isFinish'] == 1) $nextTips = '已完成';

                    $row['nextTips'] = $nextTips;
                    $row['item']     = $items;
                }
            }

            $where['is_finish'] = 1;
            $finishUser         = $model->count($where, 'id');

            return [
                'total'         => $totalUser,
                'finishedCount' => $finishUser,
                'inCount'       => $totalUser - $finishUser,
                'credits'       => $totalCredit,
                'page'          => $page,
                'list'          => $orderList
            ];
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);

            return [];
        }
    }
}
