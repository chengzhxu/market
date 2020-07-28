<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class DoctorModel extends BaseModel
{
    protected $table = 't_wx_doctor_info';


    public function findDoctor($where, $fields = ['*'])
    {
        return DB::connection('ylydatabase')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->first();
    }

    public function checkAttentionWhiteList($accountId, $fields = ['nw.id'])
    {
        return DB::connection('ylydatabase')
        ->table('t_na_whiltelist as nw')
        ->join('t_wx_doctor_info as di', 'di.unionid', '=', 'nw.unionid')
        ->select($fields)
        ->where('di.account_id', $accountId)
        ->first();
    }

}
