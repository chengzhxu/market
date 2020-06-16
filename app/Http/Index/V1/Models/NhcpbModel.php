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
}
