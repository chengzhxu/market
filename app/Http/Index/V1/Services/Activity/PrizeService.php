<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:37
 */

namespace App\Http\Index\V1\Services\Activity;


use App\Http\Index\V1\Models\Activity\MarketPrizeInventoryRecordModel;
use App\Http\Index\V1\Models\Activity\MarketPrizesModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PrizeService
{
    /**
     * 添加奖品
     * @param $data
     * @return array
     */
    public function createPrize($data)
    {
        $prizeModel  = new MarketPrizesModel();
        $recordModel = new MarketPrizeInventoryRecordModel();

        $id = $prizeModel->addDataGetId($data);
        if (!$id) {
            Log::error('添加奖品池失败', $data);
            return ToolsUtil::result(500, '添加奖品池失败');
        }

        $recordData = [
            'unique_id' => ToolsUtil::getUniqueId(),
            'prize_id'  => $id,
            'num'       => $data['num'],
            'type'      => $recordModel::TYPE_IN,
            'source'    => $recordModel::SOURCE_MANAGE_ADD,
            'remark'    => '后台添加奖品',
        ];
        $result     = $recordModel->addData($recordData);
        if (!$result) {
            Log::error('添加奖品入库记录失败', $recordData);
            return ToolsUtil::result(500, '添加奖品入库记录失败');
        }
        return ToolsUtil::result();
    }

    /**
     * 编辑奖品
     * @param $id
     * @param $data
     * @return array
     * @throws \Exception
     */
    public function editPrize($id, $data)
    {
        $prizeModel = new MarketPrizesModel();

        $prizeData = $prizeModel->first(['id' => $id]);
        if (!$prizeData) {
            return ToolsUtil::result(500, '奖品信息不存在');
        }
        Log::info('编辑奖品', ['prize' => $prizeData, 'editData' => $data]);

        $result = $prizeModel->updateData([['id', $id, '=']], $data);
        if (!$result) {
            Log::error('编辑奖品失败', ['id' => $id, 'params' => $data]);
            return ToolsUtil::result(500, '编辑奖品失败');
        }
        // 库存
        $num = (int)($data['num'] - $prizeData->num);
        if ($num !== 0) {
            $recordModel  = new MarketPrizeInventoryRecordModel();
            $recordData   = [
                'unique_id' => ToolsUtil::getUniqueId(),
                'prize_id'  => $id,
                'num'       => $num,
                'type'      => ($num > 0 ? $recordModel::TYPE_IN : $recordModel::TYPE_OUT),
                'source'    => $recordModel::SOURCE_MANAGE_EDIT,
                'remark'    => '后台编辑奖品',
            ];
            $resultRecord = $recordModel->addData($recordData);
            if (!$resultRecord) {
                Log::error('添加奖品入库记录失败', $recordData);
                return ToolsUtil::result(500, '添加奖品入库记录失败');
            }
        }
        return ToolsUtil::result();
    }

    /**
     * 库存变更
     * @param $prizeId
     * @param $num
     * @param $recordData
     * @param int $type
     * @param string $databaseWrite
     * @return array
     */
    public function stockChange($prizeId, $num, $recordData, $type = 1, $databaseWrite = '')
    {
        $db = DB::connection($databaseWrite);
        try {
            $db->beginTransaction();
            $resultPrize = (new MarketPrizesModel())->stockChange($prizeId, $num, $recordData, $type);
            if ($resultPrize['code'] != 200) {
                throw new \Exception($resultPrize['msg'], $resultPrize['code']);
            }
            $db->commit();
        } catch (\Exception $e) {
            Log::error(__FUNCTION__ . ':库存变更失败', ['msg' => $e->getMessage()]);
            $db->rollBack();
            return ToolsUtil::result(500,  '库存变更失败：' . $e->getMessage());
        }
        return ToolsUtil::result();
    }
}
