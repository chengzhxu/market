<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCampaignModel extends BaseModel
{
    protected $table = 'market_campaign';


    public function findCampaign($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->where('is_delete', 0)
            ->first();
    }



}
