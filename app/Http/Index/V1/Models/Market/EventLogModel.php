<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class EventLogModel extends BaseModel
{
    protected $tableName = 'market.market_event_log';

    public function addLog($data)
    {
        return DB::connection('db_conf')
            ->table($this->tableName)
            ->insertGetId($data);
    }
}
