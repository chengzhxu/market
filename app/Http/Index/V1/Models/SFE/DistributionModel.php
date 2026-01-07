<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DistributionModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 13:39
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\SFE;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DistributionModel extends BaseModel
{
    protected $tableName = 'market_sfe_distribution';
    protected $conn = 'db_conf';

    public function getHcpSales($filter, $fields = ['u.*'], $page = 0, $pageSize = 0)
    {
        $db = DB::connection()
            ->table($this->tableName . ' as com')
            ->join('market_sfe_users as u', 'com.user_id', '=', 'u.id')
            ->join('market_sfe_role as role', 'role.id', '=', 'u.role_id')
            ->where($filter)
            ->select($fields);

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->orderBy('role.role_category')->orderBy('com.last_time')->get()->toArray();
    }


    /**
     * 销售和HCP绑定关系列表
     * @param array $where
     * @param int $page
     * @param int $pageSize
     *
     * @return array
     */
    public function getDistributionList($where = [], $page = 1, $pageSize = 10)
    {
        $fields = [
            'com.id', 'com.hcp_accountid as hcpAccountId', 'com.is_effective as isEffective',
            'com.last_time as lastTime', 'u.id as userId', 'u.account_id as accountId',
            'u.mobile', 'u.real_name as realName', 'u.title', 'u.head_img as headImg'
        ];

        $db = DB::connection()
            ->table($this->tableName . ' as com')
            ->join('market_sfe_users as u', 'com.user_id', '=', 'u.id');

        if ($where) $db->where($where);

        $counts = $db->count();

        $list = $db->orderBy('id', 'desc')
            ->forPage($page, $pageSize)
            ->get($fields)->toArray();

        return [$list, $counts];
    }


    /**
     * 获取指定数据
     * @param array $where
     *
     * @return array
     */
    public function fetchRow($where = [], $fields = ['*'])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->first($fields) ?? [];
    }

    /**
     * 获取数据
     * @param array $where
     * @param string[] $fields
     *
     * @return array
     */
    public function fetchRows($where = [], $fields = ['*'])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->get($fields);
    }

    /**
     * HCP 和销售人员关系
     */
    public function fetchUserRow($where = [])
    {
        $db = DB::connection()
            ->table($this->tableName . ' as d')
            ->join('market_sfe_users as u', 'd.user_id', '=', 'u.id');

        if ($where) $db->where($where);

        return $db->first() ?? [];
    }

    /**
     * 创建关系
     * @param array $data
     *
     * @return int
     */
    public function saveDistribution($data = [])
    {
        if ( !$data) return FALSE;

        return $this->addDataGetId($data, $this->tableName, $this->conn);
    }

    /**
     * 更新
     * @param array $set
     * @param array $where
     *
     * @return int
     */
    public function updateDistribution($set = [], $where = [])
    {
        if ( !$set || !$where) return FALSE;

        $set['update_time'] = date('Y-m-d H:i:s');

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->update($set);
    }

    /**
     * 移除绑定关系
     * @param array $where
     *
     * @return bool
     */
    public function delDistribution($where = [])
    {
        if ( !$where) return TRUE;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->delete();
    }


    /**
     * 获取销售的 HCP
     * @param array $where
     * @param int $page
     * @param int $pageSize
     * @param string $orderCol
     * @param string $direction
     *
     * @return array
     */
    public function getHcpList($where = [], $page = 1, $pageSize = 10, $orderCol = 'desc', $direction = 'update_time')
    {
        $fields = [
            'hcp_accountid as hcpAccountId', 'is_effective as isEffective',
            'last_time as lastTime', 'scan_time as scanTime'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) {
            $db->where($where);
        }

        $counts = $db->count();
        $list   = $db->orderBy($orderCol, $direction)
            ->forPage($page, $pageSize)
            ->get($fields);

        return [$list, $counts];
    }


    /**
     * 获取销售绑定的 HCP 数量
     * @param array $where
     *
     * @return int
     */
    public function getHcpCounts($where = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->count();
    }

    /**
     * 获取团队绑定的 HCP 数量
     * @param array $where
     *
     * @return int
     */
    public function getTeamHcpCounts($teamId = 0, $startTime = NULL, $endTime = NULL, $childIdArr = [])
    {
        if ( !$teamId) return 0;

        $where = [['u.team_id', '=', $teamId]];
        if ($startTime && $endTime) {
            $where[] = ['d.scan_time', '>=', $startTime];
            $where[] = ['d.scan_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tableName . ' as d')
            ->join('market_sfe_users as u', 'u.id', '=', 'd.user_id')
            ->where($where)->whereIn('u.id', $childIdArr)->count('d.id');
    }


    /**
     * 获取销售绑定的 HCP AccountId
     * @param int $userAccountId
     *
     * @return int
     */
    public function getHcpAccountId($userAccountId = 0, $startTime = NULL, $endTime = NULL)
    {
        if ( !$userAccountId) return [];

        $where = [['user_accountid', '=', $userAccountId]];
        if ($startTime && $endTime) {
            $where[] = ['scan_time', '>=', $startTime];
            $where[] = ['scan_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->get(['hcp_accountid as hcpAccountid']);
    }

    public function getDisList($filter = [], $fields = [], $page = 1, $pageSize = 10, $isCount = TRUE)
    {
        if (empty($fields)) {
            $fields = [
                'log.scan_time as scanTime', 'log.last_time as lastTime', 'log.hcp_accountid as hcpAccountId',
                'log.remark', 'u.mobile', 'log.id', 'log.user_id as userId', 'u.real_name as realName', 'r.id as roleId',
                'log.is_effective as isEffective', 'hcp.real_name as hcpName', 'r.title as roleName',
                'hcp.mobile as hcpMobile'
            ];
        }

        $db = DB::connection()
            ->table($this->tableName, 'log')
            ->leftJoin('market_sfe_users as u', 'u.id', '=', 'log.user_id')
            ->leftJoin('market_sfe_role as r', 'u.role_id', '=', 'r.id')
            ->leftJoin('market_sfe_users as hcp', function ($join) {
                $join->on('hcp.account_id', '=', 'log.hcp_accountid')
                    ->where('hcp.role_id', '=', 1);
            })
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        $list = $db->orderBy('log.scan_time', 'desc')
            ->get($fields)->toArray();

        return [$list, $count];
    }


    public function getDisItem($filter = [], $fields = ['d.user_id', 'd.user_accountid'])
    {
        $db = DB::connection()
            ->table($this->tableName . ' as d')
            ->leftJoin('market_sfe_users as u', 'd.user_id', '=', 'u.id')
            ->leftJoin('market_sfe_role as r', 'r.id', '=', 'u.role_id')
            ->where($filter);

        return $db->first($fields);
    }
}

