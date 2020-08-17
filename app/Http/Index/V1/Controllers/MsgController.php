<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\MsgService;

class MsgController extends BaseController
{
    /**
     * 微信模板推送
     *
     * @return void
     */
    public function wechatTemplate(Request $request)
    {
        $param = $request->input();
        $keys = array_keys($param);
        if (!empty(array_diff(['templateId', 'appId', 'toUser', 'data'], $keys))) {
            return $this->response([], '参数不全', 3007001);
        }

        $res = (new MsgService())->wechatTemplate([
            'templateId' => $param['templateId'],
            'appId' => $param['appId'],
            'toUser' => $param['toUser'],
            'data' => $param['data']
        ]);

        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '发送失败';
            return $this->response([], $msg, 3007002);
        }

        return $this->response([]);
    }

    /**
     * app推送
     *
     * @return void
     */
    public function app()
    {
        return $this->response([]);
    }

    /**
     * 微信模板推送app召回
     *
     * @return void
     */
    public function wechatTemplateAppRegister(Request $request)
    {
        $param = $request->input();
        if (empty($param['toUser']) || !isset($param['register']) || !in_array($param['register'], [0, 1])) {
            return $this->response([], 'register必填', 3007001);
        }

        if ($param['register'] == 1 && empty($param['data']['registerTime'])) {
            return $this->response([], 'registerTime必填', 3007001);
        }

        if ($param['register'] == 0 && (empty($param['data']['appVersion']) || empty($param['data']['appUpdateTime']))) {
            return $this->response([], 'registerTime必填', 3007001);
        }

        $res = (new MsgService())->wechatTemplateAppRegister($param);

        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '发送失败';
            return $this->response([], $msg, 3007002);
        }

        return $this->response([]);
    }

    /**
     * 微信模板推送大牌天天抽
     *
     * @return void
     */
    public function wechatTemplateDapai(Request $request)
    {
        $param = $request->input();
        if (empty($param['toUser']) || empty($param['data']['nickname']) || empty($param['data']['joinPlayDateTime']) || empty($param['orderNo'])) {
            return $this->response([], '参数不全', 3007001);
        }

        $res = (new MsgService())->wechatTemplateDapai($param);

        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '发送失败';
            return $this->response([], $msg, 3007002);
        }

        return $this->response([]);
    }

    /**
     * app推送大牌天天抽
     *
     * @return void
     */
    public function appDapai(Request $request)
    {
        $param = $request->input();

        if (empty($param['toUserAccountId']) || empty($param['nickName']) || empty($param['goodName']) || empty($param['timeInHand']) || empty($param['orderNo'])) {
            return $this->response([], '参数不全', 3007001);
        }

        $templateParam = [
            'nickName' => $param['nickName'],
            'goodName' => $param['goodName'],
            'timeInHand' => $param['timeInHand']
        ];

        $res = (new MsgService())->appDapai($param['toUserAccountId'], $templateParam, $param['orderNo']);
        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '发送失败';
            return $this->response([], $msg, 3007003);
        }

        return $this->response([]);
    }

    public function dapaiNotince(Request $request)
    {
        $param = $request->input();
        if (empty($param['toUser']) || empty($param['data']['nickname']) || empty($param['data']['joinPlayDateTime']) || empty($param['orderNo']) || empty($param['data']['goodsName'])) {
            return $this->response([], '微信模板参数不全', 3007001);
        }

        $res = (new MsgService())->wechatTemplateDapai($param);

        $msg = '';
        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '发送模板消息失败。';
        }

        if (empty($param['toUserAccountId'])) {
            return $this->response([], 'app参数不全', 3007001);
        }

        $templateParam = [
            'nickName' => $param['data']['nickname'],
            'goodName' => $param['data']['goodsName'],
            'timeInHand' => $param['data']['joinPlayDateTime']
        ];

        $res = (new MsgService())->appDapai($param['toUserAccountId'], $templateParam, $param['orderNo']);
        if (empty($res['code']) || $res['code'] != 200) {
            $msg .= !empty($res['msg']) ? $res['msg'] : '发送app消息失败。';
        }

        if (!empty($msg)) {
            return $this->response([], $msg, 3007003);
        }

        return $this->response([]);
    }

}