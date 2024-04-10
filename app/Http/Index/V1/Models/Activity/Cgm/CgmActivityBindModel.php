<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityBindModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_consumer_bind';

    public function fetchRow($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }

    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->insertGetId($data);
    }

    public function updateData($where = [], $set = [])
    {
        if ( !$where || !$set) return FALSE;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->update($set);
    }

    /**
     * 获取指定销售 hcp 绑定的用户数
     *
     * @params $userId      销售ID
     */
    public function countBindByUser($userId = NULL, $startTime = NULL, $endTime = NULL)
    {
        if ( !$userId) return 0;

        $where = " dis.user_id = {$userId} and bind.bind_time > dis.scan_time ";
        if ($startTime && $endTime) {
            $where .= " and bind.bind_time >= {$startTime} and bind.bind_time <= {$endTime} ";
        }

        $sql = "select count(bind.id) as counts from " . $this->tabName . " bind
                inner join market_sfe_distribution dis on dis.hcp_accountid = bind.hcp_account_id where " . $where;
        $res = DB::connection('db_conf')->select($sql);
        $res = json_decode(json_encode($res), TRUE);

        return $res ? $res[0]['counts'] : 0;
    }

    /**
     * 获取指定团队 hcp 绑定的用户数
     *
     * @params $teamId      团队ID
     */
    public function countBindByTeam($teamId = NULL, $startTime = NULL, $endTime = NULL)
    {
        if ( !$teamId) return 0;

        $where = "u.team_id = {$teamId} and bind.bind_time > dis.scan_time ";

        if ($startTime && $endTime) {
            $where .= " and bind.bind_time >= {$startTime} and bind.bind_time <= {$endTime} ";
        }

        $sql = "select count(bind.id) counts from " . $this->tabName . " bind
                inner join market_sfe_distribution as dis on dis.hcp_accountid = bind.hcp_account_id
                inner join market_sfe_users as u on u.id = dis.user_id where " . $where;

        $res = DB::connection($this->conn)->select($sql);
        $res = json_decode(json_encode($res), TRUE);

        return $res ? $res[0]['counts'] : 0;
    }
}
