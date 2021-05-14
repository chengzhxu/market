<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\WechatService;
use App\Http\Index\V1\Services\GwPushMsgService;

class WechatController extends BaseController
{
    /**
     * 微信回调
     *
     * @param Request $request
     * @return
     */
    public function callback(Request $request)
    {
        $paramObj = $request->getContent();
        try {
            $xmlObj = simplexml_load_string($paramObj, 'SimpleXMLElement', LIBXML_NOCDATA);
        } catch (\Exception $e) {
            $msg = '请求数据解析失败';
            Log::error(['error' => $e->getMessage(), 'msg' => $msg, 'param' => $paramObj]);
            echo "success";
            exit;
        }

        if (empty($xmlObj)) {
            echo "success";
            exit;
        }

        $msgType = ucfirst(trim((string)$xmlObj->MsgType));
        if (empty($msgType) || !method_exists($this, 'handle' . $msgType)) {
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
            if ( !isset($xmlObj->{$k})) {
                Log::error(['msg' => $k . '未设置', 'param' => (array)$xmlObj]);

                return "success";
            }
        }

        $param = [
            'openid'   => (string)$xmlObj->FromUserName,
            'originId' => (string)$xmlObj->ToUserName,
            'event'    => (string)$xmlObj->Event,
            'eventKey' => (string)$xmlObj->EventKey,
        ];

        if (strpos($param['eventKey'], 'qrscene_') !== FALSE) {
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
        $content     = (string)$xmlObj->Content;
        $passContent = ['mo'];
        if (empty($content) || !in_array(strtolower($content), $passContent)) {
            return "success";
        }

        $filterKeys = ['FromUserName', 'ToUserName', 'Content'];
        foreach ($filterKeys as $k) {
            if ( !isset($xmlObj->{$k})) {
                Log::error(['msg' => $k . '未设置', 'param' => (array)$xmlObj]);

                return "success";
            }
        }

        $param = [
            'openid'   => (string)$xmlObj->FromUserName,
            'originId' => (string)$xmlObj->ToUserName,
            'content'  => $content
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
        $data  = (new WechatService())->getMsgList($param);

        return $this->response($data);
    }

    public function updateMsg(Request $request)
    {
        $param = $request->input();
        $data  = (new WechatService())->updateMsg($param);

        return $this->response($data);
    }

    /**
     * 获取推送内容模板信息
     *
     * @param Request $request
     * @return Response
     */
    public function getTempContent(Request $request)
    {
        $param = $request->input();

        $type = (isset($param['type']) && !empty($param['type'])) ? $param['type'] : 1;
        $env  = (isset($param['env']) && !empty($param['env'])) ? $param['env'] : 'test';

        $result = (new WechatService())->getTempContent($type, $env);

        return $this->response($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 新增活动信息
     * @param Request $request
     *
     * @return Response
     */
    public function addRule(Request $request)
    {
        $params = $request->json()->all() ? $request->json()->all() : $request->input();

        $valida = $this->validateCheck($params,
            [
                'pushTitle'   => 'required',
                'pushContent' => 'required',
                'wechatCode'  => 'int|required',
                'isClose'     => 'int|required',
                'userId'      => ''
            ]
        );
        if ($valida !== TRUE) {
            return $this->response([], $valida, 310102);
        }

        $data = (new WechatService())->addRule($params);

        return $this->response($data);
    }

    public function updateRule(Request $request)
    {
        $param  = $request->input();
        $fields = ['pushTitle', 'tmsgContent', 'wechatCode', 'userId', 'createBy'];
        foreach ($fields as $field) {
            if ( !isset($param[$field])) {
                return $this->response(['code' => 310102, 'msg' => $field . '必填']);
            }
        }
        $param = $request->input();
        $data  = (new WechatService())->updateRule($param);

        return $this->response($data);
    }

    public function updateRuleStatus(Request $request)
    {
        $param  = $request->input();
        $fields = ['userId', 'createBy'];
        foreach ($fields as $field) {
            if ( !isset($param[$field])) {
                return $this->response(['code' => 310102, 'msg' => $field . '必填']);
            }
        }
        $param = $request->input();
        $data  = (new WechatService())->updateRuleStatus($param);

        return $this->response($data);
    }

    public function getRules(Request $request)
    {
        $param = $request->input();
        $data  = (new WechatService())->getRules($param);

        return $this->camelResponse($data);
    }

}
