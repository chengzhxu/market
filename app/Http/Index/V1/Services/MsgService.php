<?php

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\PushMsgBase;
use App\Http\Index\V1\Models\WechatTemplateModel;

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
            return ['code' => 3007102, 'msg' => '发送失败'];
        }

        return json_decode($res, true);
    }

    /**
     * 微信模板推送app召回
     *
     * @return void
     */
    public function wechatTemplateAppRegister($param)
    {
        if ($param['register'] == 1) {
            $tempId = 154;
            $url = 'https://apps.doctopia.com.cn/other-pages/dl/?channel=mbxx-yzc';
            if (empty($param['data']['inviter'])) {
                $param['data']['inviter'] = '布谷医生';
            }
        }

        if ($param['register'] == 0) {
            $tempId = 155;
            $url = 'https://apps.doctopia.com.cn/other-pages/dl/?channel=mbxx-wzc';
        }

        return $this->sendWechatTemplateMsg(config("app.wxAppId.buguyunyu"), $param['toUser'], $tempId, $param['data'], $url);
    }

    /**
     * 微信模板推送大牌天天抽
     *
     * @return void
     */
    public function wechatTemplateDapai($param,$tempId = 138)
    {
        $host = getHost();
        $url = $host.'/v1/mobile/dapai/mywinres?periodsId='.$param['periodsId']. '&prizesId='. $param['prizesId'];
        return $this->sendWechatTemplateMsg(config("app.wxAppId.consumer"), $param['toUser'], $tempId, $param['data'], $url);
    }

    /**
     * 发送模板消息
     *
     * @param string $wxAppId
     * @param string $toUser
     * @param string $tempId
     * @param string $param
     * @param string $toUrl
     *
     * @return void
     */
    public function sendWechatTemplateMsg($wxAppId, $toUser, $tempId, $param, $toUrl)
    {
        $wechatTemplateModel = new WechatTemplateModel();
        $template = $wechatTemplateModel->getTemplatesById([$tempId]);

        if (empty($template)) {
            return ['code' => 3007101, 'msg' => '查询模板空'];
        }

        $res = $template[0];
        $content = $res->msg_content;
        $keys = array_keys($param);
        foreach ($keys as $k => $v) {
            $keys[$k] = '{#' . $v . '}';
        }
        $content = str_replace($keys, array_values($param), $content);
        $content = json_decode($content, true);

        $res = $this->middlePushTemplateMsg($wxAppId, $toUser, $res->temp_id, $content, $toUrl);
        if (empty($res)) {
            return ['code' => 3007102, 'msg' => '发送失败'];
        }

        return json_decode($res, true);
    }

    /**
     * app推送大牌天天抽
     *
     * @return void
     */
    public function appDapai($param)
    {
        $msgCode = config("app.pushMsg.imMsgCode");
        $host = getHost();
        $param['data']['url'] = $host.'/v1/mobile/dapai/mywinres?periodsId=' . $param['periodsId'] . '&prizesId=' . $param['prizesId'];
        $param['data']['timeInHand'] = !empty($param['data']['joinPlayDateTime']) ? $param['data']['joinPlayDateTime'] : '';
        $param['data']['goodName'] = !empty($param['data']['goodsName']) ? $param['data']['goodsName'] : '';
        $param['data']['nickName'] = !empty($param['data']['nickname']) ? $param['data']['nickname'] : '';
        unset($param['data']['goodsName']);
        unset($param['data']['joinPlayDateTime']);
        unset($param['data']['nickname']);

        $res = $this->middlePushAppMsg($msgCode, $param['toUserAccountId'], $param['data']);

        if (empty($res)) {
            return ['code' => 3007102, 'msg' => '发送失败'];
        }

        return json_decode($res, true);
    }

    public function appMsgDiycontent(array $params){

        if (empty($params['content'] || empty($params['toUserAccountId']))) {
            return ['code' => 3007101, 'msg' => '参数错误'];
        }

        $data=[
            'content'=> $params['content']
        ];

        $res = $this->middlePushAppMsg('SMS_32891122', $params['toUserAccountId'], $data);

        if (empty($res)) {
            return ['code' => 3007102, 'msg' => '发送失败'];
        }

        return json_decode($res, true);
    }
}
