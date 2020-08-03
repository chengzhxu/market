<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketOrderXuefenFailModel extends BaseModel
{
    protected $table = 'market_order_xuefen_fail';

    public function getOrder($id)
    {
        return DB::connection('db_conf')
        ->table($this->table)
        ->where('id', '>', $id)
        ->where('retry_times', '<', 3)
        ->where('is_success', 0)
        ->orderBy('id', 'asc')
        ->first();
    }

}
