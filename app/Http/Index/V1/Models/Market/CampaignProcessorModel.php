<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class CampaignProcessorModel extends BaseModel
{

    public function getCampaignCodesEventType($eventType)
    {
        $currentDateTime = date('Y-m-d H:i:s');

        return DB::connection('db_conf')
            ->table('market.market_campaign_event', 'cp')
            ->where('cp.event_type', '=', $eventType)
            ->pluck('cp.campaign_code')
            ->toArray();
    }

}
