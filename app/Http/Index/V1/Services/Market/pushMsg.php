<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCampaignModel;
use Illuminate\Support\Facades\Log;

class pushMsg
{
    protected $pushTypes = [
        'weiXinKefu' => 'weiXinKefu',
        'customerEvent' => 'customerEvent'
    ];

    /**
     * 消息推送
     *
     * @param array $param
     * @return void
     */
    public function send($param)
    {
        if (empty($param['pushType']) || !isset($this->pushTypes[$param['pushType']])) {
            $msg = '未知推送类型';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        return $this->{$this->pushTypes[$param['pushType']]}($param);
    }

    /**
     * 推送微信客服消息
     *
     * @param array $param
     * @return void
     */
    public function weiXinKefu($param)
    {
        if (empty($param['appId']) || empty($param['openId']) || empty($param['content'])) {
            $msg = '消息参数不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000501, 'msg' => $msg];
        }

        $url = config('app.pushMsg.weixinKefuUrl');
        $data = [
            "appId" => $param['appId'],
            "openId" => $param['openId'],
            "text" =>  [
                "content" => $param['content']
            ]
        ];

        $resJson = httpPostJson($url, $data, ['Authorization:'.config("app.pushMsg.auth")]);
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
            "openId" => $openid,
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