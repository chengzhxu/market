<?php

namespace App\Http\Index\V1\Models;

use Illuminate\Support\Facades\DB;
use App\Http\Base\Models\BaseModel;

class MarketCampaignPushLogModel extends BaseModel
{
    protected $table = 'market_campaign_push_log';

    public function addCallbackLog($data)
    {
        return DB::connection('db_conf')
            ->table('market.market_wechat_callback_log')
            ->insert($data);
    }


    public function addScanLog($data)
    {
        return DB::connection('db_conf')
            ->table('market.market_wechat_scan_log')
            ->insert($data);
    }

    public function getScanLog($where = [])
    {
        return DB::connection('db_conf')
            ->table('market.market_wechat_scan_log')
            ->where($where)->first();
    }
}
