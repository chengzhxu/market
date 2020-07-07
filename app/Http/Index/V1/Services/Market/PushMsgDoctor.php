<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Index\V1\Models\DoctorModel;
use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use App\Http\Index\V1\Models\TccQrLimitPoolModel;
use Illuminate\Support\Facades\Log;

class PushMsgDoctor extends PushMsgBase
{
    public function handle($param)
    {
        $sceneValueFilter = config("app.wxEventPushMsg.doctorSceneFilter");;
        $param = $this->parseParam($param, $sceneValueFilter);

        $openid = $param['toUser'];
        $sceneValue = $param['eventKey'];

        $events = ['subscribe' => 1, 'SCAN' => 3];
        $appId = $param['appId'];
        $contents = [];
        if (!isset($events[$param['event']])) {
            return "success";
        }

        //场景值匹配模板
        if (!empty($sceneValue)) {
            if (strpos($sceneValue, '1_') === 0 || strpos($sceneValue, '2_') === 0 || strpos($sceneValue, '5_') === 0) {
                $contents = $this->getSendMsgForDoctor($openid, $events[$param['event']], $sceneValue);
            }
        } else {
            $contents = $this->getSendMsgForDoctor($openid, $events[$param['event']], '');
        }

        if (!empty($contents)) {
            foreach ($contents as $k => $val) {
                foreach ($val as $content) {
                    if ($k == 1) {
                        $this->middlePushTextMsg($appId, $openid, $content, 10);
                    } else {
                        $this->middlePushImgMsg($appId, $openid, $content, 10);
                    }
                }
            }
            return "success";
        }

        if (empty($sceneValue)) {
            return "success";
        }

        //attention_source匹配
        $healthArticle = config("app.wxEventPushMsg.healthSceneArticle");
        $sceneValueArray = explode('_', $sceneValue);
        if (!empty($sceneValueArray[1]) && in_array($sceneValueArray[1], $healthArticle)) {
            $content = $this->getSendMsg($param['event'], $sceneValueArray[1]);
            $this->middlePushTextMsg($appId, $openid, $content, 10);
        }

        return "success";
    }

    public function getSendMsgForDoctor($openid, $event, $sceneValue = '')
    {
        $wechatScene = $this->getWechatScene($sceneValue); //1:pc邀请医生，2:医生邀请医生 3:自搜索 7,活动二维码

        if (strpos($sceneValue, '5_') === 0) {
            $pushType = 13;
        } else {
            $pushType = $this->getPushType($openid); //1:关注成功后 2:注册成功后 4:认证通过后 13:活动二维码
        }

        $where = [
            'pushRule.wechat_code' => 1, //医护端公众号
            'pushRule.wechatScene' => $wechatScene, //转换后的场景值
            'pushRule.push_type' => $pushType, //推送类型
        ];

        if ($pushType != 13) {
            $where['pushRule.wechat_event'] = $event; //事件 'subscribe':1, 'SCAN':3
        } else {
            $scene = explode('_', $sceneValue);
            $where['pushRule.create_by'] = $scene[1];
            $where['pushRule.active_type'] = 'activityqrcode';
        }

        // 1、wechat_code：公众号来源 1:医护端 2:消费者 4:消费者
        // 2、wechatScene 场景值映射
        // 3、wechat_event 微信事件 subscribe:1 SCAN:3
        // 4、push_type 推送类型  1:关注成功后 2:注册成功后 4:认证通过后 13:活动二维码

        $consumerModel =  new ConsumerModel();
        $data = $consumerModel->getMsgTemp($where);

        $mystring = '';
        if (!empty($data)) {
            $pushContents = array_column($data, 'tmsg_content');
            $mystring = implode("\n", $pushContents);
            $mystring = str_replace('{enter}', "\n", $mystring);
        }

        if (empty($mystring)) {
            return [];
        }

        $contents = [1 => [$mystring], 2 => []];
        if ($event != 1) {
            return $contents;
        }

        $where = [
            'pushRule.wechat_code'      => 1,
            'pushRule.wechat_event'     => 1,
            'pushRule.active_type'      => 'activitypush'
        ];
        $result = $consumerModel->getMsgTemp($where);

        if (empty($result)) {
            return $contents;
        }

        foreach ($result as $value) {
            if ($value->txtorpic == 2) {
                $contents[2][] = $value->tmsg_content;
            } else {
                $contents[1][] = $value->tmsg_content;
            }
        }

        return $contents;
    }

    public function getSendMsg($event, $attentionSource)
    {
        $push_type = $event == 'SCAN' ? '9' : '1';  //scan

        $where = [
            'wechat_code' => 1,
            'push_type' => $push_type,
            'attention_source' => $attentionSource,
        ];
        $consumerModel =  new ConsumerModel();
        $data = $consumerModel->getPushRule($where, ['push_content']);
        if (empty($data)) {
            return '';
        }

        $pushContents = array_column($data, 'push_content');
        $mystring = implode("\n", $pushContents);
        return str_replace('{enter}', "\n", $mystring);
    }


    public function getWechatScene($sceneValue)
    {
        if (empty($sceneValue)) {
            return 3;
        }

        $sceneValueFirst = explode("_", $sceneValue)[0];
        $sceneValues = config("app.wxEventPushMsg.doctorSceneToValues");

        if (isset($sceneValues[$sceneValueFirst])) {
           return $sceneValues[$sceneValueFirst];
        }

        return 2;
    }

    public function getPushType($openid)
    {
        $docStatus = (new DoctorModel())->findDoctor(['openid' => $openid], ['verify_status']);
        $pushTypes = ['1' => '4', '5' => '1'];
        if (!empty($docStatus) && isset($pushTypes[$docStatus->verify_status])) {
            return $pushTypes[$docStatus->verify_status];
        }

        return '2';
    }

}
