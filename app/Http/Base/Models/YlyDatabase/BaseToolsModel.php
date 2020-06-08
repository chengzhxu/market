<?php

namespace App\Http\Base\Models\YlyDatabase;


use App\Http\Base\Models\BaseModel;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BaseToolsModel extends BaseModel
{

    /**
     * 数据字典通用方法
     *
     * @param  string  $queryType
     * @param  int     $OperateType
     * @return \Illuminate\Support\Collection
     */
    public function dataDictionaryQuery($queryType = 'consumer_invite_poster', $OperateType = 99)
    {
        $fields = ['sort', 'item_key as item_name', 'item_value as sku', 'item_values_1 as wyethmm', 'item_values_2 as credits', 'item_values_3'];

        $query = DB::connection('db_conf')
            ->table('ylydatabase.sys_dict_item')
            ->useWritePdo()
            ->select($fields)
            ->whereIn('dict_id', function($q) use ($queryType) {
                /* @var Builder $q */
                $q->select('id')
                    ->from('sys_dict_new')
                    ->where('code', '=', $queryType)
                    ->where('is_delete', '=', 0);
            });

        ($OperateType == 99) || $query->where('sort', '=', $OperateType);
        $query->where('is_delete', '=', 0);;
        $query->orderByDesc('sort');

        return $query->get();
    }
}
