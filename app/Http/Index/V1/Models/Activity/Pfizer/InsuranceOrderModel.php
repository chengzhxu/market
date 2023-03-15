<?php

namespace App\Http\Index\V1\Models\Activity\Pfizer;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class InsuranceOrderModel extends BaseModel
{
    protected $conn = 'db_conf';
    protected $tableName = 't_pfizer_insurance_activity_order';

    //保单状态
    const ORDER_STATUS_NO = 0;                              //未创建
    const ORDER_STATUS_AUDITING = 1;                        //审核中
    const ORDER_STATUS_AUDIT_FAIL = 2;                      //审核失败
    const ORDER_STATUS_AUDIT_PEND = 3;                      //待通过
    const ORDER_STATUS_AUDIT_SUCCESS = 4;                   //审核通过

    //审核类型
    const ORDER_AUDIT_TYPE_SUCCESS = 1;                         //通过
    const ORDER_AUDIT_TYPE_REJECT = 2;                         //驳回
    const ORDER_AUDIT_TYPE = [self::ORDER_AUDIT_TYPE_SUCCESS, self::ORDER_AUDIT_TYPE_REJECT];


    public function findLastRow($mobile = '', $fields = ['*'])
    {
        if ( !$mobile) return [];

//        $lineTimes = time() - 24 * 3600;
//        $time      = date('Y-m-d H:i:s', $lineTimes);
        $where     = [
            ['mobile', '=', $mobile],
            ['is_delete', '=', 0],
//            ['last_scan_time', '>', $time]
        ];

        return DB::connection($this->conn)->table($this->tableName)
            ->where($where)
            ->orderBy('last_scan_time', 'desc')
            ->first($fields);
    }

    public function countUser($docAccountId = NULL, $isFinish = FALSE)
    {
        if ( !$docAccountId) return 0;

        $where = [
            'doc_account_id' => $docAccountId,
            'is_delete'      => 0
        ];
        if ($isFinish) $where['is_finish'] = 1;

        return DB::connection($this->conn)->table($this->table())->where($where)->count();
    }

    public function sumCredit($docAccountId = NULL)
    {
        if ( !$docAccountId) return 0;

        $where = [
            'doc_account_id' => $docAccountId,
            'is_delete'      => 0
        ];

        return DB::connection($this->conn)->table($this->table())->where($where)->sum('total_credits');
    }
}
