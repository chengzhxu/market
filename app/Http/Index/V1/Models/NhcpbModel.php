<?php

namespace App\Http\Index\V1\Models;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class NhcpbModel extends BaseModel
{
    protected $table = 't_user_info';


    public function findUser($where, $fields = ['*'])
    {
        return DB::connection('nhcpbdb')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->first();
    }

    public function queryProfessionalInfo($filter, $field = ['center.account_id'])
    {
        $item = DB::connection('nhcpbdb')->table('nhcpbdb.t_user_info as xbinfo')
            ->join('usercenter.t_user_center as center', 'xbinfo.user_id', '=', 'center.id')
            ->where($filter)
            ->select($field)
            ->first();

        return $item;
    }
}
