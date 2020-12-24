<?php

namespace App\Http\Index\V1\Services;

use App\Http\Index\V1\Services\Market\PushMsgBase;
use Illuminate\Support\Facades\Log;

class GwPushMsgService extends PushMsgBase
{
    public function sendWxMsg($xmlObj, $msgs)
    {
        $fromUsername = (string)$xmlObj->FromUserName;
        if (empty($msgs) || empty($msgs[1]) && empty($msgs[2]) && empty($msgs[3])) {
            return "myself";
        }

        foreach ($msgs as $msgType => $val) {
            if (empty($val)) {
                continue;
            }

            foreach ($val as $msg) {
                if ($msgType == 1) {
                    $res = $this->middlePushTextMsg($msg['appId'], $fromUsername, $msg['msg']);
                } else if ($msgType == 2) {
                    if (empty($msg['mediaId'])) {
                        $mediaId = $this->getWeixinMediaId($msg['appId'], $msg['msg']);
                    } else {
                        $mediaId = $msg['mediaId'];
                    }

                    $res = $this->middlePushImgMsg($msg['appId'], $fromUsername, $mediaId);
                } else if ($msgType == 3) {
                    $res = $this->middlePushNewsMsg($msg['appId'], $fromUsername, $msg['msg']);
                } else {
                    $res = ['code' => 200];
                    Log::error(['param' => $msgType, 'msg' => '未知消息类型']);
                }

                if ( !empty($res) && is_string($res)) {
                    $res = json_decode($res, TRUE);
                }

                if (empty($res['code']) || $res['code'] != 200) {
                    Log::error(['res' => $res, 'msg' => '中台微信通知失败']);
                }
            }
        }

        return "myself";
    }
}