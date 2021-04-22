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

    public function getAdventrueLog($filter = [], $fields = ['*'], $page = 0, $pageSize = 0, $isCount = TRUE)
    {
        $db = DB::connection('db_conf')
            ->table($this->logTableName . ' as log')
            ->leftJoin($this->goodsTableName . ' as goods', 'log.goods_id', '=', 'goods.id')
            ->leftJoin($this->storeTableName . ' as store', 'store.id', '=', 'goods.store_goods_id')
            ->join($this->tableName . ' as adventure', 'adventure.id', '=', 'log.adventure_id')
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return [
            'count' => $count,
            'data'  => $db->orderBy('log.id', 'desc')->get($fields)->toArray()
        ];
    }


    public function adventrueLogCount($where = [], $columns = '*', $table = '', $databaseWrite = '')
    {
        return $this->DBConn($databaseWrite)
            ->table($this->logTableName . ' as log')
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

            $updateAdventure = "UPDATE {$this->tableName} SET initial_participate_num = initial_participate_num + 1";
            $updateAdventure .= " WHERE id = {$params['adventure_id']}";

            $updateAdventureRes = $db->update($updateAdventure);

            if ($logRes && $updateGoodsRes && $updateAdventureRes) {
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


    public function insertDiyData($data, $tableName = 'market_adventrue_log')
    {
        return DB::connection('db_conf')->table($tableName)->insertGetId($data);
    }

    public function increment($column, $filter = [], $amount = 1, $tableName = 'market_adventures')
    {
        return DB::connection('db_conf')->table($tableName)->where($filter)->increment($column, $amount);
    }

    /**
     * 获取参与用户
     * @param $filter
     * @return array
     */
    public function getRowIds($filter, $tableName = 'market_adventrue_log')
    {
        return DB::connection('db_conf')
            ->table($tableName)
            ->where($filter)
            ->pluck('id')
            ->toArray();
    }

    /**
     * 获取详情
     * @param $filter
     * @param string $tableName
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getItem($filter, $tableName = 'market_adventrue_log', $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($tableName)
            ->where($filter)
            ->select($fields)
            ->first();
    }

    public function saveData($filter, $data, $tableName = 'market_adventrue_log')
    {
        return DB::connection('db_conf')
            ->table($tableName)
            ->where($filter)
            ->update($data);
    }

    public function saveWinningStatus($logId, $data)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();
            $logRes = $db->table($this->logTableName)->where(['id' => $logId])->update($data);

            $updateGoods = "UPDATE {$this->goodsTableName} SET lucky_num = lucky_num - 1";
            $updateGoods .= " WHERE id = {$data['goods_id']}";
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

    public function searchMyadventureLog($filter, $fields = ['*'], $page = 0, $pageSize = 0)
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName . ' as adventure')
            ->join($this->logTableName . ' as log', 'adventure.id', '=', 'log.adventure_id')
            ->where($filter);
        $db->groupBy('adventure.id');

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->orderBy('adventure.id', 'desc')->get($fields)->toArray();

    }

    public function attendLogs($fields, $filter, $whereIn = [], $page = 0, $pageSize = 0)
    {
        $db = DB::connection('db_conf')
            ->table($this->logTableName . ' as log')
            ->leftJoin($this->goodsTableName . ' as goods', 'log.goods_id', '=', 'goods.id')
            ->leftJoin($this->storeTableName . ' as store', 'store.id', '=', 'goods.store_goods_id')
            ->join($this->tableName . ' as adventure', 'adventure.id', '=', 'log.adventure_id')
            ->where($filter);

        if ( !empty($whereIn)) {
            $db->whereIn($whereIn[0], $whereIn[1]);
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->orderBy('log.id', 'desc')->get($fields)->toArray();
    }

    public function attendLogItem($fields, $filter, $whereIn = [])
    {
        $db = DB::connection('db_conf')
            ->table($this->logTableName . ' as log')
            ->leftJoin($this->goodsTableName . ' as goods', 'log.goods_id', '=', 'goods.id')
            ->leftJoin($this->storeTableName . ' as store', 'store.id', '=', 'goods.store_goods_id')
            ->join($this->tableName . ' as adventure', 'adventure.id', '=', 'log.adventure_id')
            ->where($filter);

        if ( !empty($whereIn)) {
            $db->whereIn($whereIn[0], $whereIn[1]);
        }

        return $db->get($fields)->first();
    }
    /**
     * 获取用户相关的大牌活动记录
     */
    public function dapaiAdventures($accountId)
    {
        $date = date("Y-m-d H:i:s");

        $sql = "SELECT a.id,a.title,a.pic_url,a.end_time,b.id as logId,a.start_time FROM market.market_adventures a LEFT JOIN market.market_adventrue_log b ON a.id = b.adventure_id AND b.account_id = {$accountId} WHERE a.type = 4  AND a.run_lottery = 1 
  AND a.start_time < '" . "{$date}" . "' GROUP BY a.id ORDER BY a.id DESC ";

        return DB::connection('db_conf')->select($sql);
    }

    /**
     * 获取最新活动记录
     * @param $accountId
     * @return mixed
     */
    public function userlastAdventures($accountId)
    {
        $date = date("Y-m-d H:i:s");
        
        $sql = "SELECT a.id as adventureId,a.title,a.pic_url,a.end_time,b.id as logId FROM market.market_adventures a LEFT JOIN market.market_adventrue_log b ON a.id = b.adventure_id AND b.account_id = {$accountId} WHERE a.type = 4  AND a.run_lottery = 1
  AND a.start_time < '" . "{$date}" . "' GROUP BY a.id ORDER BY a.id DESC LIMIT 1";

        return DB::connection('db_conf')->selectOne($sql);
    }

    /**
     * 上一期开奖数据
     * @return mixed
     */
    public function getpenultAdventures($type = 4)
    {
        $sql = "SELECT a.id as adventureId,b.special_no FROM market.market_adventures a LEFT JOIN market.market_adventrue_log b ON a.id = b.adventure_id AND b.is_lucky = 1 WHERE a.type = {$type} AND a.run_lottery = 3 AND b.special_no <> '' ORDER BY a.id DESC, b.id DESC LIMIT 1";

        return DB::connection('db_conf')->selectOne($sql);
    }

    /**
     * 获取去除的参与记录
     * @param array $filter
     * @param array $fields
     * @param int $page
     * @param int $pageSize
     * @param bool $isCount
     * @return array
     */
    public function getBarrage($filter = [], $fields = ['*'], $page = 0, $pageSize = 0, $isCount = TRUE)
    {
        $db = DB::connection('db_conf')
            ->table($this->logTableName . ' as log')
            ->leftJoin($this->goodsTableName . ' as goods', 'log.goods_id', '=', 'goods.id')
            ->leftJoin($this->storeTableName . ' as store', 'store.id', '=', 'goods.store_goods_id')
            ->join($this->tableName . ' as adventure', 'adventure.id', '=', 'log.adventure_id')
            ->where($filter);

        $db->groupBy('log.account_id');

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return [
            'count' => $count,
            'data'  => $db->orderBy('log.id', 'desc')->get($fields)->toArray()
        ];
    }
}
