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
        $keys  = array_keys($param);
        if ( !empty(array_diff(['templateId', 'appId', 'toUser', 'data'], $keys))) {
            return $this->response([], '参数不全', 3007001);
        }

        $res = (new MsgService())->wechatTemplate([
            'templateId' => $param['templateId'],
            'appId'      => $param['appId'],
            'toUser'     => $param['toUser'],
            'data'       => $param['data']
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
        return $this->response();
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

    public function dapaiNotince(Request $request)
    {
        $param = $request->input();
        if (empty($param['data']['joinPlayDateTime']) || empty($param['data']['goodsName'])) {
            return $this->response([], '微信模板参数不全', 3007001);
        }

        if (empty($param['data']['nickname'])) {
            $param['data']['nickname'] = '';
        }

        $msg = '';
        if ( !empty($param['toUser'])) {
            $res = (new MsgService())->wechatTemplateDapai($param);
            if (empty($res['code']) || $res['code'] != 200) {
                $msg = !empty($res['msg']) ? $res['msg'] : '发送模板消息失败。';
            }
        }

        if ( !empty($param['toUserAccountId'])) {
            $res = (new MsgService())->appDapai($param);
            if (empty($res['code']) || $res['code'] != 200) {
                $msg .= !empty($res['msg']) ? $res['msg'] : '发送app消息失败。';
            }
        }

        if ( !empty($msg)) {
            return $this->response([], $msg, 3007003);
        }

        return $this->response([]);
    }

    /**
     * 大牌天天抽中奖结果通知
     *
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     */
    public function dapaiWinningNotince(Request $request)
    {
        $param = $request->input();
        if (empty($param['data']['joinPlayDateTime']) || empty($param['data']['goodsName'])) {
            return $this->response([], '微信模板参数不全', 3007001);
        }

        if (empty($param['data']['nickname'])) {
            $param['data']['nickname'] = '';
        }

        $msg = '';
        if ( !empty($param['toUser'])) {
            $res = (new MsgService())->wechatTemplateDapai($param, 153);
            if (empty($res['code']) || $res['code'] != 200) {
                $msg = !empty($res['msg']) ? $res['msg'] : '发送模板消息失败。';
            }
        }

        if ( !empty($param['toUserAccountId'])) {

            $url     = getHost() . '/v1/mobile/dapai/mywinres?periodsId=' . $param['periodsId'] . '&prizesId=' . $param['prizesId'];
            $content = [
                'toUserAccountId' => $param['toUserAccountId'],
                'content'         => "{$param['data']['nickname']}恭喜您中奖啦!，\n\n领取优惠券：进入商城，点击个人中心，弹框提示手机号授权处点击确认授权，返回至大牌天天抽，查看中奖记录，点击去领取填写收货信息即可下单领取。\n\n中奖结果:\n{$url}",
            ];

            $res = (new MsgService())->appMsgDiycontent($content);
            if (empty($res['code']) || $res['code'] != 200) {
                $msg .= !empty($res['msg']) ? $res['msg'] : '发送app消息失败。';
            }
        }

        if ( !empty($msg)) {
            return $this->response([], $msg, 3007003);
        }

        return $this->response([]);
    }

}