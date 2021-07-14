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

        return $db->get()->toArray();
    }
}