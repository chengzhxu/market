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

        $where = [
            ['dis.user_id', '=', $userId],
            ['bind.bind_time', '>', 'dis.scan_time']
        ];
        if ($startTime && $endTime) {
            $where[] = ['bind.bind_time', '>=', $startTime];
            $where[] = ['bind.bind_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tabName . ' as bind')
            ->join('market_sfe_distribution as dis', 'dis.hcp_accountid', '=', 'bind.hcp_account_id')
            ->where($where)->count('bind.id');
    }

    /**
     * 获取指定团队 hcp 绑定的用户数
     *
     * @params $teamId      团队ID
     */
    public function countBindByTeam($teamId = NULL, $startTime = NULL, $endTime = NULL)
    {
        if ( !$teamId) return 0;

        $where = [['u.team_id', '=', $teamId]];
        if ($startTime && $endTime) {
            $where[] = ['bind.bind_time', '>=', $startTime];
            $where[] = ['bind.bind_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tabName . ' as bind')
            ->join('market_sfe_distribution as dis', 'dis.hcp_accountid', '=', 'bind.hcp_account_id')
            ->join('market_sfe_users as u', 'u.id', '=', 'dis.user_id')
            ->where($where)->count('bind.id');
    }
}
