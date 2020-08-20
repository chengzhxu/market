<?php

namespace App\Http\Index\V1\Services;

use App\Http\Index\V1\Services\Market\PushMsgBase;
use Illuminate\Support\Facades\Log;

class GwPushMsgService extends PushMsgBase
{
    public function sendWxMsg($xmlObj, $msgs)
    {
        $fromUsername = (string)$xmlObj->FromUserName;
        $toUsername = (string)$xmlObj->ToUserName;
        $time = time();
        if (empty($msgs[1]) && empty($msgs[2])) {
            return "success";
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