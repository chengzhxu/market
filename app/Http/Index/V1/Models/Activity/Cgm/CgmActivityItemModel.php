<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityItemModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_activity_item';

    //类型
    const TASK_TYPE_EDU = 0;                            //宣教
    const TASK_TYPE_AN = 1;                             //激活新客
    const TASK_TYPE_AO = 2;                             //激活老客
    const TASK_TYPE_AR = 3;                             //重复激活

    //状态
    const TASK_STATUS_ON = 1;
    const TASK_STATUS_OFF = 0;


    public function fetchAll($where = [])
    {
        $where['status'] = self::TASK_STATUS_ON;
        $fields          = ['id', 'credits'];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->get($fields)->toArray();
    }


    public function fetchRow($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        $where['status'] = self::TASK_STATUS_ON;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }


    public function fetchItem($type = 0)
    {
        $t = self::TASK_TYPE_EDU;
        switch ($type) {
            case 1:             //激活新客
                $t = self::TASK_TYPE_AN;
                break;
            case 2:             //激活老客
                $t = self::TASK_TYPE_AO;
                break;
            case 3:             //重复激活
                $t = self::TASK_TYPE_AR;
                break;
        }

        $where = [
            'status' => self::TASK_STATUS_ON,
            'type'   => $t
        ];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first(['id']);
    }
}
