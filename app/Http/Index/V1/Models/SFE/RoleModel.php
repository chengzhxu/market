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

class RoleModel extends BaseModel
{
    protected $tableName = 'market_sfe_role';
    protected $conn = 'db_conf';


    /**
     * 获取角色列表
     * @param array $where
     * @param string[] $fields
     *
     * @return array
     */
    public function getRoleList($where = [], $fields = ['*'])
    {
        $db = DB::connection($this->conn)->table($this->tableName);

        if ($where) {
            $db->where($where);
        }

        return $db->get($fields)->toArray();
    }


    /**
     * 新增角色
     * @param array $data
     *
     * @return int
     */
    public function addRole($data = [])
    {
        if ( !$data) {
            return FALSE;
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->insert($data);
    }


    /**
     * 更新角色信息
     * @param array $set
     * @param array $where
     *
     * @return int
     */
    public function updateRole($set = [], $where = [])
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
     * 获取指定角色
     * @param int $roleId
     *
     * @return array
     */
    public function findRoleById($roleId = 0)
    {
        if ( !$roleId) {
            return [];
        }

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where('id', $roleId)
            ->first();
    }
}
