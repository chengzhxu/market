<?php

namespace App\Http\Index\V1\Models;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class WechatTemplateModel extends BaseModel
{
    public $table = 'market_wechat_push_rule';
    public $templateTable = 'market_wechat_push_template';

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

        if ( !empty($scenePres)) {
            $db = $db->whereIn('scene_pre', $scenePres);
        }

        return $db->orderBy('match_priority', 'desc')->get()->toArray();
    }

    public function getFirstData($table, $where, $fields = ['*'], $db = 'ylydatabase')
    {
        return DB::connection($db)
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

    public function getRuleById($id = 0, $fields = ['*'])
    {
        if ( !$id) {
            return [];
        }

        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where('id', $id)
            ->first();
    }

    public function getMsgList($where, $page = 1, $pageSize = 10, $fields = ['*'])
    {
        $db = DB::connection('db_conf')
            ->table($this->templateTable . ' as pt')
            ->leftJoin($this->table . ' as pr', 'pr.temp_id', '=', 'pt.id')
            ->select($fields);
        if ( !empty($where)) {
            $db->where($where);
        }

        return $db->forPage($page, $pageSize)->get()->toArray();
    }

    public function getMsgListNum($where)
    {
        $db = DB::connection('db_conf')
            ->table($this->templateTable . ' as pt')
            ->leftJoin($this->table . ' as pr', 'pr.temp_id', '=', 'pt.id');
        if ( !empty($where)) {
            $db->where($where);
        }

        return $db->count();
    }

    public function updateMsg($where, $data)
    {
        return DB::connection('db_conf')
            ->table($this->templateTable)
            ->where($where)
            ->update($data);
    }

    public function updateRule($where, $data)
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->where($where)
            ->update($data);
    }

    public function getRules($where, $page, $pageSize, $fields)
    {
        $db = DB::connection('db_conf')
            ->table($this->templateTable . ' as pt')
            ->leftJoin($this->table . ' as pr', 'pr.temp_id', '=', 'pt.id')
            ->select($fields);
        if ( !empty($where)) {
            $db->where($where);
        }

        return $db->orderBy('pt.id', 'desc')->forPage($page, $pageSize)->get()->toArray();
    }

    public function getRule($where, $fields)
    {
        $db = DB::connection('db_conf')
            ->table($this->templateTable . ' as pt')
            ->leftJoin($this->table . ' as pr', 'pr.temp_id', '=', 'pt.id')
            ->select($fields);
        if ( !empty($where)) {
            $db->where($where);
        }

        return $db->first();
    }

    public function getRulesNum($where)
    {
        $db = DB::connection('db_conf')
            ->table($this->templateTable . ' as pt')
            ->leftJoin($this->table . ' as pr', 'pr.temp_id', '=', 'pt.id');
        if ( !empty($where)) {
            $db->where($where);
        }

        return $db->count();
    }

    public function getUsers($table, $field, $users, $fields = ['*'], $db = 'ylydatabase')
    {
        return DB::connection($db)
            ->table($table)
            ->select($fields)
            ->whereIn($field, $users)
            ->get()
            ->toArray();;
    }

    public function getDatas($table, $where, $fields = ['*'], $db = 'ylydatabase')
    {
        return DB::connection($db)
            ->table($table)
            ->select($fields)
            ->where($where)
            ->get()
            ->toArray();;
    }

    /**
     * 获取微信活动推送模版内容
     *
     * @param string $table
     * @param array $where
     * @param string[] $fields
     * @param string $db
     *
     * @return array
     */
    public function getWeChatTempContent($table = '', $where = [], $fields = ['*'], $db = 'ylydatabase')
    {
        if ( !$table) {
            return [];

        }

        return DB::connection($db)
            ->table($table)
            ->select($fields)
            ->where($where)
            ->first();
    }
}
