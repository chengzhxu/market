<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use Illuminate\Support\Facades\Log;

class GwPushMsgService extends BaseService
{
    private $textTpl = "<xml>
                    <ToUserName><![CDATA[%s]]></ToUserName>
                    <FromUserName><![CDATA[%s]]></FromUserName>
                    <CreateTime>%s</CreateTime>
                    <MsgType><![CDATA[%s]]></MsgType>
                    <Content><![CDATA[%s]]></Content>
                    <FuncFlag>0</FuncFlag>
                    </xml>";

    private $imageTpl = "<xml>
                    <ToUserName><![CDATA[%s]]></ToUserName>
                    <FromUserName><![CDATA[%s]]></FromUserName>
                    <CreateTime>%s</CreateTime>
                    <MsgType><![CDATA[%s]]></MsgType>
                    <Image>
                       <MediaId><![CDATA[%s]]></MediaId>
                    </Image>
                    </xml>";

    public function pushTextMsg($appId, $toUser, $content, $campaignId = 0)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $appId,
            "openId" => $toUser,
            "text" =>  [
                "content" => $content
            ]
        ];

        $res = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);
        return $res;
    }


    public function pushImgMsg($appId, $toUser, $mediaId, $campaignId = 0)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $appId,
            "openId" => $toUser,
            "image" => [
                "mediaId" => $mediaId
            ]
        ];

        $res = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);
        return $res;
    }

    /**
     * 微信模板消息推送
     *
     * @param array $param 请求参数
     * @param array $pushObj 推送配置
     * @return void
     */
    public function weixinTemplate($param, $campaignId = 0)
    {
        if (empty($param['appId']) || empty($param['toUser'])) {
            $msg = '消息参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $templateId = $param['templateId'];

        if (empty($templateId)) {
            $msg = '未配置消息模板';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000502, 'msg' => $msg];
        }

        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinTemplate');
        $data = [
            "appId" => $param['appId'],
            "touser" => $param['toUser'],
            "templateId" => $templateId,
            "paramJson" => $param['data']
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        //记录日志
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weixinTemplate',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addDataGetId($log);
        $res = json_decode($resJson, true);
        return $res;
    }

    public function sendWxMsg($xmlObj, $msgs)
    {
        $fromUsername = $xmlObj->FromUserName;
        $toUsername = $xmlObj->ToUserName;
        $time = time();
        if (empty($msgs[1]) && empty($msgs[2])) {
            return "success";
        }

        if (empty($msgs[2])) {
            $msgType = "text";
            $contents = array_values($msgs[1], 'msg');
            $content = implode("\n", $contents);
            return sprintf($this->textTpl, $fromUsername, $toUsername, $time, $msgType, $content);
        }

        if (empty($msgs[1])) {
            $msgType = "image";
            $content = $msgs[2][0];
            return sprintf($this->textTpl, $fromUsername, $toUsername, $time, $msgType, $content['msg']);
        }

        foreach ($msgs as $msgType => $val) {
            if (empty($val)) {
                continue;
            }

            foreach ($val as $msg) {
                if ($msgType == 1) {
                    $this->pushTextMsg($msg['appId'], $toUsername, $msg['msg']);
                } else if ($msgType == 2) {
                    $this->pushImgMsg($msg['appId'], $toUsername, $msg['msg']);
                } else {
                    Log::error(['param' => $msgType, 'msg' => '未知消息类型']);
                }
            }
        }

        return "success";
    }


}