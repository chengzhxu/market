<?php

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCampaignModel;

class MarketService
{
    public function handle($campaignCode, $param) {
        if (empty($campaignCode)) {
            $msg = 'campaignCode不能为空';
            Log::error(['campaignCode' => $campaignCode, 'msg' => $msg]);
            return ['code' => 3000100, 'msg' => $msg];
        }

        $where = ['campaign_code' => $campaignCode];
        $campaign = (new MarketCampaignModel())->findCampaign($where, [
            'campaign_processor', 'push_type', 'msg_code', 'msg_template'
        ]);

        if (empty($campaign)) {
            $msg = '未配置营销活动或者营销活动已结束';
            Log::error(['campaignCode' => $campaignCode, 'msg' => $msg]);
            return ['code' => 200, 'msg' => $msg];
        }

        list($className, $fun) = explode("_", $campaign->campaign_processor);
        $class = 'App\Http\Index\V1\Services\Market\\'.$className;
        if (!class_exists($class)) {
            $msg = '未查到营销活动处理器';
            Log::error(['class' => $class, 'msg' => $msg]);
            return ['code' => 3000101, 'msg' => $msg ];
        }

        if (!method_exists($class, $fun)) {
            $msg = '未查到营销活动处理器方法';
            Log::error(['class' => $class, 'msg' => $msg]);
            return ['code' => 3000102, 'msg' => $msg];
        }

        return (new $class())->{$fun}($param);
    }


}
