<?php

namespace App\Http\Index\V1\Services\Wechat;

use App\Http\Index\V1\Models\WechatTemplateModel;
use Illuminate\Support\Facades\Redis;

class HandleTemplateParamService
{
    public function useConfig($param)
    {
        return [
            1 => config('app.groupWhiteDoctor.doctorid'),
            2 => ''
        ];
    }

    public function getRelDoctor($param)
    {
        $scenes = explode('_', $param['eventKey']);

        $wechatTemplateModel = new WechatTemplateModel();
        $res                 = $wechatTemplateModel->getFirstData('t_wx_consumer_info', [
            'id' => $scenes[1]
        ], ['rel_doctor_id']);

        return [
            1 => config('app.groupWhiteDoctor.doctorid'),
            2 => !empty($res) ? $res->rel_doctor_id : ''
        ];
    }

    public function hasKeyword($param)
    {
        return [];
    }

    public function noKeyword($param)
    {
        return [];
    }

    public function replaceNhcpb($param)
    {
        return [];
    }

    public function activityParam($param)
    {
        $data = explode("_", $param['eventKey']);

        return [
            1 => !empty($data[2]) ? $data[2] : ''
        ];
    }

    /**
     * 获取健康测评场景值参数，并记录用户行为到数据库
     * @param $param
     * @return array
     */
    public function getcpParam($param)
    {
        list($scenestr, $cpid, $accountId) = explode("_", $param['eventKey']);

        (new WechatTemplateModel())->addData([
            'scene'     => $scenestr,
            'scene_str' => $param['eventKey'],
            'openid'    => $param['openid'],
            'from_str'  => $accountId,
        ], 'market_wechat_scan_log');

        $cacheKey = 'market:getcpParam:posterType' . $cpid;

        if (Redis::exists($cacheKey)) {
            $type = Redis::get($cacheKey);
        } else {
            $poster_type = (new WechatTemplateModel())->getFirstData('outpatients.t_standard_cp', [
                'id' => $cpid
            ], ['poster_type']);
            $type        = !empty($poster_type->poster_type) ? $poster_type->poster_type : 1;
            Redis::setex($cacheKey, 7200, $type);
        }

        if ($type == 1) {

            if (in_array($cpid, [45])) {
                return [
                    'cpid'        => $cpid,
                    'accountId'   => $accountId,
                    'title'       => '快来测测你加老公是不是高质量男性',
                    'description' => '天啦，我家老公居然是言听计从小奶狗',
                    'picUrl'      => 'https://appimg.doctopia.com.cn/ylyoss-app/1/202108/head/bf6bcf2b7971d499cd1d634788d99c9b.jpg',
                ];
            }

            return [
                'cpid'        => $cpid,
                'accountId'   => $accountId,
                'title'       => '刚测了我家宝宝，竟然是齐天大圣！难怪.....',
                'description' => '你家宝宝的终极属性是什么？',
                'picUrl'      => 'https://101file.doctopia.com.cn/image/cp/1001001.jpg',
            ];

        } else {

            return [
                'cpid'        => $cpid,
                'accountId'   => $accountId,
                'title'       => '刚做了个小测试，原来我是中国驰名窝里横！',
                'description' => '快来测一测你是何方神圣吧~',
                'picUrl'      => 'https://101file.doctopia.com.cn/image/cp/1001002.jpg',
            ];
        }
    }


}
