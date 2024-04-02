<?php

return [
    'customError' => TRUE,
    /*
|--------------------------------------------------------------------------
| Application Name
|--------------------------------------------------------------------------
|
| This value is the name of your application. This value is used when the
| framework needs to place the application's name in a notification or
| any other location as required by the application or its packages.
|
*/

    'name' => env('APP_NAME', 'Lumen'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => env('APP_DEBUG', FALSE),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | your application so that it is used when running Artisan tasks.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. We have gone
    | ahead and set this to a sensible default for you out of the box.
    |
    */

    'timezone' => 'Asia/Shanghai',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by the translation service provider. You are free to set this value
    | to any of the locales which will be supported by the application.
    |
    */

    'locale' => env('APP_LOCALE', 'zn'),

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The fallback locale determines the locale to use when the current one
    | is not available. You may change the value to correspond to any of
    | the language folders that are provided through your application.
    |
    */

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is used by the Illuminate encrypter service and should be set
    | to a random, 32 character string, otherwise these encrypted strings
    | will not be safe. Please do this before deploying an application!
    |
    */

    'key' => env('APP_KEY'),

    'cipher'     => 'AES-256-CBC',
    'dingNotify' => [
        'token'               => env('DING_NOTIFY_TOKEN', '782713905cd96ed1b3d501636e1f39256e749ca988fec10eb3925da8c3510dfa'),
        'errorNotify'         => FALSE,
        'oder_robot_token'    => '39de73afb515d46c8394cb7c92483613ca6dbf98d0e7689c15ea52ca786ea632',
        'yunying_robot_token' => env('YUNYING_ROBOT_TOKEN', '08b83fbc07681072ae29e0ef25f7e56ba6fc37ad3017056488052f89ff89aa30')
    ],

    'pushMsg'          => [
        'host'           => env('ZHONG_TAI.HOST', 'https://t-ylygw.doctopia.com.cn'),
        'outernet_host'  => env('ZHONG_TAI.OUTERNET_HOST', 'https://t-ylygw.doctopia.com.cn'),
        'auth'           => env('ZHONG_TAI.AUTH', 'Ylytk MTAwMzpid2c1dzNrYWs3'),
        'uploadBucket'   => env('ZHONG_TAI.UPLOD_BUCKET', 'ylyoss-dev-app'),
        'uploadType'     => "1",
        'uploadAppType'  => "1",
        'weixinKefu'     => '/yly-wx/v1/wxKeFu/sendWxNotifyMessage',
        'weixinTemplate' => '/yly-wx/v1/wx/sendTemplate',
        'getToken'       => '/yly-wx/v1/wx/getAccesstoken',
        'imMsgCode'      => env('ZHONG_TAI.IM_MSG_CODE', 'SMS_32891121'),
    ],
    'third_server'     => [
        'url_prefix'   => env('THIRD_SERVER.URL_PREFIX', 'http://testwechat.doctopia.com.cn:8066'),
        'temp_msg_url' => '/index/Msgwechat/getSendMsgForTemp',
    ],
    'ylyJiFen'         => [
        'host'      => env('YLYJIFEN.HOST', 'https://t-ylyjifen.doctopia.com.cn/'),
        'keySecret' => [
            'yly_consumer' => env('YLYJIFEN.KEYSECRET.YLY_CONSUMER', '737207BFFF986B451956DB85A7C8D380'),
        ]
    ],
    'token'            => env('APP.TOKEN', 'a3c207BFFF986B451956DB85A7C8D3e0'),
    'scenesCustomer'   => [
        '3_'                => [
            'wechatScene' => 4,
            'activeType'  => '',
            'idPos'       => 1,
        ],
        '5_'                => [
            'wechatScene' => 7, //pc邀请消费者
            'activeType'  => 'activityqrcode',
            'idPos'       => 2,
        ],
        'healtest_'         => [
            'wechatScene' => 4, //医生邀请消费者
            'activeType'  => 'healtest',
            'idPos'       => 1,
        ],
        'wyethmm_'          => [
            'wechatScene' => 4, //医生邀请消费者
            'activeType'  => 'wyethmm',
            'idPos'       => 1,
        ],
        'sgroup_'           => [
            'wechatScene' => 4, //医生邀请消费者
            'activeType'  => 'sgroup',
            'idPos'       => 1,
        ],
        'wyethcounty_'      => [
            'wechatScene' => 4, //医生邀请消费者
            'activeType'  => 'wyethcounty',
            'idPos'       => 1,
        ],
        'qa101'             => [
            'wechatScene' => 8, //壹问答
            'activeType'  => 'qa101',
            'idPos'       => -1,
        ],
        'feed101'           => [
            'wechatScene' => 10, //喂养记录
            'activeType'  => 'feed101',
            'idPos'       => -1,
        ],
        'new_mother_school' => [
            'wechatScene' => 11, //新妈学院
            'activeType'  => 'mother_school',
            'idPos'       => 1,
        ],
        'wyethwplus_'       => [
            'wechatScene' => 4, //医生邀请消费者W+
            'activeType'  => 'wyethwplus',
            'idPos'       => 1,
        ],
        'bwyethwplus_'      => [
            'wechatScene' => 12, //小B邀请消费者W+
            'activeType'  => 'bwyethwplus',
            'idPos'       => 1,
        ],
        'bwyethmo_'         => [
            'wechatScene' => 13, //小B邀请消费者惠氏Mo项目
            'activeType'  => 'bwyethmo',
            'idPos'       => 1,
        ],
        'hcpb_'             => [
            'wechatScene' => 9, //医生邀请消费者
            'activeType'  => 'hcpb_invitation',
            'idPos'       => 1,
        ]
    ],
    'scenesDoctor'     => [
        '1_' => [
            'wechatScene' => 1,
            'activeType'  => '',
            'idPos'       => 1,
        ],
        '5_' => [
            'wechatScene' => 7,
            'activeType'  => 'activityqrcode',
            'idPos'       => 2,
        ],
    ],
    'groupWhiteDoctor' => [
        'doctorid' => '8708'
    ],
    'wyethDTC'         => [
        'tag' => '惠氏新客'
    ],
    'ylygw'            => [
        'appId'     => env('APP_ID', '1100'),
        'appSecret' => env('APP_SECRET', 'PvPOxGIXFQ'),
    ],
    'wxEventPushMsg'   => [
        'consumerSceneFilter' => ['1_', '2_', '3_', '4_', 'cc_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', '5_', 'qa101', 'feed101', 'wyethwplus_', 'bwyethwplus_', 'bwyethmo_', 'hcpb_', 'new_mother_school'],
        'doctorSceneFilter'   => ['1_', '2_', '3_', '4_', 'healtest_', 'active_', 'sgroup_', 'wyethmm_', 'wyethcounty_', '5_'],
        'doctorSceneToValues' => [
            '1_' => 1,
            '5_' => 7
        ],
        'healthSceneArticle'  => [
            '5adacbe5f14040efa603332d44fb288d',
            '21e08f97008f4e2eaf9361e2fd882667',
            'd0e7e1d24aac48499d089884f57529a6'
        ]
    ],
    'wxAppId'          => [
        'consumer'           => env('CONSUMER_WXAPPID', 'wx3974f739033844bc'),
        'nhcpb'              => env('NHCPB_APP_ID', 'wx189d13d8d38451d5'),
        'doctor'             => env('DOCTOR_APP_ID', 'wx47a4a08249ca74da'),
        'consumerOrigin'     => env('CONSUMER_WXAPPID_ORIGIN', 'gh_de592cf2fe6d'),
        'nhcpbOrigin'        => env('NHCPB_APP_ID_ORIGIN', 'gh_984e027b89ca'),
        'doctorOrigin'       => env('DOCTOR_APP_ID_ORIGIN', 'gh_d0060dae2615'),
        'buguyunyu'          => env('BUGUYUNYU_APP_ID', 'wx3974f739033844bc'),
        'doctorOriginName'   => env('DOCTOR_ORIGIN_NAME', '布谷医护工作站'),
        'consumerOriginName' => env('CONSUMER_ORIGIN_NAME', '布谷孕育')
    ],

    'wechatCallbackLog'              => env('WECHAT_CALLBACK_LOG', TRUE),

    //医生运营活动
    'doctorActivityPushLink'         => "zeroe://reactnative?moduleName=taroDemo&bundleName=vaccinesMap&initPath=doctorActivity/pages/activityDetail/index",     //活动极光推送跳转链接
    'doctorActivityPushTemplateCode' => "PS_DOCTOR_ACTIVITY",     //活动极光推送跳转模板Code
    'doctorActivityAppDetailRoute'   => "/vaccine-map/doctorActivity/pages/activityDetail/index",   //APP端活动详情 route

    #布谷健康 clientId
    'buguHealthClientIds'            => [5001, 5002],

    #孕期营养测评
    'questionnaireHttpUrl'           => '/vaccine-map/evaluation/pages/index/index?id=17000',
    'questionnaireImgUrl'            => '',
    'hippQuestionnaireImgUrl'        => 'https://appimg.doctopia.com.cn/ylyoss-app/1/202202/head/67d4d0118b044c19b56cfc157ed5415f.jpeg',
    #孕期体重管理
    'pregnantWeightHttpUrl'          => '/vaccine-map/weightTool/pages/index/index',
    'pregnantWeightImgUrl'           => '',
    'hippPregnantWeightImgUrl'       => 'https://appimg.doctopia.com.cn/ylyoss-app/1/202202/head/f17c221fe99bfc755f9b6e302d7c8b04.jpeg',
    #宝宝成长发育
    'babyGrowthHttpUrl'              => '/vaccine-map/childrenGraw/pages/index',
    'babyGrowthImgUrl'               => '',
    'hippBabyGrowthImgUrl'           => 'https://appimg.doctopia.com.cn/ylyoss-app/1/202202/head/6e444b153ff87ab4eb1ace55cbf946cb.jpeg',
    #宝宝喂养工具
    'babyFeedHttpUrl'                => '/vaccine-map/babyFeed/pages/index/index',
    'babyFeedImgUrl'                 => '',
    'hippBabyFeedImgUrl'             => 'https://appimg.doctopia.com.cn/ylyoss-app/1/202202/head/ed2fcb3048af53d6bba94ced3dd3e5de.jpeg',

    //辉瑞保险项目
    'pfizer_insurance'               => [
        'appid'           => env('PFIZER_INSURANCE_APPID', 'wx4a8eb392236c13a3'),
        'source'          => env('PFIZER_INSURANCE_SOURCE', 'ea03e9698595031b81f0ba62ac74dafe'),
        'jzCardId'        => env('PFIZER_INSURANCE_JZ_CARD_ID', 'HRXM-JBBSHK-20230317'),
        'jzEncryptKey'    => env('PFIZER_INSURANCE_JZ_ENCRYPT_KEY', '101jz_pfizer_insurance'),
        'encryptKey'      => env('PFIZER_INSURANCE_ENCRYPT_KEY', '101jz_pfizer_insurance'),
        'mpPath'          => env('PFIZER_INSURANCE_MP_PATH', 'pages/vaccine2023/index'),
        'ylyDocAccountId' => env('PFIZER_INSURANCE_DOC_ACCOUNT_ID', '1406855800478162946'),
    ],

    //硅基活动
    'cgm_config'                     => [
        'officialAppid'      => env('CGM_OFFICIAL_APPID', 'wxfab41dce363cf682'),     //101公众号appid
        'defaultDoctorId'    => env('CGM_DOCTOR_ID', '1406855800478162946'),     //默认医生ID
        'defaultPcAccountId' => env('CGM_PC_ACCOUNT_ID', '1214457079921319937'),     //默认 PC accountId
        'cgmScoreRandomNum'  => env('CGM_SCORE_RANDOM_NUM', 3.88),                   //预计获得佣金随机数
        'gjAppKey'           => env('CGM_GJ_APPKEY', 'f4z4ck1zqo7bahfh'),        //硅基appKey
        'secret'             => env('CGM_SIGN_SECRET', 'xQ5uG7fY4iX7zT4kS4qA4kN4oL5xW9eD'),      //密钥
        'signSecret'         => env('CGM_SIGN_SECRET', 'wW3yC8wU0lP8dP6u'),      //签名密钥
        'gjHost'             => env('CGM_GJ_HOST', 'https://api-open.sisensing.com'), //硅基请求地址
        'gjSyncUserRoute'    => env('CGM_GJ_SU_ROUTE', ''),                         //硅基同步用户route
        'gjAuthRoute'        => env('CGM_GJ_AUTH_ROUTE', '/open/merchant/token'),   //硅基授权route
        'gjGetDeviceRoute'   => env('CGM_GJ_GET_DEVICE_ROUTE', '/open/device/list/v2'),   //硅基获取设备列表route

        'cgmWithdrawFromMail' => env('CGM_WITHDRAW_FROM_MAIL', 'lemontree_x@163.com'),    //提现申请发出邮件地址
        'cgmWithdrawToMail'   => env('CGM_WITHDRAW_TO_MAIL', 'jiani.ren@doctopia.com.cn'),    //提现申请接收邮件地址
    ],
];
