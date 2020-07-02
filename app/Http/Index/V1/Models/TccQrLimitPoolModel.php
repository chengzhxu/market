<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class TccQrLimitPoolModel extends BaseModel
{
    protected $table = 't_cc_qr_limit_pool';


    public function findDoctor($where, $fields = ['*'])
    {
        return DB::connection('ylydatabase')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->first();
    }
}
