<?php

namespace App\Http\Index\V1\Services\Wechat;

use App\Http\Index\V1\Models\WechatTemplateModel;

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
        $res = $wechatTemplateModel->getFirstData('t_wx_consumer_info', [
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
    public function getcpParam($param){

        list($scenestr, $cpid, $accountId) = explode("_", $param['eventKey']);

        (new WechatTemplateModel())->addData([
            'scene'     => $scenestr,
            'scene_str' => $param['eventKey'],
            'openid'    => $param['openid'],
            'from_str'  => $accountId,
        ],'market_wechat_scan_log');

        return [
            'cpid'        => $cpid,
            'accountId'   => $accountId,
            'url'         => 'https://www.baidu.com/',
        ];
    }


}
