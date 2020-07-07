<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Base\Models\BaseModel\DoctorModel;
use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use App\Http\Index\V1\Models\TccQrLimitPoolModel;
use Illuminate\Support\Facades\Log;

class PushMsgConsumer extends PushMsgBase
{

  //消费者关注推送
    public function handle($param)
    {
        $sceneValueFilter = config("app.wxEventPushMsg.consumerSceneFilter");
        $param = $this->parseParam($param, $sceneValueFilter);

        $openid     = $param['toUser']; // 事件发送者openid
        $wechatType = "2"; // 公众号类型：2--消费者端

        // 这里进行推广筛查
        if (($param['event'] == 'subscribe' || $param['event'] == 'SCAN') && !empty($param['eventKey'])) {
            $qrscene = $param['eventKey'];
            $promoteRule = (new ConsumerModel())->getPromoteRule([
                'promote_value' => $qrscene,
                'is_delete' => 0,
            ],  ['id', 'promote_name', 'promote_message']);

            if (!empty($promoteRule)) {
                $promoteAccessLog = [
                    'openid' => $openid,
                    'user_type' => 2,
                    'promote_id' => $promoteRule->id,
                    'promote_name' => $promoteRule->promote_name,
                    'operation_event' => $param['event'],
                ];

                // 插入到推广行为表中
                (new ConsumerModel())->addPromoteAccessLog($promoteAccessLog);
                return $this->middlePushTextMsg($param['appId'], $openid, $promoteRule->promote_message);
            }
        }

        $qrscenes = ['3_', '4_', 'healtest_', 'wyethmm_', 'sgroup_', 'wyethcounty_', '5_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'];
        $contentStr = "";
        $events = [
            'subscribe' => [
                'idPos' => 1,
                'promote' => 1,
                'event' => 1
            ],
            'SCAN' => [
                'idPos' => 1,
                'promote' => 2,
                'event' => 3
            ],
        ];

        if (!isset($events[$param['event']])) {
            return ;
        }

        if (!empty($param['eventKey'])) { // 场景值
            $sceneValue = $param['eventKey'];
        } else {
            $sceneValue = '';
        }

        $originScene = $sceneValue;
        $eventConfig =  $events[$param['event']];
        $sceneValue = $this->sceneFilter($originScene, $eventConfig['idPos']);

        // 首先查询场景值是否是推广二维码的场景值
        if ($sceneValue == '' && $originScene != '') {
            $contentStr = $this->queryPromoteMsg($eventConfig['promote'], $originScene, $openid);
        }

        if ($contentStr == '') {
            if (isset($sceneValue) && $sceneValue != '') {
                foreach ($qrscenes as $qrscene) {
                    if (strpos($sceneValue, $qrscene) !== FALSE) {
                        $tempData = [
                            'wechat_code' => $wechatType,
                            'openid' => $openid,
                            'sceneValue' => $sceneValue,
                            'event' => $eventConfig['event']
                        ];
                        $contentStr = $this->getSendMsgForConsumer($tempData);
                        if (!empty($contentStr)) {
                            break;
                        }
                    };
                }
            } else {
                $tempData = [
                    'wechat_code' => $wechatType,
                    'openid' => $openid,
                    'sceneValue' => '',
                    'event' => $eventConfig['event']
                ];
                $contentStr = $this->getSendMsgForConsumer($tempData);
            }
        }

        $contentStr = ($contentStr != '') ? $contentStr : '欢迎关注『壹零医101』公众号';
        return $this->middlePushTextMsg($param['appId'], $openid, $contentStr, 9);
    }

    /**
     * 公众号场景值过滤
     */
    public function sceneFilter($sceneValue, $idPos = 1)
    {
        $sceneValue = str_replace("qrscene_", "", $sceneValue);
        // 过滤新的医生邀请消费者永久二维码场景值 -- 类型4转类型3
        if (strpos($sceneValue, '4_') === 0) {
            $sceneValueArray = explode('_', $sceneValue);
            // 获取类型4场景值中的消费者id
            $originConID = $sceneValueArray[$idPos];
            // 查询映射的医生id
            $realDoc = (new TccQrLimitPoolModel())->findDoctor([
                'qrscene_id' => $originConID,
                'is_delete' => 0,
            ], ['doctor_id']);

            if (empty($realDoc)) {
                return '';
            }

            return '3_' . $realDoc->doctor_id;
        }

        // 过滤新的消费者邀请消费者临时二维码场景值 -- 类型cc转类型4
        if (strpos($sceneValue, 'cc_') === 0) {
            $sceneValueArray = explode('_', $sceneValue);
            return '4_' . $sceneValueArray[$idPos];
        }

        return $sceneValue;
    }

    /**
     * 查询推广消息
     */
    private function queryPromoteMsg($event, $scene, $openid)
    {
        $scene = str_replace("qrscene_", "", $scene);

        $consumerModel = new ConsumerModel();

        $consumer = $consumerModel->findConsumer([
            'openid' => $openid
        ], ['register_status']);

        $userStatus = 1;
        if (!empty($consumer)) {
            $userStatus = $consumer->register_status;
        }

        $promoteRule = $consumerModel->getPromoteRule([
            'promote_value' => $scene,
            'is_delete' => 0,
            'user_status' => $userStatus,
            'event_value' => $event,
        ]);

        if (!empty($promoteRule)) {
            return $promoteRule->promote_name;
        } else {
            return '';
        }
    }

    public function getSendMsgForConsumer($data)
    {
        $wechat_code = '2'; //'推送公众号 (1:101在线， 2：101， 3: 101在线或101)'
        $push_type = '1';
        $sceneValue = $data['sceneValue'];
        $scenes = config("app.scenesCustomer");
        $wechatScene = 3;
        $activeType = '';

        if (!empty($sceneValue)) {
            $sceneValue = str_replace("qrscene_", "", $sceneValue);
            $isExist = 0;
            foreach ($scenes as $scene => $v) {
                if (strpos($sceneValue, $scene) === 0) {
                    $wechatScene = $v['wechatScene'];
                    $activeType = $v['activeType'];
                    $isExist = 1;
                    break;
                }
            }

            if ($isExist == 0) {
                $wechatScene = 5; //消费者邀请消费者
                $activeType = '';
                if ($sceneValue == 'reg_7') {
                    $activeType = 'reg_7';
                }
            }
        }

        $consumerModel =  new ConsumerModel();
        $consumerInfo = $consumerModel->findConsumer(['openid' => $data['openid']], 'register_status');

        //查询用户的注册状态  注册状态(0:未注册  1:已注册)
        if (!empty($consumerInfo) && $consumerInfo->register_status == 1) {
            $push_type = '2';
        }

        if (strpos($sceneValue, 'hcpb_') === 0) {
            $wechat_code = 4;
        }

        if (strpos($sceneValue, '5_') === 0) {
            $push_type = 13;
        }

        $where = [
            'pushRule.active_type' => $activeType,
            'pushRule.wechat_code' => $wechat_code,
            'pushRule.wechatScene' => $wechatScene,
            'pushRule.push_type' => $push_type,
        ];

        if ($push_type != 13) {
            $where['pushRule.wechat_event'] = $data['event'];
        } else {
            $scene = explode('_', $sceneValue);
            $where['pushRule.create_by'] = $scene[1];
        }

        $data = $consumerModel->getMsgTemp($where);
        $mystring = "";

        if (!empty($data)) {
            $pushContents = array_column($data, 'tmsg_content');
            $mystring = implode("\n", $pushContents);
            $mystring = str_replace('<br />', "\n", $mystring); //推文过滤
        }

        //如没有场景值 则提供一个固定的白名单医生id
        if (empty($sceneValue)) {
            $mystring = str_replace('{sgdocid}', '?doctorid=' . config('app.groupWhiteDoctor.doctorid'), $mystring);
            if (strpos($mystring, '{docid}') !== false) {
                $mystring = str_replace('{docid}', '&did=', $mystring);
            }
            return $mystring;
        }

        // 若有场景值 判断是不是消费者邀请消费者
        if (strpos($sceneValue, '4_') === 0) {
            $mystring = str_replace('{sgdocid}', '?doctorid=' . config('app.groupWhiteDoctor.doctorid'), $mystring);
            if (strpos($mystring, '{docid}') !== false) {
                $sceneValueArray = explode('_', $sceneValue);
                $relDoctorId = $consumerModel->findConsumer(['id' => $sceneValueArray[1]], ['rel_doctor_id']);
                $did = !empty($relDoctorId->rel_doctor_id) ? $relDoctorId->rel_doctor_id : '';

                $mystring = str_replace('{docid}', '&did=' . $did, $mystring);
            }
            return $mystring;
        }


        $sceneValueArray = explode('_', $sceneValue);
        $isExist = 0;
        foreach ($scenes as $scene => $v) {
            if (strpos($sceneValue, $scene) === 0) {
                if ($v['idPos'] > 0) {
                    $doctorid = $did = $sceneValueArray[$v['idPos']];
                } else {
                    $doctorid = config('app.groupWhiteDoctor.doctorid');
                    $did = '';
                }

                $isExist = 1;
                break;
            }
        }

        if ($isExist == 0) {
            $doctorid = $did = $sceneValueArray[1];
        }

        $mystring = str_replace('{sgdocid}', '?doctorid=' . $doctorid, $mystring);

        if (strpos($mystring, '{docid}') !== false) {
            $mystring = str_replace('{docid}', '&did=' . $did, $mystring);
        }

        return $mystring;
    }

}