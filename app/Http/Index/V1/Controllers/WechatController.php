<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\WechatService;
use App\Http\Index\V1\Services\GwPushMsgService;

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

        if(empty($xmlObj)){
            echo "success";
            exit;
        }

        $msgType = ucfirst(trim((string)$xmlObj->MsgType));
        if (empty($msgType) || !method_exists($this, 'handle'. $msgType)) {
            Log::info(['msg' => 'no handle', 'param' => $paramObj]);
            echo "success";
            exit;
        }

        if (config('app.wechatCallbackLog')) {
            (new WechatService())->addCallbackLog(['content' => $paramObj]);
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
            'openid'   => (string)$xmlObj->FromUserName,
            'originId' => (string)$xmlObj->ToUserName,
            'event'    => (string)$xmlObj->Event,
            'eventKey' => (string)$xmlObj->EventKey,
        ];

        if (strpos($param['eventKey'], 'qrscene_') !== false) {
            $param['eventKey'] = str_replace('qrscene_', '', $param['eventKey']);
        }

        $msgs = (new WechatService())->handleEvent($param);
        if ($msgs == 'myself') {
            return $msgs;
        }

        return (new GwPushMsgService())->sendWxMsg($xmlObj, $msgs);
    }

    public function handleText($xmlObj)
    {
        $content = (string) $xmlObj->Content;
        $passContent = ['mo'];
        if (empty($content) || !in_array(strtolower($content), $passContent)) {
            return "success";
        }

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
            'content' => $content
        ];

        $msgs = (new WechatService())->handleLink($param);
        if ($msgs == 'myself') {
            return $msgs;
        }

        return (new GwPushMsgService())->sendWxMsg($xmlObj, $msgs);
    }

    public function getMsgList(Request $request)
    {
        $param = $request->input();
        $data = (new WechatService())->getMsgList($param);
        return $this->response($data);
    }

    public function updateMsg(Request $request)
    {
        $param = $request->input();
        $data = (new WechatService())->updateMsg($param);
        return $this->response($data);
    }

    public function addRule(Request $request)
    {
        $param = $request->input();
        $fields = ['pushTitle', 'tmsgContent', 'wechatCode', 'userId', 'createBy', 'isDelete'];
        foreach ($fields as $field) {
            if (!isset($param[$field])) {
                return $this->response(['code' => 310102, 'msg' => $field.'必填']);
            }
        }

        $data = (new WechatService())->addRule($param);
        return $this->response($data, Q($data, 'msg'), Q($data, 'code'));
    }

    public function updateRule(Request $request)
    {
        $param = $request->input();
        $fields = ['pushTitle', 'tmsgContent', 'wechatCode', 'userId', 'createBy'];
        foreach ($fields as $field) {
            if (!isset($param[$field])) {
                return $this->response(['code' => 310102, 'msg' => $field.'必填']);
            }
        }
        $param = $request->input();
        $data = (new WechatService())->updateRule($param);
        return $this->response($data, Q($data, 'msg'), Q($data, 'code'));
    }

    public function updateRuleStatus(Request $request)
    {
        $param = $request->input();
        $fields = ['userId', 'createBy'];
        foreach ($fields as $field) {
            if (!isset($param[$field])) {
                return $this->response(['code' => 310102, 'msg' => $field . '必填']);
            }
        }
        $param = $request->input();
        $data = (new WechatService())->updateRuleStatus($param);
        return $this->response($data);
    }

    public function getRules(Request $request)
    {
        $param = $request->input();
        $data = (new WechatService())->getRules($param);
        return $this->camelResponse($data, Q($data, 'msg'), Q($data, 'code'));
    }

}
