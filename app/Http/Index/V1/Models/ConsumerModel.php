<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class ConsumerModel extends BaseModel
{
    protected $table = 't_wx_consumer_info';


    public function findConsumer($where, $fields = ['*'])
    {
        return DB::connection('ylydatabase')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->first();
    }

    public function getPromoteRule($where, $fields = ['*'])
    {
        return DB::connection('ylydatabase')
        ->table('t_promote_rule')
        ->select($fields)
        ->where($where)
        ->first();
    }

    public function getMsgTemp($where = [], $fields = ['pushRule.id','tempMsg.tmsg_content','tempMsg.txtorpic'])
    {
        $dateTime = date('Y-m-d H:i:s');

        return DB::connection('ylydatabase')
        ->table('t_wx_push_rule as pushRule')
        ->join('t_wx_tempmsg as tempMsg', 'tempMsg.id', '=', 'pushRule.tempmsg_id')
        ->select($fields)
        ->where('pushRule.is_delete', 0)
        ->where('pushRule.is_close', 0)
        ->where('tempMsg.is_delete', 0)
        ->where('pushRule.push_start_time', '<=', $dateTime)
        ->where('pushRule.push_end_time', '>=', $dateTime)
        ->where($where)
        ->get()
        ->toArray();
    }

    public function addPromoteAccessLog($data)
    {
        return DB::connection('ylydatabase')->table('t_promote_access_log')->insert($data);
    }

    public function getPushRule($where, $fields = ['*'])
    {
        $dateTime = date('Y-m-d H:i:s');
        return DB::connection('ylydatabase')
        ->table('t_wx_push_rule')
        ->select($fields)
        ->where('is_delete', 0)
        ->where('is_close', 0)
        ->where('push_start_time', '<=', $dateTime)
        ->where('push_end_time', '>=', $dateTime)
        ->where($where)
        ->get()
        ->toArray();
    }

    public function getDictItem($where, $fields = ['item_values_2 as poster'])
    {
        return DB::connection('ylydatabase')
        ->table("ylydatabase.sys_dict_item as dictItem")
        ->join('ylydatabase.sys_dict_new as dictNew', 'dictItem.dict_id', '=' ,'dictNew.id')
        ->select($fields)
        ->where('dictItem.is_delete', '0')
        ->where('dictNew.is_delete','0')
        ->where($where)
        ->first();
    }

}
