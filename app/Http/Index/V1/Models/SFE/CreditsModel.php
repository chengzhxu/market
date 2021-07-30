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

class CreditsModel extends BaseModel
{
    protected $tableName = 'market_sfe_credits';
    protected $conn = 'db_conf';


    /**
     * 获取商品佣金积分配置
     * @param null $itemId
     *
     * @return array
     */
    public function getCreditsByItem($itemId = NULL, $fields = [])
    {
        if ( !$itemId) return [];

        if (empty($fields)) {
            $fields = [
                'c.item_id as itemId', 'c.role_id as roleId', 'c.type', 'c.title',
                'c.thumb_img as thumbImg', 'c.detail_url as detailUrl', 'c.score', 'c.percent',
                'r.title as roleTitle', 'r.role_category as roleCategory'
            ];
        }

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as c')
            ->leftJoin('market_sfe_role as r', 'c.role_id', 'r.id');

        if (is_array($itemId)) {
            $db->whereIn('c.item_id', $itemId);
        } else {
            $db->where('c.item_id', '=', $itemId);
        }

        return $db->get($fields)->toArray();
    }


    /**
     * 获取佣金配置列表
     * @param array $where
     * @param int $page
     * @param int $pageSize
     *
     * @return array
     */
    public function getCreditsItemList($where = [], $page = 1, $pageSize = 10)
    {
        $fields = ['c.item_id as itemId'];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as c')
            ->join('market_sfe_role as r', 'c.role_id', 'r.id');

        if ($where) $db->where($where);

        $counts = $db->count(DB::raw('DISTINCT(item_id)'));
        $list   = $db->orderBy('c.id', 'desc')
            ->groupBy('c.item_id')
            ->forPage($page, $pageSize)
            ->get($fields)->toArray();

        return [$list, $counts];
    }


    /**
     * 获取佣金配置数量
     * @param array $where
     *
     * @return int
     */
    public function getCreditsCounts($where = [])
    {
        $db = DB::connection($this->conn)
            ->table($this->tableName);

        if ($where) $db->where($where);

        return $db->count(DB::raw('DISTINCT(item_id)'));
    }


    /**
     * 新增商品佣金积分配置
     * @param array $data
     *
     * @return int
     */
    public function addCredits($data = [])
    {
        if ( !$data) return FALSE;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->insert($data);
    }


    /**
     * 删除商品佣金积分配置
     * @param array $where
     *
     * @return int
     */
    public function delCredit($where = [])
    {
        if ( !$where) return FALSE;

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->delete();
    }

    public function getCreditsItem($filter, $tableName = 'market_sfe_rolecategory_credites', $fields = ['*'])
    {
        return DB::connection('db_conf')
                ->table($tableName)
                ->where($filter)
                ->select($fields)
                ->first() ?? [];
    }
}
