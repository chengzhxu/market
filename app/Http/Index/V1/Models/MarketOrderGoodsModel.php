<?php

namespace App\Http\Index\V1\Models;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketOrderGoodsModel extends BaseModel
{
    protected $table = 'market_order_goods';

    //获取美赞臣待同步订单
    public function getMjOrders(array $filter = [], array $mjGoodsId, array $fields)
    {
        $itmes = DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($filter)
            ->whereIn('goods_id', $mjGoodsId)
            ->groupBy('order_sn')
            ->limit(50)
            ->get()
            ->toArray();

        return $itmes;
    }


    public function getShoppingLog($filter, $fields = ['*'])
    {
        $itmes = DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($filter)
            ->find();

        return $itmes;
    }
}
