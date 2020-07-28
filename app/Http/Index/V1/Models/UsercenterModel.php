<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class UsercenterModel extends BaseModel
{
    protected $table = 't_user_center';
    protected $wxUserTable = 't_wx_user_info';


    public function findUser($where, $fields = ['*'])
    {
        return DB::connection('usercenter')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->first();
    }

    public function findWxUser($where, $fields = ['*'])
    {
        return DB::connection('usercenter')
        ->table($this->wxUserTable)
        ->select($fields)
        ->where($where)
        ->first();
    }
}
