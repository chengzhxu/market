<?php

namespace App\Http\Index\V1\Models\Activity\Pfizer;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class InsuranceOrderItemModel extends BaseModel
{
    protected $conn = 'db_conf';
    protected $tableName = 't_pfizer_insurance_activity_order_item';

    //保单状态
    const ORDER_STATUS_NO = 0;                              //未创建
    const ORDER_STATUS_AUDITING = 1;                        //审核中
    const ORDER_STATUS_AUDIT_FAIL = 2;                      //审核失败
    const ORDER_STATUS_PEND = 3;                            //待通过
    const ORDER_STATUS_SUCCESS = 4;                         //审核通过

    //审核类型
    const INVOICE_AUDIT_TYPE_SUCCESS = 1;                         //通过
    const INVOICE_AUDIT_TYPE_REJECT = 2;                         //驳回
    const INVOICE_AUDIT_TYPE = [self::INVOICE_AUDIT_TYPE_SUCCESS, self::INVOICE_AUDIT_TYPE_REJECT];

    //发票类型类型
    const INVOICE_TYPE_ONE = 1;                             //第一针
    const INVOICE_TYPE_TWO = 2;                             //第二针
    const INVOICE_TYPE_THREE = 3;                           //第三针
    const INVOICE_TYPE_ARR = [self::INVOICE_TYPE_ONE, self::INVOICE_TYPE_TWO, self::INVOICE_TYPE_THREE];


    /**
     * 检查前置发票是否完成
     *
     * @params $upTaskIdArr             前置任务id
     * @params $orderId                 投保订单id
     */
    public function checkUpInvoice($upTaskIdArr = [], $orderId = '')
    {
        if ( !$orderId) return FALSE;

        if ( !$upTaskIdArr) return TRUE;
        $where = [
            'order_id'  => $orderId,
            'status'    => self::ORDER_STATUS_SUCCESS,
            'is_delete' => 0
        ];

        $fTask      = DB::connection($this->conn)->table($this->table())
            ->where($where)
            ->whereIn('task_id', $upTaskIdArr)
            ->groupBy('task_id')
            ->orderBy('task_id', 'desc')
            ->get(['task_id']);
        $fTask      = json_decode(json_encode($fTask), TRUE);
        $fTaskIdArr = array_column($fTask, 'task_id');

        if ( !array_diff($upTaskIdArr, $fTaskIdArr)) return TRUE;

        return FALSE;
    }

    public function fetchItemList($orderIdArr = [])
    {
        if ( !$orderIdArr) return [];

        $where = ['is_delete' => 0];
        $field = [
            'status', 'audit_time as auditTime', 'task_id as taskId',
            'order_id as orderId', 'update_time as updateTime'
        ];

        return DB::connection($this->conn)->table($this->tableName)
            ->where($where)->whereIn('order_id', $orderIdArr)
            ->get($field);
    }
}
