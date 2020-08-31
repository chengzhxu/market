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




}
