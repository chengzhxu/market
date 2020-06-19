<?php

return [

    'dingNotify' => [
        'token'       => '782713905cd96ed1b3d501636e1f39256e749ca988fec10eb3925da8c3510dfa',
        'errorNotify' => false
    ],

    // 惠氏接口
    'wyeth' => [
        'url_get_member_info_by_mobile_md5' => env('WYETH.URL', 'http://wcrm-api.woaap.com/CRMService.asmx/GetMemberInfoByMobileMD5'),
        'wyeth_token' => env('WYETH.WYETH_TOKEN', 'svdacuvtJ6Mj'),
    ],

    // 有赞
    'youzan' => [
        // 有赞请求地址
        'api_url' => env('YOUZAN.API_URL', 'https://d-ylygw.doctopia.com.cn/yly-youzan/v1/youzan/apiJson'),

        // 店铺id
        'kdtId' => 43184604,

        // 新客标签
        'new_customer_tag' => '新客',

        // 新客商品分组别名
        'new_customer_goods' => 'x2z3zvyo',
    ],

    // 人人商城
    'renren' => [
        // 新客url
        'api_new_customer_url' => env('RENREN.NEW_CUSTOMER_URL', 'https://888.doctopia.com.cn/app/index.php?i=3&c=entry&m=ewei_shopv2&do=mobile&r=ylywqshopapi.member.syncTags'),

        // 退款订单url
        'api_order_refund_url' => env('RENREN.ORDER_REFUND_URL', 'https://888.doctopia.com.cn/app/index.php?i=3&c=entry&m=ewei_shopv2&do=mobile&r=ylywqshopapi.member.orderRefund'),

    ],
];
