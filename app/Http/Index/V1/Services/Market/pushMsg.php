<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Base\Models\BaseModel\DoctorModel;
use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use App\Http\Index\V1\Models\TccQrLimitPoolModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\WechatTemplateModel;

class PushMsg extends PushMsgBase
{
    public $pushTypes = [
        1 => 'weiXinKefu',
        2 => 'weiXinKefuImg',
        3 => 'weixinTemplate',
        4 => 'phoneMsg',
        5 => 'phoneVoiceMsg',
        6 => 'jiguang',
        7 => 'qiyeWeixin',
        8 => 'dingding'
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

    public function xibao($param)
    {
        if (empty($param['appId']) || empty($param['toUser']) || empty($param['data']['scene']) || empty($param['data']['id'])) {
            $msg = '喜宝推送参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $data = (new WechatTemplateModel())->getTemplatesById([139], ['msg_content']);

        if (empty(($data[0])->msg_content)) {
            $msg = '未配置模板内容';
            Log::error(['id' => 139, 'msg' => $msg]);
            return ['code' => 3000502, 'msg' => $msg];
        }

        $content = ($data[0])->msg_content;
        $this->middlePushTextMsg($param['appId'], $param['toUser'], $content);
        $xibao = (new MarketCampaignPushMsgModel())->getXibaoPoster(['xibao_scene' => $param['data']['scene'].'_'. $param['data']['id']]);
        if (empty($xibao)) {
            $msg = '未配置模板内容';
            Log::error(['toUser' => $param['toUser'], 'msg' => $msg]);
            return ['code' => 3000502, 'msg' => $msg];
        }
        $url = $xibao->xibao_qrcode_poster;
        $content = $this->getWeixinMediaId($param['appId'], $url);
        if ($content) {
            $this->middlePushImgMsg($param['appId'], $param['toUser'], $content);
        }
    }
}