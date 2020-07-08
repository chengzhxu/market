<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Base\Models\BaseModel\DoctorModel;
use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use App\Http\Index\V1\Models\TccQrLimitPoolModel;
use Illuminate\Support\Facades\Log;

class PushMsg extends PushMsgBase
{
    public $pushTypes = [
        1 => 'weiXinKefu',
        2 => 'weixinTemplate',
        3 => 'phoneMsg',
        4 => 'phoneVoiceMsg',
        5 => 'jiguang',
        6 => 'qiyeWeixin',
        7 => 'dingding'
    ];

    /**
     * 消息推送
     *
     * @param array $param
     * @return void
     */
    public function send($param)
    {
        if (empty($param['pushType'])) {
            $msg = '未知推送类型';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $where = [
            'campaign_code' => $param['pushType']
        ];

        $pushObj = (new MarketCampaignPushMsgModel())->findCampaignPushMsg($where);
        if (!isset($this->pushTypes[$pushObj->push_type])) {
            $msg = '未设置推送类型';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        return $this->{$this->pushTypes[$pushObj->push_type]}($param, $pushObj);
    }
}