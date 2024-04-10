<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmActivityRecordsModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_activity_records';

    const STATUS_OFF = 0;
    const STATUS_ON = 1;


    public function fetchRow($where = [], $fields = ['*'])
    {
        if ( !$where) return [];

        $where['status'] = self::STATUS_ON;

        return DB::connection($this->conn)->table($this->tabName)->where($where)->first($fields);
    }

    public function addData($data = [])
    {
        if ( !$data) return FALSE;

        $data['status'] = self::STATUS_ON;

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

        $where['status'] = self::STATUS_ON;

        return DB::connection($this->conn)->table($this->tabName)
            ->where($where)->count('id');
    }

    /**
     * 获取指定销售下 hcp 绑定用户完成科教任务数
     */
    public function fetchEduTaskCounts($userId = NULL, $startTime = NULL, $endTime = NULL)
    {
        if ( !$userId) return 0;

        $where = [
            ['dis.user_id', '=', $userId],
            ['r.is_finish', '=', 1],
            ['r.status', '=', self::STATUS_ON],
            ['item.type', '=', CgmActivityItemModel::TASK_TYPE_EDU],
            ['r.finish_time', '>', 'dis.scan_time']
        ];
        if ($startTime && $endTime) {
            $where[] = ['r.finish_time', '>=', $startTime];
            $where[] = ['r.finish_time', '<=', $endTime];
        }

        return DB::connection('db_conf')
            ->table($this->tabName . ' as r')
            ->join('market_sfe_cgm_activity_item as item', 'r.cgm_item_id', '=', 'item.id')
            ->join('market_sfe_distribution as dis', 'dis.hcp_accountid', '=', 'r.hcp_account_id')
            ->where($where)->count('r.consumer_account_id');
    }

    /**
     * 获取指定销售下 hcp 绑定用户激活设备数
     */
    public function fetchActivateTaskCounts($userId = NULL, $startTime = NULL, $endTime = NULL)
    {
        if ( !$userId) return 0;

        $eduType = CgmActivityItemModel::TASK_TYPE_EDU;
        $where   = " dis.user_id = {$userId} and r.is_finish = 1 and r.finish_time > dis.scan_time
                    and r.status = 1 and item.type <> {$eduType}  ";
        if ($startTime && $endTime) {
            $where .= " and r.finish_time >= '$startTime' and r.finish_time <= '$endTime' ";
        }

        $sql = "select count(DISTINCT r.device_code) as counts, item.type
                    from market_sfe_cgm_activity_records as r
                    inner join market_sfe_cgm_activity_item as item on r.cgm_item_id = item.id
                    inner join market_sfe_distribution as dis on dis.hcp_accountid = r.hcp_account_id
                    where {$where} group by item.type";

        return DB::connection('db_conf')->select($sql);
    }

    public function fetchSum($where = [])
    {
        if ( !$where) return [];

        $where['status'] = self::STATUS_ON;

        return DB::connection($this->conn)->table($this->tabName)
            ->where($where)->sum('credits');
    }

    /**
     * 分页查询
     */
    public function fetchList($docAccountId = NULL, $page = 1, $pageSize = 20, $type = 0)
    {
        if ( !$docAccountId) return [];

        $where = [
            'r.hcp_account_id' => $docAccountId,
            'r.status'         => self::STATUS_ON
        ];
        $order = 'r.finish_time';
        switch ($type) {
            case 1:
                $where['r.is_finish'] = 1;
                break;
            case  2:
                $where['r.is_finish'] = 0;
                $order                = 'r.create_time';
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
            ->orderBy($order, 'desc')
            ->orderBy('r.create_time', 'desc');

        if ($page) $db->forPage($page, $pageSize);

        return $db->get()->toArray();
    }

    //check 任务完成情况
    public function checkTask($consumerAccountId = NULL, $type = 0)
    {
        if ( !$consumerAccountId) return [];

        $where = [
            'r.consumer_account_id' => $consumerAccountId,
            'r.status'              => self::STATUS_ON,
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

    /**
     * 获取指定销售硅基数据列表统计
     */
    public function getCgmDataByUser($userId = 0, $startTime = NULL, $endTime = NULL, $orderType = 0, $orderSort = 0, $page = 1, $pageSize = 10)
    {
        if ( !$userId) return [];

        $eduType = CgmActivityItemModel::TASK_TYPE_EDU;
        $anType  = CgmActivityItemModel::TASK_TYPE_AN;
        $aoType  = CgmActivityItemModel::TASK_TYPE_AO;
        $arType  = CgmActivityItemModel::TASK_TYPE_AR;
        $spage   = ($page - 1) * $pageSize;

        $crWhere   = "";
        $bindWhere = "";
        if ($startTime && $endTime) {
            $crWhere   = " and cr.finish_time >= '{$startTime}' and cr.finish_time <= '{$endTime}' ";
            $bindWhere = " and bind.bind_time >= '{$startTime}' and bind.bind_time <= '{$endTime}' ";
        }

        $sql = "select dis.hcp_accountid hcpAccountId,
                (select count(bind.id) from market_sfe_cgm_consumer_bind bind
                where bind.hcp_account_id = dis.hcp_accountid and bind.bind_time > dis.scan_time {$bindWhere})  bindCount,
                (select count(cr.id) from market_sfe_cgm_activity_records cr
                inner join market_sfe_cgm_activity_item item on item.id = cr.cgm_item_id
                where cr.hcp_account_id = dis.hcp_accountid and cr.status = 1 and cr.is_finish = 1 {$crWhere}
                and item.type = {$eduType})  eduCount,
                (select count(DISTINCT cr.device_code) from market_sfe_cgm_activity_records cr
                inner join market_sfe_cgm_activity_item item on item.id = cr.cgm_item_id
                where cr.hcp_account_id = dis.hcp_accountid and cr.status = 1 and cr.is_finish = 1 {$crWhere}
                and item.type = {$anType})  anCount,
                (select count(DISTINCT cr.device_code) from market_sfe_cgm_activity_records cr
                inner join market_sfe_cgm_activity_item item on item.id = cr.cgm_item_id
                where cr.hcp_account_id = dis.hcp_accountid and cr.status = 1 and cr.is_finish = 1 {$crWhere}
                and item.type = {$aoType})  aoCount,
                (select count(DISTINCT cr.device_code) from market_sfe_cgm_activity_records cr
                inner join market_sfe_cgm_activity_item item on item.id = cr.cgm_item_id
                where cr.hcp_account_id = dis.hcp_accountid and cr.status = 1 and cr.is_finish = 1 {$crWhere}
                and item.type = {$arType})  arCount,
                (select count(DISTINCT cr.device_code) from market_sfe_cgm_activity_records cr
                inner join market_sfe_cgm_activity_item item on item.id = cr.cgm_item_id
                where cr.hcp_account_id = dis.hcp_accountid and cr.status = 1 and cr.is_finish = 1 {$crWhere}
                and item.type in ({$anType},{$aoType},{$arType}))  acCount
                from market_sfe_distribution dis";

        $where = " where dis.user_id = {$userId}  ";

        $orderBy = " order by ";
        switch ($orderType) {
            case 0:                     //招募时间
                $orderBy .= " dis.create_time ";
                break;
            case 1:                     //绑定用户数
                $orderBy .= " bindCount ";
                break;
            case 2:                     //科普完成数
                $orderBy .= " eduCount ";
                break;
            case 3:                     //激活完成数
                $orderBy .= " acCount ";
                break;
        }
        if ($orderSort == 0) $orderBy .= " desc ";

        $sql .= $where . " group by dis.hcp_accountid " . $orderBy . " limit $spage,$pageSize ";

        return DB::connection($this->conn)->select($sql);
    }

    /**
     * 指定团队 hcp 绑定用户激活设备数
     */
    public function activateCountByTeam($teamId = 0, $startTime = NULL, $endTime = NULL, $childIdArr = [])
    {
        if ( !$teamId) return 0;

        $eduType = CgmActivityItemModel::TASK_TYPE_EDU;
        $where   = [
            ['u.team_id', '=', $teamId],
            ['r.is_finish', '=', 1],
            ['r.status', '=', self::STATUS_ON],
            ['item.type', '<>', $eduType]
        ];
        if ($startTime && $endTime) {
            $where[] = ['r.finish_time', '>=', $startTime];
            $where[] = ['r.finish_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tabName . ' as r')
            ->join('market_sfe_cgm_activity_item as item', 'item.id', '=', 'r.cgm_item_id')
            ->join('market_sfe_distribution as dis', 'dis.hcp_accountid', '=', 'r.hcp_account_id')
            ->join('market_sfe_users as u', 'u.id', '=', 'dis.user_id')
            ->where($where)->whereIn('u.id', $childIdArr)->count(DB::raw('DISTINCT(r.device_code)'));
    }

    /**
     * 获取指定团队 pc 行为数据
     */
    public function getPcDataByTeam($teamId = 0, $childIdArr = [], $startTime = NULL, $endTime = NULL, $page = 1, $pageSize = 10)
    {
        if ( !$teamId) return 0;

        $eduType = CgmActivityItemModel::TASK_TYPE_EDU;
        $anType  = CgmActivityItemModel::TASK_TYPE_AN;
        $aoType  = CgmActivityItemModel::TASK_TYPE_AO;
        $arType  = CgmActivityItemModel::TASK_TYPE_AR;
        $spage   = ($page - 1) * $pageSize;

        $scoreWhere = "";
        $hcpWhere   = "";
        $bindWhere  = "";
        $taskWhere  = "";
        if ($startTime && $endTime) {
            $scoreWhere = " and create_time >= '{$startTime}' and create_time <= '{$endTime}' ";
            $hcpWhere   = " and scan_time >= '{$startTime}' and scan_time <= '{$endTime}' ";
            $bindWhere  = " and bind.bind_time >= '{$startTime}' and bind.bind_time <= '{$endTime}' ";
            $taskWhere  = " and r.finish_time >= '{$startTime}' and r.finish_time <= '{$endTime}' ";
        }

        $childIds = "";
        if ($childIdArr) {
            $childIds = implode(',', $childIdArr);
        }

        $sql = "select
                u.id userId, u.account_id hcpAccountId, u.real_name realName, u.mobile,
                u.join_team_time joinTeamTime, u.create_time createTime,
                (select sum(score)  from market_sfe_reports r
                where r.user_id = u.id and r.reward_res = 2 {$scoreWhere} ) totalScore,
                (select count(id) from market_sfe_reports rep
                where rep.user_id = u.id and rep.reward_res = 2 and rep.type = 1 {$scoreWhere} ) orderNum,
                (select count(id) from market_sfe_distribution
                where user_id = u.id {$hcpWhere} ) hcpCount,
                (select count(bind.id)  from market_sfe_cgm_consumer_bind bind
                inner join market_sfe_distribution dis on dis.hcp_accountid = bind.hcp_account_id
                where dis.user_id = u.id and bind.bind_time > dis.scan_time {$bindWhere} ) bindCount,
                (select count(r.id)  from market_sfe_cgm_activity_records r
                inner join market_sfe_cgm_activity_item item on item.id =. r.cgm_item_id
                inner join market_sfe_distribution dis on dis.hcp_accountid = r.hcp_account_id
                where dis.user_id = u.id and item.type = {$eduType} and r.status = 1
                and r.is_finish = 1 {$taskWhere} ) eduCount,
                (select count(DISTINCT r.device_code )  from market_sfe_cgm_activity_records r
                inner join market_sfe_cgm_activity_item item on item.id =. r.cgm_item_id
                inner join market_sfe_distribution dis on dis.hcp_accountid = r.hcp_account_id
                where dis.user_id = u.id and item.type in ($anType,$aoType,$arType)
                and r.is_finish = 1 and r.status = 1 {$taskWhere} ) deviceCount
                from market_sfe_users u where u.team_id = {$teamId}
                and u.id in ({$childIds})
                group by u.id order by u.join_team_time desc ";

        return DB::connection($this->conn)->select($sql);
    }
}
