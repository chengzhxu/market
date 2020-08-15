<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:10
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

class MarketPrizeInventoryRecordModel extends BaseModel
{
    protected $tableName = 'market_prize_inventory_records';

    const TYPE_IN = 1;  // 入库
    const TYPE_OUT = 2; // 出库
}
