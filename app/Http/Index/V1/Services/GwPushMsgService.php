<?php

namespace App\Http\Index\V1\Services;


use App\Http\Index\V1\Services\Market\PushMsgBase;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use Illuminate\Support\Facades\Log;

class GwPushMsgService extends PushMsgBase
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

    public function sendWxMsg($xmlObj, $msgs)
    {
        $fromUsername = (string)$xmlObj->FromUserName;
        $toUsername = (string)$xmlObj->ToUserName;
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
            $mediaId = $this->getWeixinMediaId($content['appId'], $content['msg']);
            return sprintf($this->imageTpl, $fromUsername, $toUsername, $time, $msgType, $content['msg']);
        }

        foreach ($msgs as $msgType => $val) {
            if (empty($val)) {
                continue;
            }

            foreach ($val as $msg) {
                if ($msgType == 1) {
                    $res = $this->middlePushTextMsg($msg['appId'], $fromUsername, $msg['msg']);
                } else if ($msgType == 2) {
                    $mediaId = $this->getWeixinMediaId($msg['appId'], $msg['msg']);
                    $res = $this->middlePushImgMsg($msg['appId'], $fromUsername, $mediaId);
                } else {
                    Log::error(['param' => $msgType, 'msg' => '未知消息类型']);
                }
            }
        }

        return "success";
    }


}