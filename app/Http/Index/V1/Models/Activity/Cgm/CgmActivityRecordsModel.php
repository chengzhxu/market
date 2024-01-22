<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityRecordsModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_activity_records';


    public function fetchRow($where = [], $fields = ['*'])
    {
        if ($where) return [];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }

    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insertGetId($data);
    }

    public function insertData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insert($data);
    }

    public function updateData($where = [], $set = [])
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->update($set);
    }

    public function fetchCounts($where = [])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)
            ->where($where)->count('id');
    }

    public function fetchSum($where = [])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)
            ->where($where)->sum('credits');
    }

    /**
     * 分页查询
     */
    public function fetchList($docAccountId = NULL, $page = 1, $pageSize = 20, $type = 0)
    {
        if ( !$docAccountId) return [];

        $where = ['r.hcp_account_id' => $docAccountId];
        $order = 'r.create_time';
        switch ($type) {
            case 1:
                $where['r.is_finish'] = 1;
                $order                = 'r.finish_time';
                break;
            case  2:
                $where['r.is_finish'] = 0;
        }
        $fields = ['r.consumer_account_id as consumerAccountId', 'r.credits', 'r.is_finish as isFinish',
            'r.finish_time as finishTime', 'r.create_time as createTime', 'item.title', 'item.desc'
        ];

        $db = DB::connection('db_conf')
            ->table($this->tabName . ' as r')
            ->join('market_sfe_cgm_activity_item as item', 'r.cgm_item_id', '=', 'item.id')
            ->where($where)
            ->select($fields)
            ->orderBy('r.is_finish', 'desc')
            ->orderBy($order, 'desc');

        if ($page) $db->forPage($page, $pageSize);

        return $db->get()->toArray();
    }

    //check 任务完成情况
    public function checkTask($consumerAccountId = NULL, $type = 0)
    {
        if ( !$consumerAccountId) return [];

        $where = [
            'r.consumer_account_id' => $consumerAccountId,
            'item.type'             => $type,
            'item.status'           => CgmActivityItemModel::TASK_STATUS_ON
        ];

        $fields = ['r.id', 'r.credits', 'r.is_finish as isFinish'];

        return DB::connection('db_conf')
            ->table($this->tabName . ' as r')
            ->join('market_sfe_cgm_activity_item as item', 'r.cgm_item_id', '=', 'item.id')
            ->where($where)
            ->orderBy('r.is_finish', 'desc')
            ->first($fields);
    }
}
