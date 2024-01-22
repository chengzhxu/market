<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityHcpModel
{
    protected $conn = 'db_conf';
    protected $tableName = 'market_sfe_cgm_activity_hcp';

    //获取医生参与记录
    public function findHcpRecord($cgmId = 0, $hcpAccountId = NULL)
    {
        if ( !$cgmId || !$hcpAccountId) return [];

        $where  = [
            'cgm_id'         => $cgmId,
            'hcp_account_id' => $hcpAccountId
        ];
        $fields = ['id', 'qr_code as qrCode', 'overdue_time as overdueTime'];

        return DB::connection($this->conn)->table($this->tableName)
            ->where($where)
            ->orderBy('create_time', 'desc')
            ->first($fields);
    }

    /**
     * 新增参与记录
     */
    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->insertGetId($data);
    }

    /**
     * 更新参与记录
     */
    public function updateData($where = [], $set = [])
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tableName)->where($where)->update($set);
    }
}
