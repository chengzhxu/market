<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceDoctorModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceLog;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceOrderItemModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceOrderModel;
use App\Http\Index\V1\Models\Activity\Pfizer\InsuranceTaskModel;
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
            $activity = (new InsuranceModel())->first($where, ['title', 'desc', 'img']);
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
            if (empty($params['docAccountId'])) return ['code' => 810001, 'msg' => '医生AccountId不能为空'];

            $model = new InsuranceOrderModel();
            $where = [
                'doc_account_id' => $params['docAccountId'],
                'mobile'         => $params['mobile'],
                'card_id'        => $this->pfizerConfig['jzCardId'],
                'is_delete'      => 0
            ];
            $row   = $model->first($where, ['id']);
            if ( !$row) {
                $data = [
                    'doc_account_id' => $params['docAccountId'],
                    'mobile'         => $params['mobile'],
                    'last_scan_time' => date('Y-m-d H:i:s'),
                    'card_id'        => $this->pfizerConfig['jzCardId']
                ];
                $model->addData($data);
            } else {
                $model->updateData([['id', $row->id]], ['last_scan_time' => date('Y-m-d H:i:s')]);
            }

            $encryptParams = [
                'mobile' => $params['mobile'],
                'source' => $this->pfizerConfig['source'],
                'cardId' => $this->pfizerConfig['jzCardId']
            ];
            $result        = ['encryptParams' => aesEncrypt($encryptParams, $this->pfizerConfig['jzEncryptKey'])];

            InsuranceLog::logs($params['docAccountId'], $params['mobile'], 'scan');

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

            if (empty($params['orderNum'])) return ['code' => 810020, 'msg' => '投保单号不能为空'];
            if (empty($params['mobile'])) return ['code' => 810021, 'msg' => '手机号不能为空'];
            if (empty($params['cardId'])) return ['code' => 810021, 'msg' => '权益卡ID不能为空'];
            $orderTime = !empty($params['orderTime']) ? $params['orderTime'] : date('Y-m-d H:i:s');

            $model     = new InsuranceOrderModel();
            $lastField = ['id', 'doc_account_id', 'order_num'];
            $lastRow   = $model->findLastRow($params['mobile'], $lastField);

            $insertData = [];
            $updateData = [];
            $task       = $this->findTask(0, FALSE);
            if ( !$lastRow || !empty($lastRow['order_num'])) {
                //todo 平台医生
                $docAccountId = !empty($lastRow['order_num']) ? $lastRow['doc_account_id'] : 101;
                $insertData   = [
                    'doc_account_id' => $docAccountId,
                    'mobile'         => $params['mobile'],
                    'last_scan_time' => date('Y-m-d H:i:s'),
                    'card_id'        => $params['cardId'],
                    'order_num'      => $params['orderNum'],
                    'order_time'     => $orderTime,
                    'status'         => InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS,
                    'credits'        => $task['credits'],
                    'total_credits'  => $task['credits']
                ];
            } else {
                //绑定保单号
                $docAccountId = $lastRow['doc_account_id'];
                $updateData   = [
                    'order_num'     => $params['orderNum'],
                    'order_time'    => $orderTime,
                    'status'        => InsuranceOrderModel::ORDER_STATUS_AUDIT_SUCCESS,
                    'credits'       => $task['credits'],
                    'total_credits' => $task['credits']
                ];
            }

            $this->sendDocCredit($docAccountId, $task['credits']);           //发放医生学分

            if ($insertData) {
                $model->addData($insertData);
            }

            if ($updateData) {
                $model->updateData([['id', $lastRow['id']]], $updateData);
            }

            InsuranceLog::logs($docAccountId, $params['mobile'], 'createOrder', $params);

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
                    //todo 获取保单学分 AND 发放医生学分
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

            if (empty($params['orderNum'])) return ['code' => 810040, 'msg' => '投保单号不能为空'];
            if (empty($params['mobile'])) return ['code' => 810041, 'msg' => '手机号不能为空'];
            $invoiceType = !empty($params['invoiceType']) ? $params['invoiceType'] : 0;
            if ( !$invoiceType || !in_array($invoiceType, InsuranceOrderItemModel::INVOICE_TYPE_ARR)) {
                return ['code' => 810042, 'msg' => '发票标识错误'];
            }

            $order = $this->checkOrder($params['orderNum'], $params['mobile']);
            if (is_array($order)) return ['code' => 810054, 'msg' => $order];

            $taskId = $this->findTask($invoiceType);

            $itemModel = new InsuranceOrderItemModel();
            $itemWhere = [
                'order_id'  => $order['id'],
                'task_id'   => $taskId,
                'is_delete' => 0
            ];
            $item      = $itemModel->first($itemWhere, ['id', 'status']);
            if ( !$item) {
                $itemData = [
                    'order_id' => $order['id'],
                    'task_id'  => $taskId,
                    'status'   => InsuranceOrderItemModel::ORDER_STATUS_AUDITING,
                ];
                $itemModel->addDataGetId($itemData);
            } else {
                $itemModel->updateData([['id', $item->id]], ['status' => InsuranceOrderItemModel::ORDER_STATUS_AUDITING]);
            }

            InsuranceLog::logs($order['doc_account_id'], $params['mobile'], 'uploadInvoice', $params);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 审核发票
     */
    public function auditInvoice(array $params)
    {
        DB::beginTransaction();
        try {
            Log::info(__METHOD__, ['params' => $params]);

            if (empty($params['orderNum'])) return ['code' => 810050, 'msg' => '投保单号不能为空'];
            if (empty($params['mobile'])) return ['code' => 810051, 'msg' => '手机号不能为空'];
            $invoiceType = !empty($params['invoiceType']) ? $params['invoiceType'] : 0;
            $auditType   = !empty($params['auditType']) ? $params['$auditType'] : 0;
            if ( !$invoiceType || !in_array($invoiceType, InsuranceOrderItemModel::INVOICE_TYPE_ARR)) {
                return ['code' => 810052, 'msg' => '发票标识错误'];
            }
            if ( !$auditType || !in_array($auditType, InsuranceOrderItemModel::INVOICE_AUDIT_TYPE)) {
                return ['code' => 810053, 'msg' => '审核类型错误'];
            }
            $auditRemark = !empty($params['auditRemark']) ? $params['auditRemark'] : '';

            $order = $this->checkOrder($params['orderNum'], $params['mobile']);
            if (is_string($order)) return ['code' => 810054, 'msg' => $order];

            $task = $this->findTask($invoiceType, FALSE);

            $itemModel = new InsuranceOrderItemModel();
            $itemWhere = [
                'order_id'  => $order['id'],
                'task_id'   => $task['id'],
                'is_delete' => 0
            ];
            $item      = $itemModel->first($itemWhere, ['id', 'status']);
            if ( !$item) {
                $itemData = [
                    'order_id' => $order['id'],
                    'task_id'  => $task['id'],
                    'status'   => InsuranceOrderItemModel::ORDER_STATUS_AUDITING,
                ];
                $itemId   = $itemModel->addDataGetId($itemData);
            } else {
                $itemId = $item['id'];
            }

            $set          = [];
            $doType       = '';
            $isSendCredit = FALSE;
            switch ($auditType) {
                case InsuranceOrderItemModel::INVOICE_AUDIT_TYPE_SUCCESS:       //通过
                    $taskWhere   = [
                        ['status', '=', 1],
                        ['index', '<', $invoiceType],
                        ['index', '!=', 0],
                    ];
                    $upTask      = (new InsuranceTaskModel())->getListAll($taskWhere, ['id', 'credits']);
                    $upTaskIdArr = array_column($upTask, 'id');
                    //判断前置任务是否都已完成
                    $upInvoiceFlag = $itemModel->checkUpInvoice($upTaskIdArr, $order['id']);
                    $status        = InsuranceOrderItemModel::ORDER_STATUS_PEND;
                    if ($upInvoiceFlag) {               //通过前置任务
                        $status       = InsuranceOrderItemModel::ORDER_STATUS_SUCCESS;
                        $isSendCredit = TRUE;
                        $this->auditUpTask($order['id'], $upTaskIdArr);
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
                $this->sendDocCredit($order['doc_account_id'], $task['credits']);
            }

            InsuranceLog::logs($order['doc_account_id'], $params['mobile'], $doType, $params);

            DB::commit();
        } catch (\Exception $e) {
            Log::error(__METHOD__, ['params' => $params, 'errMsg' => $e->getMessage(), 'errLine' => $e->getLine()]);
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    private function checkOrder($orderNum = '', $mobile = '')
    {
        if ( !$orderNum || !$mobile) return "投保单号和手机号不能为空";

        $orderModel = new InsuranceOrderModel();
        $orderWhere = ['order_num' => $orderNum];
        $field      = ['id', 'doc_account_id', 'mobile'];
        $order      = $orderModel->first($orderWhere, $field);
        if ( !$order) return '未找到对应的投保信息';
        if ($order['mobile'] != $mobile) return '投保信息与当前用户不匹配';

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
            $taskId = $task['id'];
        }

        return $onlyId ? $taskId : $task;
    }

    //通过前置任务
    private function auditUpTask($orderId = '', $upTaskIdArr = [])
    {
        if ( !$orderId || !$upTaskIdArr) return FALSE;

    }

    /**
     * 发放医生学分
     */
    private function sendDocCredit($docAccountId = 0, $credit = 0)
    {

    }
}
