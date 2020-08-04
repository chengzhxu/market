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

    }

    /**
     * 微信模板推送app召回
     *
     * @return void
     */
    public function wechatTemplateAppRegister()
    {

    }

    /**
     * 微信模板推送大牌天天抽
     *
     * @return void
     */
    public function wechatTemplateDapai()
    {

    }

    /**
     * app推送大牌天天抽
     *
     * @return void
     */
    public function appDapai()
    {

    }

}