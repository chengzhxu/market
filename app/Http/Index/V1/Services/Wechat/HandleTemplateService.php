<?php

namespace App\Http\Index\V1\Services\Wechat;

use App\Http\Index\V1\Models\WechatTemplateModel;

class HandleTemplateService
{
    public function getQrsceneDoctor($param, $rule)
    {
        if (empty($param['eventKey']) || strpos($param['eventKey'], '_') === false) {
            return $rule->get_param_function == 'useConfig' ? true : false;
        }

        $scenes = explode('_', $param['eventKey']);
        $wechatTemplateModel = new WechatTemplateModel();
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

}