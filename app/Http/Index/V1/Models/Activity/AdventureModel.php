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
use Illuminate\Support\Facades\Log;

class AdventureModel extends BaseModel
{
    protected $tableName = 'market_adventures';
    protected $logTableName = 'market_adventrue_log';
    protected $goodsTableName = 'market_adventure_goods';
    protected $couponTableName = 'market_adventure_coupon';
    protected $storeTableName = 'market_adventure_store';

    public function getAdventrueLog($filter = [], $fields = ['*'], $page = 0, $pageSize = 0)
    {
        $db = DB::connection('db_conf')
            ->table($this->logTableName.' as log')
            ->join($this->goodsTableName.' as goods','log.goods_id','=','goods.id')
            ->join($this->storeTableName.' as store','store.id','=','goods.store_goods_id')
            ->join($this->tableName.' as adventure','adventure.id','=','log.adventure_id')
            ->where($filter)
            ->select($fields)
            ->orderBy('log.id', 'desc');

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->get()->toArray();
    }


    public function adventrueLogCount($where = [], $columns = '*', $table = '', $databaseWrite = '')
    {
        return $this->DBConn($databaseWrite)
            ->table($this->logTableName.' as log')
            ->where($where)
            ->count($columns);
    }

    public function addPlayingLog($params)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();
            $logRes = $db->table($this->logTableName)->insert($params);

            $updateGoods = "UPDATE {$this->goodsTableName} SET lucky_num = lucky_num - 1";
            $updateGoods .= " WHERE id = {$params['goods_id']}";
            $updateGoods .= " AND lucky_num > 0 LIMIT 1";

            $updateGoodsRes = $db->update($updateGoods);

            if ($logRes && $updateGoodsRes) {
                $db->commit();

                return TRUE;
            } else {
                $db->rollback();

                return FALSE;
            }

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            $db->rollBack();

            return FALSE;
        }

    }


    public function addCouponConversionLog($params, $couponItem)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();
            $logRes = $db->table($this->logTableName)->insert($params);

            $updateGoods    = "UPDATE {$this->goodsTableName} SET lucky_num = lucky_num - 1";
            $updateGoods    .= " WHERE id = {$params['goods_id']}";
            $updateGoods    .= " AND lucky_num > 0 LIMIT 1";
            $updateGoodsRes = $db->update($updateGoods);

            $updateCoupon    = "UPDATE {$this->couponTableName} SET status = 0";
            $updateCoupon    .= " WHERE id = {$couponItem->id}";
            $updateCouponRes = $db->update($updateCoupon);

            if ($logRes && $updateGoodsRes && $updateCouponRes) {
                $db->commit();

                return TRUE;
            } else {
                $db->rollback();

                return FALSE;
            }

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            $db->rollBack();

            return FALSE;
        }

    }
}