<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class WechatTemplateModel extends BaseModel
{
    protected $table = 'market_wechat_push_rule';
    protected $templateTable = 'market_wechat_push_template';

    public function getPushRules($where, $scenePres = '', $fields = ['*'])
    {
        $dataTime = date("Y-m-d H:i:s");

        $db = DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->where('start_time', '<', $dataTime)
            ->where('end_time', '>', $dataTime)
            ->where('is_delete', 0);

        if (!empty($scenePres)) {
            $db = $db->whereIn('scene_pre', $scenePres);
        }

        return $db->orderBy('match_priority', 'desc')->get()->toArray();
    }

    public function getFirstData($table, $where, $fields = ['*'])
    {
        return DB::connection('ylydatabase')
        ->table($table)
        ->select($fields)
        ->where($where)
        ->first();
    }

    public function getTemplatesById($ids, $fields = ['*'])
    {
        return DB::connection('db_conf')
        ->table($this->templateTable)
            ->select($fields)
            ->whereIn('id', $ids)
            ->get()
            ->toArray();
    }
}
