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

class UsersModel extends BaseModel
{
    protected $tableName = 'market_sfe_users';
    protected $conn = 'db_conf';

    /**
     * 获取指定用户信息
     * @param array $filter
     *
     * @return array
     */
    public function findUser($filter = [], $fields = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as user')
            ->leftJoin('market_sfe_role as role', 'user.role_id', '=', 'role.id')
            ->leftJoin('market_sfe_teams as team', 'user.team_id', '=', 'team.id')
            ->leftJoin($this->tableName . ' as m', 'user.parent_id', '=', 'm.id')
            ->where($filter);

        if ( !$fields) {
            $fields = [
                'user.id', 'user.account_id as accountId', 'user.mobile', 'user.real_name as realName', 'user.title',
                'user.permissions_level as permissionsLevel', 'user.recruit_code as recruitCode',
                'user.head_img as headImg', 'user.role_id as roleId', 'user.is_enable as isEnable',
                'user.is_show_reward as isShowReward', 'user.join_team_time as joinTeamTime',
                'user.qrcode_url as qrcodeUrl', 'user.team_id as teamId', 'user.introducer_id as introducerId',
                'user.parent_id as parentId', 'role.title as roleName', 'role.hcp_effect_days as hcpEffectDays',
                'role.role_jifen_code as roleJifenCode', 'team.team_name as teamName', 'm.real_name as parentRealName',
                'm.mobile as parentMobile', 'role.role_jifen_key as roleJifenKey', 'role.jifen_effect_days as jifenEffectDays'
            ];
        }

        return $db->get($fields)->first() ?? [];
    }

    /**
     * 获取指定用户信息
     * @param array $filter
     *
     * @return array
     */
    public function findUserRole($userId = 0, $fields = ['user.*'])
    {
        if ( !$userId) return [];

        $where = ['user.id' => $userId];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as user')
            ->leftJoin('market_sfe_role as role', 'user.role_id', '=', 'role.id')
            ->where($where);

        return $db->get($fields)->first() ?? [];
    }

    public function findUserRoleByAccountId($userAccountId = 0, $fields = ['user.*'])
    {
        if ( !$userAccountId) return [];

        $where = ['user.account_id' => $userAccountId];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as user')
            ->leftJoin('market_sfe_role as role', 'user.role_id', '=', 'role.id')
            ->where($where);

        return $db->get($fields)->first() ?? [];
    }


    /**
     * 获取用户列表
     * @param array $where
     * @param int $page
     * @param int $pageSize
     *
     * @return array
     */
    public function getUsersList($where = [], $page = 1, $pageSize = 10)
    {
        $fields = [
            'u.id', 'u.account_id as accountId', 'u.mobile', 'u.real_name as realName', 'u.title',
            'u.permissions_level as permissionsLevel', 'u.recruit_code as recruitCode', 'u.head_img as headImg',
            'u.role_id as roleId', 'u.is_enable as isEnable', 'u.is_show_reward as isShowReward',
            'u.join_team_time as joinTeamTime', 'u.qrcode_url as qrcodeUrl', 'u.team_id as teamId',
            'u.introducer_id as introducerId', 'u.create_time as createTime', 'iu.account_id as introducerAccountId',
            'iu.real_name as introducerRealName', 'r.title as roleTitle', 't.team_name as teamName'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as u')
            ->leftJoin('market_sfe_role as r', 'u.role_id', 'r.id')
            ->leftJoin('market_sfe_teams as t', 'u.team_id', 't.id')
            ->leftJoin($this->tableName . ' as iu', 'iu.id', 'u.introducer_id');

        if ($where) $db->where($where);

        $counts = $db->count();

        $list = $db->orderBy('id', 'desc')
            ->forPage($page, $pageSize)
            ->get($fields)->toArray();

        return [$list, $counts];
    }

    public function getUserCounts($where = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->count();
    }


    /**
     * 新增用户信息
     * @param array $data
     *
     * @return int
     */
    public function addUser($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->insertGetId($data);
    }


    /**
     * 更新用户信息
     * @param array $set
     * @param array $where
     *
     * @return int
     */
    public function updateUser($set = [], $where = [])
    {
        if ( !$set || !$where) return FALSE;

        $set['update_time'] = date('Y-m-d H:i:s');

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->update($set);
    }

    /**
     * 获取指定用户
     * @param int $userId
     *
     * @return array
     */
    public function findUserById($userId = 0)
    {
        if ( !$userId) return [];

        return DB::connection($this->conn)
                ->table($this->tableName)
                ->where('id', '=', $userId)
                ->first() ?? [];
    }


    /**
     * 获取用户数据
     * @param array $where
     * @param string[] $fields
     * @param int $size
     *
     * @return array
     */
    public function fetchRows($where = [], $fields = ['*'], $size = 0)
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        if ($size) $db->limit($size);

        return $db->orderBy('id', 'desc')->get($fields);
    }


    /**
     * 获取指定数据
     * @param array $where
     * @param array $fields
     * @return array
     */
    public function fetchRow($where = [], $fields = ['*'])
    {
        return $this->first($where, $fields, $this->tableName, $this->conn) ?? [];
    }


    /**
     * 获取团队层级数量
     * @param int $teamId
     *
     * @return int
     */
    public function getTeamAltitudeNum($teamId = 0)
    {
        if ( !$teamId) return 0;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where('team_id', '=', $teamId)
            ->count(DB::raw('DISTINCT(parent_id)'));
    }

    /**
     * 查找企业微信用户信息
     * @param $filter
     * @param $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getUserQyWechatInfo($filter, $fields = ['qy.*'])
    {
        return DB::connection($this->conn)
            ->table($this->tableName, 'u')
            ->join('market_qywecaht_users as qy', 'u.mobile', '=', 'qy.mobile')
            ->where($filter)
            ->first($fields);
    }


    public function getUserByTeam($teamId = 0, $fields = ['u.*'])
    {
        if ( !$teamId) return [];

        $where = ['u.team_id' => $teamId];

        return DB::connection($this->conn)
            ->table($this->tableName . ' as u')
            ->leftJoin('market_sfe_role as r', 'u.role_id', '=', 'r.id')
            ->where($where)->get($fields)->toArray();
    }
}
