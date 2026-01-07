<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCommissionBlacklistModel extends BaseModel
{
    protected $table = 'market_commission_blacklist';

    /**
     * 获取互动关系黑名单
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function items(array $filter, $page, $pageSize, $fields = ['*'])
    {
        $count = DB::connection('db_conf')
            ->table($this->table)
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->table)
            ->where($filter)
            ->select($fields)
            ->orderBy('id', 'desc')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }

}
