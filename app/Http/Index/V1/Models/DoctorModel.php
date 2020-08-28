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

    public function checkAttentionWhiteList(array $filter, $fields = ['id'])
    {
        return DB::connection('db_conf')
        ->table('market_commission_blacklist')
        ->select($fields)
        ->where($filter)
        ->first();
    }

}
