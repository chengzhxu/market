<?php

namespace App\Http\Index\V1\Models;

use App\Http\Base\Models\BaseModel;
use App\Http\Base\Models\YlyDatabase\BaseToolsModel;
use Illuminate\Support\Facades\DB;

class RenRenModel extends BaseModel
{
    /**
     * 获取惠氏新客的goodsId
     *
     * @return array
     */
    public function getNewCustomerGoods()
    {
        $goodsSku = (new BaseToolsModel())->dataDictionaryQuery('wyeth_crm_sku');
        if ($goodsSku->isEmpty()) {
            return [];
        }

        $skus = $goodsSku->pluck('sku')->all();

        return DB::connection('db_conf')
            ->table('we888.ims_ewei_shop_goods', 'goods')
            ->whereIn('goods.goodssn', $skus)
            ->pluck('goods.id')
            ->toArray();
    }

    public function getScoretype($filter)
    {
        return DB::connection('db_conf')
            ->table('we888.yly_credits_jifen_type')
            ->where($filter)
            ->first();
    }

    public function getScoreLog($filter)
    {
        return DB::connection('db_conf')
            ->table('we888.ims_mc_credit101_record')
            ->where($filter)
            ->orderBy('id', 'DESC')
            ->first();
    }

    public function queryScoreList($filter, $field = ['*'])
    {
        return DB::connection()
            ->table('we888.ims_mc_credit101_record')
            ->where($filter)
            ->orderBy('id', 'DESC')
            ->get($field)
            ->toArray();
    }
}
