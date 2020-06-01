<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;

class NewCustomerController extends BaseController
{

    // 同步新客数据
    public function sync()
    {

        $mobile = '15155390732';

        $url =  config('yly.wyeth.url_get_member_info_by_mobile_md5');

        $ts = time();
        $token = config('yly.wyeth.wyeth_token');
        $sig = md5($token . $ts);

        $mobileTelMD5 = wyethMobileMD5($mobile);

        $newMemberData = 'JsonParameter=' . "{\"token\":\"{$token}\",\"ts\":{$ts},\"sig\":\"{$sig}\",\"mobiletel\":\"{$mobileTelMD5}\"}";
        $newMemberRes = curlPost($url, $newMemberData);

        return $this->response($newMemberRes);
    }

}
