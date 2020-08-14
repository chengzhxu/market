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
use mysql_xdevapi\Exception;

class PrizeService
{

    public function putInStorage($id, $type = 1)
    {
        if (!$id) {
            throw new \Exception('奖品id不能为空');
        }
        // 查询奖品信息
        $prizeModel  = new MarketPrizesModel();
        $recordModel = new MarketPrizeInventoryRecordModel();
        $prizeData   = $prizeModel->first(['id' => $id, 'status' => $prizeModel::STATUS_NORMAL]);
        if (!$prizeData) {
            throw new \Exception('奖品信息不存在或奖品已下架');
        }
        if ($type == $recordModel::TYPE_OUT && $prizeData->num <= $prizeModel::PRIZE_MIN_NUM) {
            throw new \Exception('奖品池库存不足');
        }
        // 更新奖品池
        $prizeModel->decrement(['id' => $prizeRecord['prize_id']], 'num', $buguhua);
        $prizeModel->updateData(['id' => $id],[

        ]);

    }

    public function outStorage()
    {

    }
}
