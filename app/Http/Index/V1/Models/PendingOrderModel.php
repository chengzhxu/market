<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class PendingOrderModel extends BaseModel
{

    public function add($data)
    {
        return DB::connection('db_conf')
            ->table('ylyshop.ylyshop_pending_order')
            ->insertGetId($data);
    }
}
