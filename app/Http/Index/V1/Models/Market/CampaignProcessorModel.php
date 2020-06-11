<?php

namespace App\Http\Index\V1\Models\Market;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class CampaignProcessorModel extends BaseModel
{

    public function getProcessorsByEventType($eventType)
    {
        $currentDateTime = date('Y-m-d H:i:s');

        return DB::connection('db_conf')
            ->table('market.market_campaign_processor AS cp')
            ->join('market_campaign AS c', 'c.campaign_code', '=', 'cp.campaign_code')
            ->where('event_type', '=', $eventType)
            ->where('start_time', '<=', $currentDateTime)
            ->where('end_time', '>=', $currentDateTime)
            ->where('is_delete', '=', 0)
            ->pluck('cp.processor')
            ->toArray();
    }

}
