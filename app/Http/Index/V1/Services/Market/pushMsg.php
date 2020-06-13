<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCampaignModel;
use Illuminate\Support\Facades\Log;

class pushMsg
{
    //$param = ['method' => 'register', 'data' => []]
    public function handle($param) {
        if (empty($param['method']) || !in_array($param['method'], ['send'])) {
            Log::error(['param' => $param, 'msg' => 'send方法不存在']);
            return -1;
        }

        if (empty($param['data']['event'])) {
            Log::error(['param' => $param, 'msg' => '参数不全']);
            return -2;
        }

        $event = $param['data']['event'];
        $pushParam = !empty($param['data']['value']) ? $param['data']['value'] : [];

        return $this->{$param['method']}($event, $pushParam);
    }

    public function send($event, $param)
    {
        //营销活动表查询pushType、pushContent
        $dateTime = date("Y-m-d H:i:s");
        $where = [
            ['mcp.event_type', '=', $event],
            ['mc.campaign_type', '=', 2],
            ['mc.is_delete', '=', 0],
            ['mc.start_time', '<=', $dateTime],
            ['mc.end_time', '>=', $dateTime],
        ];

        $campaigns = (new MarketCampaignModel())->findCampaign($where, [
            'mc.push_type', 'mc.msg_code', 'mc.msg_template'
        ]);

        if (empty($campaigns)) {
            Log::error(['code' => $event, 'msg' => '未查到营销活动']);
            return -1;
        }

        foreach ($campaigns as $campaign) {
            $msg = str_replace($campaign['']);
            //$formula = str_replace([$item['code']], [$value], $formula);
        }


    }

    //调用中台接口
    public function sendMsgByZhongTai()
    {

    }

    public function contentDemo()
    {
        $this->textTpl       = "<xml>
                    <ToUserName><![CDATA[#VAL_toUserName]]></ToUserName>
                    <FromUserName><![CDATA[#VAL_fromUserName]]></FromUserName>
                    <CreateTime>#VAL_createTime</CreateTime>
                    <MsgType><![CDATA[#VAL_msgType]]></MsgType>
                    <Content><![CDATA[#VAL_content]]></Content>
                    <FuncFlag>0</FuncFlag>
                    </xml>";
        $resultStr  = sprintf($this->textTpl, $fromUsername, $toUsername, $time, $msgType, $contentStr);
    }
}