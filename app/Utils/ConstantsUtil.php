<?php

namespace App\Utils;


class ConstantsUtil
{
    const YLYSHOP_ORIGIN_APP = 'app';
    const YLYSHOP_ORIGIN_WECHAT = 'wechat';

    /** 检验手机号正则 */
    const CHECK_MOBILE = "/^1(?:3\\d|4[4-9]|5[0-35-9]|6[67]|7[013-8]|8\\d|9\\d)\\d{8}$/";
}
