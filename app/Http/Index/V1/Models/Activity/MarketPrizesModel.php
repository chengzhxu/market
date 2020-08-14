<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:10
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\DB;

class MarketPrizesModel extends BaseModel
{
    protected $tableName = 'market_prizes';

    const STATUS_NORMAL = 1;
    const PRIZE_MIN_NUM = 5; // 设置奖品库最小库存

    /**
     * 奖品池减少操作
     * @param $where
     * @param $field
     * @param int $value
     * @return int
     */
    public function increment($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->tableName)
            ->where($where)
            ->increment($field, $value);
    }

    /**
     * 奖品池增加操作
     * @param $where
     * @param $field
     * @param int $value
     * @return int
     */
    public function decrement($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->tableName)
            ->where($where)
            ->decrement($field, $value);
    }

    /**
     * 库存变更
     * @param $id
     * @param $num
     * @param $recordData
     * @param int $type
     * @return array
     * @throws \Exception
     */
    public function inventoryChange($id, $num, $recordData, $type = 1)
    {
        if (!is_numeric($num) || $num <= 0) {
            return ToolsUtil::result(400, '库存数量非法');
        }
        if (!$recordData) {
            return ToolsUtil::result(400, '出入库记录不能为空');
        }

        // 查询奖品信息
        $recordModel = new MarketPrizeInventoryRecordModel();
        $prizeData   = $this->first(['id' => $id, 'status' => self::STATUS_NORMAL]);
        if (!$prizeData) {
            return ToolsUtil::result(500, '奖品信息不存在或奖品已下架');
        }
        if ($type == $recordModel::TYPE_OUT && $prizeData->num <= self::PRIZE_MIN_NUM) {
            return ToolsUtil::result(500, '奖品池库存不足');
        }

        // 更新奖品池
        if ($type == $recordModel::TYPE_OUT) {
            // 出库
            $resultPrize = $this->increment(['id' => $id], 'num', $num);
        } else {
            // 入库
            $resultPrize = $this->decrement(['id' => $id], 'num', $num);
        }

        if (!$resultPrize) {
            return ToolsUtil::result(400, '更新奖品池错误');
        }

        // 添加出入库记录
        $recordData['prize_id'] = $id;
        $recordData['type']     = ($type == $recordModel::TYPE_IN ?: $recordModel::TYPE_OUT);
        $recordData['num']      = ($type == $recordModel::TYPE_IN ? $num : $num * -1);
        !isset($recordData['unique_id']) && $recordData['unique_id'] = ToolsUtil::getUniqueId();
        $resultRecord = $recordModel->addData($recordData);
        if (!$resultRecord) {
            return ToolsUtil::result(400, '添加出入库记录失败');
        }

        return ToolsUtil::result();
    }

    /**
     * 查询列表数据
     * @param $where
     * @param int $offset
     * @param int $limit
     * @param string|array $orderBy
     * @param array $columns
     * @return mixed
     */
    public function search($where, int $offset = 0, int $limit = 10, $orderBy = '', $columns = ['*'])
    {
        $db = DB::connection()->table($this->tableName)->where($where);

        if ($orderBy) {
            $db = $db->orderBy($orderBy['column'] ?? $orderBy, $orderBy['direction'] ?? 'desc');
        }

        return $db->offset($offset)->limit($limit)->get($columns);
    }
}
