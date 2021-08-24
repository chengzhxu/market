<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  UsersModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 13:12
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\SFE;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class TeamModel extends BaseModel
{
    protected $tableName = 'market_sfe_teams';
    protected $conn = 'db_conf';


    /**
     * 获取团队列表
     * @param array $where
     * @param int $page
     * @param int $pageSize
     *
     * @return array
     */
    public function getTeamList($where = [], $page, $pageSize)
    {
        $fields = [
            't.id', 't.manager_id as managerId', 't.team_name as teamName', 't.description', 't.announcement',
            'u.real_name as managerName', 'r.title as roleName', 't.team_altitude as teamAltitude'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as t')
            ->leftJoin('market_sfe_users as u', 't.manager_id', '=', 'u.id')
            ->leftJoin('market_sfe_role as r', 'u.role_id', '=', 'r.id');

        if ($where) {
            $db->where($where);
        }

        $counts = $db->count();

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }
        $list = $db->orderBy('t.id', 'DESC')->get($fields)->toArray();

        return [$list, $counts];
    }


    /**
     * 新增团队
     * @param array $data
     *
     * @return int
     */
    public function addTeam($data = [])
    {
        if ( !$data) {
            return FALSE;
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->insertGetId($data);
    }


    /**
     * 更新团队信息
     * @param array $set
     * @param array $where
     *
     * @return int
     */
    public function updateTeam($set = [], $where = [])
    {
        if ( !$set || !$where) {
            return FALSE;
        }
        $set['update_time'] = date('Y-m-d H:i:s');

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->update($set);
    }


    /**
     * 获取指定团队信息
     * @param int $teamId
     *
     * @return array
     */
    public function findTeamById($teamId = 0)
    {
        if ( !$teamId) {
            return [];
        }

        return DB::connection($this->conn)
                ->table($this->tableName)
                ->where('id', $teamId)
                ->first() ?? [];
    }

    /**
     * 根据用户获取团队信息
     * @param int $teamId
     *
     * @return array
     */
    public function getTeamInfo($teamId = 0)
    {
        if ( !$teamId) {
            return [];
        }

        $fields = [
            't.id', 't.team_name as teamName', 't.manager_id as managerId', 't.description', 't.announcement',
            'u.real_name as managerName', 'u.mobile as managerMobile', 'set.id as teamRewardId',
            't.team_altitude as teamAltitude', 'set.reward_setting as rewardSetting', 'set.reward_type as rewardType'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as t')
            ->leftJoin('market_sfe_users as u', 'u.id', '=', 't.manager_id')
            ->leftJoin('market_sfe_team_setting as set', 'set.team_id', '=', 't.id')
            ->where('t.id', '=', $teamId);

        return $db->get($fields)->first() ?? [];
    }


    /**
     * 获取指定团队信息
     * @param array $where
     *
     * @return array
     */
    public function fetchRow($where = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) {
            $db->where($where);
        }

        return $db->first() ?? [];
    }


    /**
     * 获取团队信息
     * @param array $where
     * @param string[] $fields
     *
     * @return array
     */
    public function fetchRows($where = [], $fields = ['*'])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) {
            $db->where($where);
        }

        return $db->get($fields);
    }

}
