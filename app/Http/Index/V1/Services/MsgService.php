<?php

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\PushMsgBase;

class MsgService extends PushMsgBase
{
    /**
     * 微信模板推送
     *
     * @return void
     */
    public function wechatTemplate($param)
    {
        $res = $this->middlePushTemplateMsg($param['appId'], $param['toUser'], $param['templateId'],$param['data']);
        if (empty($res)) {
            return [];
        }

        return json_decode($res, true);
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
