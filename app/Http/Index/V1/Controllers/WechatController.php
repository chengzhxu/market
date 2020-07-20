<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\WechatService;

class WechatController extends BaseController
{
    /**
     * 微信回调
     *
     * @param  Request  $request
     * @return
     */
    public function callback(Request $request)
    {
        $paramObj = $request->getContent();
        try {
            $xmlObj = simplexml_load_string($paramObj, 'SimpleXMLElement', LIBXML_NOCDATA);
        } catch (\Exception $e) {
            $msg = '请求数据解析失败';
            Log::error(['error' => $e->getMessage(), 'msg' =>$msg, 'param' => $paramObj]);
            echo "success";
            exit;
        }

        $msgType = ucfirst(trim((string)$xmlObj->MsgType));
        if (empty($msgType) || !method_exists($this, 'handle'. $msgType)) {
            Log::info(['msg' => 'no handle', 'param' => $paramObj]);
            echo "success";
            exit;
        }

        $msg = $this->{'handle' . $msgType}($xmlObj);
        echo $msg;
        exit;
    }

    public function handleEvent($xmlObj)
    {
        $filterKeys = ['FromUserName', 'ToUserName', 'Event', 'EventKey'];
        foreach ($filterKeys as $k) {
            if (!isset($xmlObj->{$k})) {
                Log::error(['msg' => $k.'未设置', 'param' => (array)$xmlObj]);
                return "success";
            }
        }

        $param = [
            'openid' => (string) $xmlObj->FromUserName,
            'originId' => (string) $xmlObj->ToUserName,
            'event' => (string) $xmlObj->Event,
            'eventKey' => (string) $xmlObj->EventKey,
        ];

        if (strpos($param['eventKey'], 'qrscene_') !== false) {
            $param['eventKey'] = str_replace('qrscene_', '', $param['eventKey']);
        }

        $msgs = (new WechatService())->handleEvent($param);
        if ($msgs == 'success') {
            return $msgs;
        }

        if (empty($msgs[2])) {
            $msgStr = implode("\n", $msgs[1]);
            //返回模板
            return str_replace('<br />', "\n", $msgStr);
        }

        //sendMsgHaveImg();
        return 'success';
    }

    public function handleLink($xmlObj)
    {
        $filterKeys = ['FromUserName', 'ToUserName', 'Content'];
        foreach ($filterKeys as $k) {
            if (!isset($xmlObj->{$k})) {
                Log::error(['msg' => $k . '未设置', 'param' => (array) $xmlObj]);
                return "success";
            }
        }

        $param = [
            'openid' => (string) $xmlObj->FromUserName,
            'originId' => (string) $xmlObj->ToUserName,
            'content' => (string) $xmlObj->Content
        ];

        $msgs = (new WechatService())->handleLink($param);

        if ($msgs == 'success') {
            return $msgs;
        }

        print_r($msgs);exit;
    }

}