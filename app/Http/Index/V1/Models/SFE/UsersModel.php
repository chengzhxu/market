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

    public function findUser($filter = [], $fields = ['user.*', 'role.title as role'])
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName . ' as user')
            ->join('market_sfe_role as role', 'user.role_id', '=', 'role.id')
            ->where($filter);

        return $db->get($fields)->first();
    }


}