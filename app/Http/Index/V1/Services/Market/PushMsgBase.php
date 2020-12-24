<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use Illuminate\Support\Facades\Log;
use App\Http\Base\Services\BaseService;

class PushMsgBase extends BaseService
{
    public function parseParam($param, $sceneValueFilter)
    {
        $boolean = FALSE;
        if (!empty($param['eventKey'])) {
            if (strpos($param['eventKey'], 'qrscene_') === 0) {
                $param['eventKey'] = substr($param['eventKey'], 8);
            }

            foreach ($sceneValueFilter as $value) {
                if (strpos($param['eventKey'], $value) !== FALSE) {
                    $boolean = TRUE;
                    break;
                };
            }
        }

        if (!$boolean) {
            $param['eventKey'] = '';
        }

        return $param;
    }

    /**
     * 推送微信客服消息
     *
     * @param array $param
     * @return void
     */
    public function weiXinKefu($param, $pushObj)
    {
        if (empty($param['appId']) || empty($param['toUser'])) {
            $msg = '消息参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        if (!empty($param['content'])) {
            $content = $param['content'];
        } else {
            $content = $pushObj->msg_template;
            if (!empty($param['data'])) {
                $keys = array_keys($param['data']);
                foreach ($keys as $k => $v) {
                    $keys[$k] = '{#' . $v . '}';
                }
                $content = str_replace($keys, array_values($param['data']), $content);
            }
        }

        $resJson = $this->middlePushTextMsg($param['appId'], $param['toUser'], $content, $pushObj->id);
        $res = json_decode($resJson, true);
        return $res;
    }

    public function middlePushTextMsg($appId, $toUser, $content, $campaignId = 0)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $appId,
            "openId" => $toUser,
            "text" =>  [
                "content" => $content
            ]
        ];

        $res = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);
        return $res;
    }


    public function middlePushImgMsg($appId, $toUser, $content, $campaignId = 0)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $appId,
            "openId" => $toUser,
            "image" =>  [
                "mediaId" => $content
            ]
        ];

        $res = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);
        return $res;
    }


    public function middlePushNewsMsg($appId, $toUser, $params, $campaignId = 0)
    {
        $url  = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            'appId'  => $appId,
            'openId' => $toUser,
            'news'   => [json_decode($params,TRUE)]
        ];

        $res = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);

        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];

        (new MarketCampaignPushLogModel())->addData($log);
        return $res;
    }

    /**
     * 微信模板消息推送
     *
     * @param array $param 请求参数
     * @param array $pushObj 推送配置
     * @return void
     */
    public function weixinTemplate($param, $pushObj)
    {
        if (empty($param['appId']) || empty($param['toUser'])) {
            $msg = '消息参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        if (!empty($param['templateId'])) {
            $templateId = $param['templateId'];
        } else {
            $templateId = $pushObj->msg_template;
        }

        if (empty($templateId)) {
            $msg = '未配置消息模板';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000502, 'msg' => $msg];
        }

        $resJson = $this->middlePushTemplateMsg($param['appId'], $param['toUser'], $templateId, $param['data'], '', $pushObj->id);
        $res = json_decode($resJson, true);
        return $res;
    }

    public function middlePushTemplateMsg($appId, $toUser, $templateId, $data, $toUrl = '', $campaignId = 0)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinTemplate');
        $data = [
            "appId" => $appId,
            "touser" => $toUser,
            "templateId" => $templateId,
            "paramJson" => $data,
            "url" => $toUrl
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        //记录日志
        $log = [
            'campaign_id' => $campaignId,
            'push_type' => 'weixinTemplate',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);

        return $resJson;
    }

    public function middlePushAppMsg($msgCode, $toUserAccountId, $templateParam)
    {
        $url = config('app.pushMsg.host') . '/yly-user/v1/msg/imSend';
        $data = [
            "msgCode" => $msgCode,
            "toUserAccountId" => $toUserAccountId,
            "templateParam" => $templateParam
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        //记录日志
        $log = [
            'campaign_id' => '',
            'push_type' => 'imSend',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addData($log);

        return $resJson;
    }

    /**
     * 用户场景值
     *
     * @return void
     */
    public function qrscenes()
    {
        return ['1_', '2_', '3_', '4_', '5_', 'cc_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'];
    }
}
