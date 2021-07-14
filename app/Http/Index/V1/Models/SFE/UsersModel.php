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
     * @param string[] $fields
     *
     * @return array
     */
    public function findUser($filter = [], $fields = ['user.*', 'role.title as roleName'])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as user')
            ->join('market_sfe_role as role', 'user.role_id', '=', 'role.id')
            ->where($filter);

        return $db->get($fields)->first();
    }


    /**
     * 获取用户列表
     * @param array $where
     *
     * @return array
     */
    public function getUsersList($where = [])
    {
        $fields = ['u.id', 'u.account_id as accountId', 'u.mobile', 'u.real_name as realName',
            'u.head_img as headImg', 'u.role_id as roleId', 'u.is_lock as isLock', 'u.is_show_reward as isShowReward',
            'u.qrcode_url as qrcodeUrl', 'u.team_id as teamId', 'u.introducer_id as introducerId', 'r.title as roleTitle', 't.team_name as teamName'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as u')
            ->leftJoin('market_sfe_role as r', 'u.role_id', 'r.id')
            ->leftJoin('market_sfe_teams as t', 'u.team_id', 't.id');

        if ($where) {
            $db->where($where);
        }

        return $db->get($fields)->toArray();
    }


    /**
     * 新增用户信息
     * @param array $data
     *
     * @return int
     */
    public function addUser($data = [])
    {
        if ( !$data) {
            return FALSE;
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->insert($data);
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
     * 获取指定用户
     * @param int $userId
     *
     * @return array
     */
    public function findUserById($userId = 0)
    {
        if ( !$userId) {
            return [];
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where(['id', '=', $userId])
            ->first();
    }
}