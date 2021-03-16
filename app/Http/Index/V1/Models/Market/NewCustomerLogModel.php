<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class NewCustomerLogModel extends BaseModel
{
    private $table = 'market.market_newcustomer_log';
    protected $tableName = 'market.market_newcustomer_register_log';

    public function addLog($data)
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->insertGetId($data);
    }
}
