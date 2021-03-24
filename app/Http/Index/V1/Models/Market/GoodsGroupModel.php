<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class GoodsGroupModel extends BaseModel
{
    protected $tableName = 'market_goods_grouping';

    public function getItems($filter = [], $fields = ['*'], $page = 0, $pageSize = 0,$sort = [])
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName)
            ->where($filter)
            ->select($fields);

        if ( !empty($sort)) {
            $db->orderBy($sort[0], $sort[1]);
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->get()->toArray();
    }
}
