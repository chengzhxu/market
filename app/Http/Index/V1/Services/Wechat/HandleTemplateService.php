<?php

namespace App\Http\Index\V1\Services\Wechat;

use App\Http\Index\V1\Models\WechatTemplateModel;
use App\Http\Index\V1\Models\UsercenterModel;
use App\Http\Index\V1\Models\NhcpbModel;
use App\Http\Index\V1\Models\ConsumerModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Http\Base\Services\BaseService;

class HandleTemplateService extends BaseService
{
    // 场景值数组
    protected $sceneStrArr = [
        1 => [
            'scene' => 'hcpb_', // 小B邀请消费者场景值 hcpb_{小Bid}
            'rk'    => 'hcpb_consumer_mp', // redis的key前缀
        ],
        2 => [
            'scene' => 'hcpb_', // 小B邀请消费者场景值 hcpb_{小Bid}
            'rk'    => 'hcpb_consumer_mp', // redis的key前缀
        ],
        3 => [
            'scene' => 'bwyethwplus_', // 小B-惠氏W+链路邀请消费者 bwyethwplus_{小Bid}
            'rk'    => 'hcpb_consumer_mp_bwyethwplus', // redis的key前缀
        ],
        4 => [
            'scene' => 'bwyethmo_', // 小B-惠氏Mo链路邀请消费者 bwyethmo_{小Bid}
            'rk'    => 'hcpb_consumer_mp_bwyethmo', // redis的key前缀
        ],
    ];

    protected $nhcpbRedisKey = [
        // 消费者公众号access_token
        'consumer_mp_access_token'   => 'yoy:101customer',
        // hcpb公众号access_token
        'hcpb_mp_access_token'       => 'yoy:101hcpb',
        // pc邀请hcpb二维码
        'pc_hcpb_mp_invite'          => 'pc:hcpb:mq:i:%s',
        // pc邀请hcpb二维码
        'pc_hcpb_mp_temp_invite'     => 'pc:hcpb:mq:ti:%s',
        // hcpb邀请消费者二维码
        'hcpb_consumer_mp_hcpb'      => 'hcpb:c:mq:h:%s',
        // hcpb邀请消费者二维码
        'hcpb_consumer_mp_temp_hcpb' => 'hcpb:c:mq:th:%s',
        // hcpb邀请消费者永久二维码 -- 惠氏W+链路
        'hcpb_consumer_mp_bwyethwplus'      => 'hcpb:c:mq:bwp:%s',
        // hcpb邀请消费者临时二维码 -- 惠氏W+链路
        'hcpb_consumer_mp_bwyethwplus_temp' => 'hcpb:c:mq:tbwp:%s',
        // hcpb邀请消费者永久二维码 -- 惠氏Mo链路
        'hcpb_consumer_mp_bwyethmo'      => 'hcpb:c:mq:bwmo:%s',
        // hcpb邀请消费者临时二维码 -- 惠氏Mo链路
        'hcpb_consumer_mp_bwyethmo_temp' => 'hcpb:c:mq:tbwmo:%s',
        // hcpb公众号不同用户的临时素材
        'hcpb_media_id_msg_poster'   => 'hcpb:mediaid:msgposter:%s',
    ];


    public function getQrsceneDoctor($param, $rule)
    {
        if (empty($param['eventKey']) || strpos($param['eventKey'], '_') === false) {
            return $rule->get_param_function == 'useConfig' ? true : false;
        }

        $scenes = explode('_', $param['eventKey']);
        $wechatTemplateModel = new WechatTemplateModel();
        //原来的消费者的永久二维码转给医生使用
        $res = $wechatTemplateModel->getFirstData('t_cc_qr_limit_pool', [
            'qrscene_id' => $scenes[1],
            'is_delete' => 0,
        ], ['doctor_id']);

        if (empty($res)) {
            return $rule->get_param_function == 'useConfig' ? true : false;
        }

        return $rule->get_param_function == 'useConfig' ? false : true;
    }

    public function promoteFilter($param, $rule)
    {
        return $param['eventKey'] == $rule->scene_pattern ? true : false;
    }

    public function checkKeyword($param, $rule)
    {
        $keyWords = ['101', '1O1', '1o1', '110', '11O', '11o', '011', 'O11', 'o11', '11', '10', '1O', '1o', '01', 'O1', 'o1', '1', "\"0\"", '0', 'O', 'o'];
        if (in_array($param['content'], $keyWords)) {
            return $rule->get_param_function == 'hasKeyword' ? true : false;
        }

        return  $rule->get_param_function == 'noKeyword' ? true : false;
    }

    public function isWyethMoAuth($param, $rule)
    {
        $contentStr = "success";

        if (!empty($param['content'])) {
            $keyWords = ['mo', 'MO', 'Mo', 'mO'];
            if (in_array($param['content'], $keyWords)) { // 命中关键字
                $mediaID = $this->getWyethMoAuth($param['openid']);
                if ($mediaID != false) {
                    $contentStr = [
                        2 => [
                            [
                                'appId' => $rule->wechat_app_id,
                                'msg' => $mediaID
                            ]
                        ]
                    ];
                }
            }
        }

        return $contentStr;
    }

    /*
     * 判断用户是否有惠氏Mo招募权限，成功返回用户Mo海报media_a
     * */
    public function getWyethMoAuth($openid)
    {
        $wxUser = (new UsercenterModel())->findWxUser([
            'openid' => $openid,
            'application_type' => 1,
            'is_delete' => 0,
        ], ['user_id']);

        if (empty($wxUser)) {
            Log::error(['msg' => '用户中心无用户数据', 'param' => $openid]);
            return false;
        }

        $userInfo = (new NhcpbModel())->findUser([
                'is_delete' => 0,
                'op_status' => 0,
                'application_type' => 1,
                'user_id' => $wxUser->user_id
            ],
            ['id', 'verify_status']
        );

        if (empty($userInfo)) {
            Log::error(['msg' => '小B系统无用户数据', 'param' => $openid]);
            return false;
        }

        if ($userInfo->verify_status != 3) {
            Log::info(['msg' => '用户未认证', 'param' => $openid]);
            return false;
        }

        $posterInfo = (new ConsumerModel())->getDictItem([
            'dictNew.code' => 'hcpb_consumer_invite_poster',
            'dictItem.item_values_1' =>  4
        ]);

        if (empty($posterInfo)) {
            Log::error(['msg' => '没有MO海报']);
            return false;
        }

        // 获取二维码url
        $qrCodeUrl = $this->hcpbQrcodeEtc($userInfo->id, 4);
        if (empty($qrCodeUrl)) {
            return false;
        }

        // 带二维码海报
        $encodedImageURL = str_replace(array('+', '/'), array('-', '_'), base64_encode($qrCodeUrl . '?imageView2/0/w/205/h/205'));
        $shareThumb = preg_replace('# #', '', $posterInfo->poster);
        $url = $shareThumb . '?watermark/1/image/' . $encodedImageURL . '/gravity/SouthEast/dx/40/dy/100';
        $redisKey = sprintf($this->nhcpbRedisKey['hcpb_media_id_msg_poster'], $openid);
        $filename = storage_path($this->sceneStrArr[4]['scene'] . $openid . '.jpg');
        $mediaID = $this->getWxMediaID($openid, $url, $filename, $redisKey);

        if (is_file($filename)) {
            unlink($filename);
        }

        return $mediaID;
    }

    public function hcpbQrcodeEtc($nhcpbUserId, $sceneType)
    {
        $redis = Redis::connection('nhcpb');
        $redisKeyStr = $this->sceneStrArr[$sceneType]['rk'] . '_temp';
        $redisKey = sprintf($this->nhcpbRedisKey[$redisKeyStr], $nhcpbUserId);

        if ($redis->exists($redisKey)) {
           return $redis->get($redisKey);
        }

        // 获得微信带参临时二维码
        $sceneVal = $this->sceneStrArr[$sceneType]['scene'] . $nhcpbUserId;
        $appId = config('app.wxAppId.consumer');
        $accessToken = $this->getWxAccessToken($appId);
        $expSec = 30 * 86400;
        $qrUrl = $this->getWechatQrcodeUrl($accessToken, $sceneVal, true, $expSec);
        if (false === $qrUrl) {
            Log::error(['msg' => '生成二维码失败', 'param' => $nhcpbUserId]);
            return false;
        }

        $filename = storage_path(time() . rand(1000, 9999) . '.jpg');
        $filename = getImg($qrUrl, $filename);
        $logo = base_path('public/101_logo.png');
        $filename = $this->imageWater($filename, $logo, 160, 158);
        $url = $this->uploadImageByGw($filename);
        if (is_file($filename)) {
            unlink($filename);
        }

        if (false === $url) {
            Log::error(['msg' => '上传照片失败', 'param' => $url]);
            return false;
        }

        $redis->set($redisKey, $url, 25 * 86400);
        return $url;
    }
}