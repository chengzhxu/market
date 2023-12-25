<?php

return [
    // 惠氏接口
    'wyeth' => [
        'url_get_member_info_by_mobile_md5' => env('WYETH.URL', 'http://wcrm-api.woaap.com/CRMService.asmx/GetMemberInfoByMobileMD5'),
        'wyeth_token' => env('WYETH.WYETH_TOKEN', 'svdacuvtJ6Mj'),
    ],

    // 有赞
    'youzan' => [
        // 有赞请求地址
        'api_url' => env('ZHONG_TAI.HOST', 'http://ylygw.internal.101mama.cn') . '/yly-youzan/v1/youzan/apiJson',
        // 店铺id
        'kdtId' => 43184604,
        // 新客标签
        'new_customer_tag' => '惠氏新客',
        'old_customer_tag' => '惠氏老客',
        // 新客商品分组别名
        'new_customer_goods' => 'gpjjcx9b1',
        'new_mj_customer_goods' => '美赞臣新客',
        'home_page' => 'https://shop43376772.youzan.com/v2/showcase/homepage?alias=MEhVSM4uFL'
    ],

    // 人人商城
    'renren' => [
        // 新客url
        'api_new_customer_url' => env('RENREN.HOST', 'https://888.doctopia.com.cn/app/index.php?i=3') . '&c=entry&m=ewei_shopv2&do=mobile&r=ylywqshopapi.member.syncTags',
        // 退款订单url
        'api_order_refund_url' => env('RENREN.HOST', 'https://888.doctopia.com.cn/app/index.php?i=3') . '&c=entry&m=ewei_shopv2&do=mobile&r=ylywqshopapi.member.orderRefund',
    ],

    // 客户服务
    'customer' => [
        'class_path'   => 'App\\Http\\Index\\V1\\Services\\Customer\\',
        'class_suffix' => 'Service',
        'default_type' => 'wyeth', // 默认惠氏
        // 服务类定义规则以type命名
        'type'         => [
            //'wyeth', // 惠氏
            //'Mj',    // 美赞臣
        ],
    ],

    //微信配置
    'wxconfig' => [
        'consumer'        => [
            'appId' => env('CONSUMER_WXAPPID', 'wx3974f739033844bc')
        ],
        'advisoryMini'    => [
            'appId'      => env('ADVISORYMINI_WXAPPID', 'wxe88df2012820d59f'),
            'channel'    => 'WX_APP_CONSULT',
            'page'       => 'pages/doctor/index',
            'title'      => '轻咨询小程序',
            'qrcodeType' => 3,
            'envVersion' => env('MINI_ENVVERSION', 'trial')
        ],
        'vaccinationMini' => [
            'appId'      => env('VACCINATIONMINI_WXAPPID', 'wxa713573e6ef23edb'),
            'channel'    => 'WX_APP_VACCINE',
            'page'       => 'pages/map/index',
            'title'      => '产检疫苗小程序',
            'qrcodeType' => 2,
            'envVersion' => env('MINI_ENVVERSION', 'trial'),
        ],
    ],

    // 消费者断配置
    'consumer' => [
        // 引导注册连接
        'register_url' => env('CONSUMER_REGISTER_URL', 'https://testconsumer.doctopia.com.cn/Mobile/Register/register_step1?type=9&callback='),
        'web_host' => env('CONSUMER_WEB_HOST', 'https://consumer.doctopia.com.cn'),
    ],

    'officetmpapp' => [
        'host' => env('OFFICETMPAPP_HOST', 'https://officetmpapp.doctopia.com.cn'),
    ],

    //美赞臣CRM对接接口地址
    'mjservice' => [
        'registermember' => env('MJ_REGISTER_URL','https://svr.mjnqy.com/MemberHandle/RegisterMember'),
        'checkmember'    => env('MJ_CHECK_URL','https://svr.mjnqy.com/MemberHandle/CheckMemberOrder'),
        'yhhost'         => env('YHSERVICE_HOST','http://meizancheng.mcmore.cn'),
        'app_id'         => env('YHSERVICE_APP_ID',1),
        'app_secret'     => env('YHSERVICE_APP_SECRET','SOILSD44AS2')
    ],

    'doctor' => [
        'web_host' => env('DOCTOR_WEB_HOST', 'https://wechat.doctopia.com.cn'),
    ],

    'addMoneySecret'=>env('ADD_MONEY_SECRET','g*j&Bs2rn04^HpVS'),
    'saberHost'=>env('SABER_HOST','https://t-saber.doctopia.com.cn'),
    'buguXueyuan'=>env('BUGU_XUEYUAN','https://mp.weixin.qq.com/mp/homepage?__biz=MzU5ODU5NzMxMg==&hid=2&sn=ec4485c991e282212246a5e628b85f2c&scene=18n'),

    'DingdingConfig' => [
        'appkey'    => env('DINGDINGCONFIG_APPKEY', 'dinggz15agiorr63fw72'),
        'appsecret' => env('DINGDINGCONFIG_APPSECRET', 'YHGoXlg3y2ocbGf_6GQti6FLlWKR_2DUaMq15sjjAF1mOlKuoG-fffWAuJgBH58w'),
        'process_code_takecredits' => env('PROCESS_CODE_TAKECREDITS','PROC-696F95EA-5001-4BFE-A9B8-2D684226F607'),
        'process_code_deductcredits' => env('PROCESS_CODE_DEDUCTCREDITS','PROC-E4F62628-E4D2-4904-BA29-867CFA492FB9')
    ],

    //喜宝对接配置
    'hipp'=>[
        'base_url'=> env('HIPP_BASE_URL', 'https://staging-ajax.maiscrm.com/5e42602bb3470c22ac7972b5/api/hipp/third'),
        'apikey'=>env('HIPP_APIKEY', '60a32371613b56164d45f204'),
        'apisecret'=>env('HIPP_APISECRET', 'ec12457d2fg6d38')
    ],

    'QywechatConfig' => [
        'corpid' => env('QYWECHAT_CORPID', 'wwe02dbbf9a1a85e70'),
        'sfe'    => [
            'agentid'    => env('SFE_AGENTID', '1000002'),
            'corpsecret' => env('SFE_CORPSECRET', 'HbrQ1YjGF9Gdudmv5_M_zqmDdxxGhvwpqZnsbiHImCU'),
        ],
    ],

    'GongMao' => [
        'host'      => env('GONGMAO_HOST', 'https://openapi-qa.gongmall.com'),
        'appKey'    => env('GONGMAO_APPKEY', 'b7a4468239ce404190839f85cd9c301e'),
        'appSecret' => env('GONGMAO_APPSECRET', 'd1e30f0f0cdbbae95543f62cf3cd1290'),
    ]
];
