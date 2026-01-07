<?php

namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCampaignPushMsgModel extends BaseModel
{
    protected $table = 'market_campaign_push_msg';


    public function findCampaignPushMsg($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->table)
            ->select($fields)
            ->where($where)
            ->where('is_delete', 0)
            ->first();
    }

    public function getXibaoPoster($where, $fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table('market_pushmsg_xibao')
            ->select($fields)
            ->where($where)
            ->first();
    }
}
