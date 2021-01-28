<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 20:33
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class AdventureGoodsModel extends BaseModel
{
    protected $tableName = 'market_adventure_goods';

    public function getAdventureGoods($filter = [], $fields = '', $page = 0, $pageSize = 0,$sort = [])
    {
        if ( !$fields) {
            $fields = ['goods.*', 'store.title', 'store.type'];
        }

        $db = DB::connection('db_conf')
            ->table($this->tableName . ' as goods')
            ->join('market_adventure_store as store', 'goods.store_goods_id', '=', 'store.id')
            ->where($filter)
            ->select($fields);

        if ( !empty($sort)) {
            $db->orderBy($sort[0], $sort[1]);
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->get()->toArray();
    }


    public function getAdventureGoodsItem($filter = [], $fields = '')
    {
        if ( !$fields) {
            $fields = ['goods.*', 'store.title', 'store.type','store.source_id','store.source_num','store.id as store_id'];
        }

        $item = DB::connection('db_conf')
            ->table($this->tableName . ' as goods')
            ->join('market_adventure_store as store', 'goods.store_goods_id', '=', 'store.id')
            ->where($filter)
            ->first($fields);

        return $item;
    }

    /**
     * 获取商品列表
     * @param array $filter
     * @param string $fields
     * @param int $page
     * @param int $pageSize
     * @param bool $count
     * @return array|int
     */
    public function getAdventureGoodsList($filter = [], $fields = '', $page = 0, $pageSize = 0, $count = false)
    {
        if (!$fields) {
            $fields = ['goods.*', 'store.title', 'store.type', 'adventure.title as adventureTitle', 'store.pic_url', 'adventure.type as adventureType'];
        }

        if ($count) {
            return DB::connection('db_conf')
                ->table($this->tableName . ' as goods')
                ->join('market_adventure_store as store', 'goods.store_goods_id', '=', 'store.id')
                ->join('market_adventures as adventure', 'goods.adventure_id', '=', 'adventure.id')
                ->where($filter)
                ->count();
        }

        $db = DB::connection('db_conf')
            ->table($this->tableName . ' as goods')
            ->join('market_adventure_store as store', 'goods.store_goods_id', '=', 'store.id')
            ->join('market_adventures as adventure', 'goods.adventure_id', '=', 'adventure.id')
            ->where($filter)
            ->select($fields)
            ->orderBy('goods.sort', 'desc')
            ->orderBy('goods.id', 'desc');

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->get()->toArray();
    }

    public function count($filter = [], $columns = '*', $table = '', $databaseWrite = '')
    {
        return DB::connection('db_conf')
            ->table($this->tableName . ' as goods')
            ->join('market_adventure_store as store', 'goods.store_goods_id', '=', 'store.id')
            ->where($filter)
            ->count();
    }
}