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
use phpDocumentor\Reflection\Types\False_;

class RoleCategoryCreditsModel extends BaseModel
{
    protected $tableName = 'market_sfe_rolecategory_credites';
    protected $conn = 'db_conf';


    /**
     * 新增记录
     * @param array $data
     *
     * @return int
     */
    public function addRoleCategoryCredits($data = [])
    {
        if ( !$data) return FALSE;

        return $this->addData($data, $this->tableName, $this->conn);
    }


    /**
     * 删除指定商品的配置信息
     * @param array $where
     *
     * @return int
     */
    public function delRoleCategoryCredits($where = [])
    {
        if ( !$where) return FALSE;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->delete();
    }

    /**
     * 获取指定商品的配置信息
     * @param null $itemId
     *
     * @return array
     */
    public function getRoleCategoryCreditsByItem($itemId = NULL)
    {
        if ( !$itemId) return [];

        $db = DB::connection($this->conn)->table($this->tableName);

        if (is_array($itemId)) {
            $db->whereIn('item_id', $itemId);
        } else {
            $db->where('item_id', '=', $itemId);
        }

        $fields = ['item_id as itemId', 'role_category as roleCategory', 'score', 'percent'];

        return $db->get($fields);
    }
}
