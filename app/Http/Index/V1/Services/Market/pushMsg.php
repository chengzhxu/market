<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use Illuminate\Support\Facades\Log;

class pushMsg
{
    public $pushTypes = [
        1 => 'weiXinKefu',
        2 => 'weixinTemplate',
        3 => 'phoneMsg',
        4 => 'phoneVoiceMsg',
        5 => 'jiguang',
        6 => 'qiyeWeixin',
        7 => 'dingding'
    ];

    /**
     * 消息推送
     *
     * @param array $param
     * @return void
     */
    public function send($param)
    {
        if (empty($param['pushType'])) {
            $msg = '未知推送类型';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $where = [
            'campaign_code' => $param['pushType']
        ];

        $pushObj = (new MarketCampaignPushMsgModel())->findCampaignPushMsg($where);
        if (!isset($this->pushTypes[$pushObj->push_type])) {
            $msg = '未设置推送类型';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        return $this->{$this->pushTypes[$pushObj->push_type]}($param, $pushObj);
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
                    $keys[$k] = '{#'.$v.'}';
                }
                $content = str_replace($keys, array_values($param['data']), $content);
            }
        }

        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $param['appId'],
            "openId" => $param['toUser'],
            "text" =>  [
                "content" => $content
            ]
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:'.config("app.pushMsg.auth")]);
        //记录日志
        $log = [
            'campaign_id' => $pushObj->id,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addDataGetId($log);
        $res = json_decode($resJson, true);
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

        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinTemplate');
        $data = [
            "appId" => $param['appId'],
            "touser" => $param['toUser'],
            "templateId" => $templateId,
            "paramJson" => $param['data']
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
        //记录日志
        $log = [
            'campaign_id' => $pushObj->id,
            'push_type' => 'weixinTemplate',
            'push_data' => json_encode([
                'param' => $data,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addDataGetId($log);
        $res = json_decode($resJson, true);
        return $res;
    }

    /**
     * 消费者关注推送
     *
     * @param array $param
     * @return void
     */
    public function customerEvent($param)
    {
        if (empty($param['FromUserName']) || empty($param['Event']) || empty($param['EventKey']) || empty($param['appId'])) {
            $msg = '消息参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $events = [
            "subscribe" => 1,
            "SCAN" => 3
        ];

        $openid     = $param['FromUserName'];

        $data = [
            "appId" => $param['appId'],
            "fromUserName" => $openid,
            "content" => "success",
        ];

        $event = $param['Event'];
        if (!isset($events[$event])) {
            return $this->weiXinKefu($data);
        }

        $sceneValue = $param['EventKey'];

        $qrscenes = [
            'qrscene_3_',
            'qrscene_4_',
            'qrscene_healtest_',
            'qrscene_wyethmm_',
            'qrscene_sgroup_',
            'qrscene_wyethcounty_',
            'qrscene_5_',
            'qrscene_qa101',
            'qrscene_feed101',
            'qrscene_wyethwplus_',
            'qrscene_bwyethwplus_',
            'qrscene_bwyethmo_',
            'qrscene_hcpb_',
            'qrscene_new_mother_school'
        ];

        $id = $events[$event];
        if (!empty($sceneValue)) {
            foreach ($qrscenes as $qrscene) {
                if (strpos($sceneValue, $qrscene) !== FALSE) {
                    $data['content'] = $this->getSendMsgForTemp($openid, $sceneValue, $id, 2);
                    break;
                };
            }
        }

        if (empty($data['content'])) {
            $data['content'] = $this->getSendMsgForTemp($openid, '', $id, 2);
        }

        if (empty($data['content'])) {
            $data['content'] = '欢迎关注『壹零医101』公众号';
            return $this->weiXinKefu($data);
        }

        return $this->weiXinKefu($data);
    }

    /**
     * 获取消息模板
     *
     * @param string $openid
     * @param string $sceneValue
     * @param string $event
     * @param integer $wechat_code
     * @return void
     */
    public function getSendMsgForTemp($openid, $sceneValue = '', $event, $wechat_code = 2)
    {
        $postdata = [
            'wechat_code' => $wechat_code,  // 推送公众号 (1:101在线， 2：101， 3: 101在线或101)
            'openid'      => $openid,
            'sceneValue'  => $sceneValue,
            'event'       => $event         //1表示subscribe 3表示 scan
        ];
        $url      = config('app.third_server.url_prefix') . config('app.third_server.temp_msg_url');
        $curlRes  = json_decode(httpPostJson($url, $postdata), TRUE);

        if ($curlRes['flag'] == 0) {
            $contentStr = $curlRes['listData']['dataTxt'];
        } else {
            $contentStr = '';
        }

        return $contentStr;
    }

    /**
     * 用户场景值
     *
     * @return void
     */
    public function qrscenes()
    {
        return ['1_', '2_', '3_', '4_', 'cc_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', '5_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'];
    }
}