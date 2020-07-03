<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Base\Models\BaseModel\DoctorModel;
use App\Http\Index\V1\Models\MarketCampaignPushMsgModel;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use App\Http\Index\V1\Models\TccQrLimitPoolModel;
use Illuminate\Support\Facades\Log;

class PushMsg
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

        $resJson = $this->middlePushTextMsg($param['appId'], $param['toUser'], $content);
        //记录日志
        $log = [
            'campaign_id' => $pushObj->id,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $param,
                'result' => $resJson
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addDataGetId($log);
        $res = json_decode($resJson, true);
        return $res;
    }

    public function middlePushTextMsg($appId, $toUser, $content)
    {
        $url = config('app.pushMsg.host') . config('app.pushMsg.weixinKefu');
        $data = [
            "appId" => $appId,
            "openId" => $toUser,
            "text" =>  [
                "content" => $content
            ]
        ];

        return httpPostJson($url, $data, ['Authorization:' . config("app.pushMsg.auth")]);
    }

        /**
     * 推送微信客服消息
     *
     * @param array $param
     * @return void
     */
    public function weiXinKefuImg($param, $pushObj)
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

    //消费者关注推送
    public function customerEvent($param)
    {
        $sceneValueFilter = ['1_', '2_', '3_', '4_', 'cc_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', '5_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'];

        $boolean = FALSE;
        if (!empty($param['eventKey'])) {
            foreach ($sceneValueFilter as $value) {
                if (strpos((string) $param['eventKey'], $value) !== FALSE) {
                    $boolean = TRUE;
                    break;
                };
            }

            if (!$boolean) {
                $param['eventKey'] = NULL;
            }
        }

        $openid     = $param['toUser']; // 事件发送者openid
        $wechatType = "2"; // 公众号类型：2--消费者端

        // 这里进行推广筛查
        if (($param['event'] == 'subscribe' || $param['event'] == 'SCAN') && !empty($param['eventKey'])) {
            $qrscene = $param['eventKey'];
            if (strpos($qrscene, 'qrscene_') !== false) {
                $qrscene = substr($qrscene, 8);
            }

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
                        $contentStr = $this->getSendMsgtxtConsumerForTemp($tempData);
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
                $contentStr = $this->getSendMsgtxtConsumerForTemp($tempData);
            }
        }

        $contentStr = ($contentStr != '') ? $contentStr : '欢迎关注『壹零医101』公众号';
        $res = $this->middlePushTextMsg($param['appId'], $openid, $contentStr);
        //记录日志
        $log = [
            'campaign_id' => 9,
            'push_type' => 'weiXinKefu',
            'push_data' => json_encode([
                'param' => $param,
                'result' => $res
            ], JSON_UNESCAPED_UNICODE)
        ];
        (new MarketCampaignPushLogModel())->addDataGetId($log);
        return $res;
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

    public function getSendMsgtxtConsumerForTemp($data)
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

    /**
     *医生端关注推送
     *
     * @param array $param
     * @return void
     */
    public function  doctorEvent($param)
    {
        $data = [
            'wechat_code' => $wechat_code, //推送公众号 (1:101在线， 2：101， 3: 101在线或101)
            'openid' => $openid,
            'sceneValue' => $sceneValue, //场景值
            'event' => $event
        ];

        $txtRes = $this->getSendMsgtxtDocForTemp($data);

        return $txtRes;
    }

    // 获取需要推送的消息模板 2019-02-15
    public function getSendMsgtxtDocForTemp($data)
    {
        $wechat_code = '1'; //'推送公众号 (1:101在线， 2：101， 3: 101在线或101)'
        $openid = $data['openid']; //  OPENID
        $sceneValue = $data['sceneValue'];
        $wechat_event = $data['event']; //事件状态，1=subscribe,3=scan qrscene_1_110
        $push_type = '';
        $activeType = '';
        $wechatScene = 3;
        $scenes = config("app.scenesDoctor");

        if (!empty($sceneValue)) {
            $sceneValue = str_replace("qrscene_", "", $sceneValue); //场景值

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
                $wechatScene = 2;
            }
        }

        $docObj = (new DoctorModel())->findDoctor(['openid' => $openid], ['verify_status']);
        if (!empty($docObj)) {
            switch ($docObj->verify_status) {
                case 1:
                    $push_type = '4';
                    break; //已经认证通过
                case 5:
                    $push_type = '1';
                    break; //未注册
                case 0:
                    $push_type = '2';
                    break; //未认证
                default:
                    $push_type = '2';
                    break; //默认为未认证
            }
        }

        if (strpos($sceneValue, '5_') === 0) {
            $push_type = 13;
        }

        $where = [
            'pushRule.wechat_code' => $wechat_code,
            'pushRule.wechatScene' => $wechatScene,
            'pushRule.push_type' => $push_type,
        ];

        if (!empty($activeType)) {
            $where['pushRule.active_type'] = $activeType;
        }

        if ($push_type != 13) {
            $where['pushRule.wechat_event'] = $data['event'];
        } else {
            $scene = explode('_', $sceneValue);
            $where['pushRule.create_by'] = $scene[1];
        }

        $consumerModel =  new ConsumerModel();
        $data = $consumerModel->getMsgTemp($where);
        if (empty($data)) {
            return "";
        }

        $pushContents = array_column($data, 'tmsg_content');
        $mystring = implode("\n", $pushContents);


        $mystring = str_replace('{enter}', "\n", $mystring);

        // 如果时间为关注状态 则需推送相关文本和图片
        if ($wechat_event == 1) {
            $this->sendKFMsgTxt(1, $openid, $mystring);

            $where = [
                'pushRule.wechat_code'      => 1,
                'pushRule.wechat_event'     => 1,
                'pushRule.active_type'      => 'activitypush',
            ];

            $consumerModel =  new ConsumerModel();
            $result = $consumerModel->getMsgTemp($where);

            if (!empty($result)) {
                foreach ($result as $item => $value) {
                    if ($value['txtorpic'] == 2) {
                        $this->sendKFMsgImg(1, $openid, $value['push_content']);
                    } else {
                        $this->sendKFMsgTxt($openid, $value['push_content']);
                    }
                }
            }
        }

        return $mystring;
    }

    public function sendKFMsgTxt($userOpenid, $content, $appId = '')
    {
        $data = [
            "appId" => $appId,
            "toUser" => $userOpenid,
            "content" => $content,
        ];
        return $this->weiXinKefu($data);
    }

    public function sendKFMsgImg($sendType, $userOpenid, $imgUrl, $isLogo = 0)
    {
        $redisKey = 'yoy:wx_tmp_material:doctor' . ':' . md5($imgUrl);
        $mediaID = Redis::get($redisKey);
        if (empty($mediaID)) {
            $tempMaterial = $this->uploadTempMaterial($imgUrl);
            $mediaID = $tempMaterial['media_id'];
            Redis::set($redisKey, $mediaID, 216000);
        }

        $data = [
            "appId" => $appId,
            "toUser" => $userOpenid,
            "msgtype" => "image",
            "image" => [
                "media_id" => $mediaID
            ]
        ];
        return $this->weiXinKefuImg($data);
    }

    /**
     * 上传临时材料（3天内有效）
     * 文档：https://mp.weixin.qq.com/wiki?action=doc&id=mp1444738726
     * @parem type $path 素材地址
     * @param string $type 类型有image,voice,video,thumb
     * @return array|bool {"type":"TYPE","media_id":"MEDIA_ID","created_at":123456789}
     */
    public function uploadTempMaterial($path, $type = 'image')
    {
        if (!($access_token = $this->getAccessToken())) {
            return false;
        }

        $post_arr = ['media' => '@' . $path];
        $url = "https://api.weixin.qq.com/cgi-bin/media/upload?access_token={$access_token}&type={$type}";
        $return = $this->requestAndCheck($url, 'POST', $post_arr);
        if ($return === false) {
            return false;
        }

        return $return;
    }

    /**
     * 调用微信接口获取基础access_token
     * @return mixed
     * @throws \Exception
     */
    private function queryAccessToken()
    {
        // /yly-wx/v1/wx/getAccesstoken
        // 'appId' => $wxConfig['appid'
        $middle = new WechatMiddle();
        $result = $middle->getAccessToken(WechatMiddle::TYPE_DOCTOR);
        if ($middle->getError()) {
            $this->setError($middle->getError());
        }
        return $result;
    }
    /**
     * 用户场景值
     *
     * @return void
     */
    public function qrscenes()
    {
        return ['1_', '2_', '3_','4_', '5_', 'cc_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'];
    }
}