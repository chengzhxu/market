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

class DistributionRecruitModel extends BaseModel
{
    protected $tableName = 'market_sfe_distribution_recruit';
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
    public function fetchRow($where = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->first() ?? [];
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
     * 获取销售的 HCP
     * @param array $where
     * @param int $userId
     * @param int $page
     * @param int $pageSize
     * @param string $orderCol
     * @param string $direction
     *
     * @return array
     */
    public function getHcpList($where = [], $userId, $page = 1, $pageSize = 10, $orderCol = 'update_time', $direction = 'desc')
    {
        $fields = [
            'r.hcp_accountid as hcpAccountId', 'd.is_effective as isEffective',
            'd.last_time as lastTime', 'd.scan_time as scanTime'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as r')
            ->leftJoin('market_sfe_distribution as d', function ($join) use ($userId) {
                $join->on('r.hcp_accountid', '=', 'd.hcp_accountid')
                    ->where('d.user_id', '=', $userId);
            });

        if ($where) {
            $db->where($where);
        }

        $counts = $db->count();
        $list   = $db->orderBy($orderCol, $direction)
            ->forPage($page, $pageSize)
            ->get($fields);

        return [$list, $counts];
    }


    public function recruitLog($filter = [], $fields = [], $page = 1, $pageSize = 10, $isCount = TRUE)
    {
        if (empty($fields)) {
            $fields = [
                'log.user_accountid as accountId', 'log.hcp_accountid as hcpAccountId', 'u.mobile', 'log.id',
                'log.remark', 'log.user_id as userId', 'u.real_name as realName', 'log.create_time as createTime',
                'hcp.real_name as hcpName', 'hcp.mobile as hcpMobile', 'r.title as roleName', 'r.id as roleId'
            ];
        }

        $db = DB::connection()
            ->table($this->tableName, 'log')
            ->join('market_sfe_users as u', 'u.id', '=', 'log.user_id')
            ->join('market_sfe_role as r', 'u.role_id', '=', 'r.id')
            ->leftJoin('market_sfe_users as hcp', 'hcp.account_id', '=', 'log.hcp_accountid')
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        $list = $db->orderBy('log.id', 'desc')->get($fields)->toArray();

        return [$list, $count];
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
        if($startTime && $endTime) {
            $where[] = ['create_time', '>=', $startTime];
            $where[] = ['create_time', '<=', $endTime];
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->get(['hcp_accountid']);
    }
}
