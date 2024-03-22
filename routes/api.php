<?php

$router->get('/', function () use ($router) {
    return [
        'code' => 200,
        'data' => [
            'project' => 'market',
            'php'     => PHP_VERSION,
        ]
    ];
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    $router->get('/test', 'TestController@index');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    //查询新客
    $router->post('/new-customer/sync/{type}', 'NewCustomerController@sync');
    $router->get('/new-customer/query/member/{mobile}', 'NewCustomerController@queryMember');
    //重新推送订单
    $router->post('/fail/orders/{id}', 'OrderFailController@retryOrder');
    //微信模板推送
    $router->post('/msg/wechat-template', 'MsgController@wechatTemplate');
    //app推送
    $router->post('/msg/app', 'MsgController@app');
    //微信模板推送app召回
    $router->post('/msg/wechat-template/app-register', 'MsgController@wechatTemplateAppRegister');
    //推送大牌天天抽
    $router->post('/msg/dapai', 'MsgController@dapaiNotince');
    $router->post('/msg/dapai/winning', 'MsgController@dapaiWinningNotince');

    //修改pc佣金
    $router->post('/pc-commission/update', 'PcCommissionController@updateCommission');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['MiddleManger'], 'prefix' => '/v1'], function ($router) {
    //获取活动二维码消息模板内容
    $router->get('/wechat/rules/get_temp_content', 'WechatController@getTempContent');
    //获取活动二维码公众号配置
    $router->get('/wechat/rules/get_origin', 'WechatController@getWechatOrigin');
    //添加后台配置活动二维码
    $router->post('/wechat/rules', 'WechatController@addRule');
    //修改后台配置活动二维码
    $router->post('/wechat/rules/update', 'WechatController@updateRule');
    //更新活动二维码状态
    $router->post('/wechat/rules/status/update', 'WechatController@updateRuleStatus');
    //查询活动二维码规则
    $router->get('/wechat/rules/query', 'WechatController@getRules');
    //获取指定活动二维码
    $router->get('/wechat/rules/get_rule_by_id', 'WechatController@getRuleById');
    //获取活动生成的二维码
    $router->get('/wechat/rules/get_qrcode', 'WechatController@createQrcode');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['ylygw'], 'prefix' => '/v1'], function ($router) {
    //事件调用接口
    $router->post('/event/push', 'EventController@push');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    //微信回调事件
    $router->post('/wechat/callback', 'WechatController@callback');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/index'], function ($router) {
    //k8s 健康检测
    $router->get('/health/healthCheck', 'HealthController@healthCheck');
    $router->get('/health/buguXueyuan', 'HealthController@buguXueyuan');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['MiddleManger'], 'prefix' => '/v1/manager'], function ($router) {
    // 添加签到活动
    $router->post('/activity/sign_in', 'ManagerSignInController@create');
    // 编辑签到活动
    $router->put('/activity/sign_in/{id}', 'ManagerSignInController@save');
    // 签到活动列表
    $router->get('/activity/sign_in', 'ManagerSignInController@search');
    // 签到活动详情
    $router->get('/activity/sign_in/{id}', 'ManagerSignInController@detail');

    // 添加来源
    $router->post('/activity/source', 'ManagerSourceController@create');
    // 编辑来源
    $router->put('/activity/source/{id}', 'ManagerSourceController@save');
    // 来源列表
    $router->get('/activity/source', 'ManagerSourceController@search');
    // 来源详情
    $router->get('/activity/source/{id}', 'ManagerSourceController@detail');

    // 添加奖品
    $router->post('/activity/prize', 'ManagerPrizeController@create');
    // 编辑奖品
    $router->post('/activity/prize/save/{id}', 'ManagerPrizeController@save');
    // 奖品列表
    $router->post('/activity/prize/search', 'ManagerPrizeController@search');
    // 奖品详情
    $router->get('/activity/prize/{id}', 'ManagerPrizeController@detail');
    // 奖品库存变更
    $router->post('/activity/prize/stock/change', 'ManagerPrizeController@stockChange');

    // 创建福利限时领
    $router->post('/activity/welfare', 'ManagerWelfareController@create');
    // 编辑福利限时领
    $router->put('/activity/welfare/{id}', 'ManagerWelfareController@save');
    // 福利限时领列表
    $router->get('/activity/welfare', 'ManagerWelfareController@search');
    // 福利限时领详情
    $router->get('/activity/welfare/{id}', 'ManagerWelfareController@detail');
    // 删除福利限时领详情
    $router->delete('/activity/welfare/{id}', 'ManagerWelfareController@delete');

    // 商城三合一
    /* 商品分类标签 */
    $router->get('/mall/tag', 'MallController@tagSearch');
    $router->get('/mall/tag/{id}', 'MallController@tagDetail');
    $router->post('/mall/tag', 'MallController@tagCreate');
    $router->put('/mall/tag/{id}', 'MallController@tagSave');
    $router->get('/tag/category', 'MallController@getTagsCategory');
    $router->post('/mall/tag/category', 'MallController@storeCategory');
    $router->post('/mall/category/save', 'MallController@updateCategory');

    /* 商品列表banner */
    $router->get('/mall/banner', 'MallController@bannerSearch');
    $router->get('/mall/banner/{id}', 'MallController@bannerDetail');
    $router->post('/mall/banner', 'MallController@bannerCreate');
    $router->put('/mall/banner/{id}', 'MallController@bannerSave');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['signAuth'], 'prefix' => '/v1'], function ($router) {
    // 活动入口
    $router->post('/activity/sign_in', 'ActivityController@signIn');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    //查询模板列表
    $router->post('/wechat/msgs', 'WechatController@getMsgList');
    //编辑模板
    $router->post('/wechat/msgs/update', 'WechatController@updateMsg');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['MiddleManger'], 'prefix' => '/v1'], function ($router) {
    $router->post('/manager/commission/blacklist', 'CommissionController@blacklist');
    $router->post('/manager/commission/blacklist/create', 'CommissionController@storeBlacklist');
    $router->post('/manager/commission/blacklist/update', 'CommissionController@updateBlacklist');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //美赞臣新客查询
    $router->post('/new-customer/query/member/mj', 'NewCustomerController@queryMjNewCustomer');
    //美赞臣新客注册
    $router->post('/new-customer/register/member/mj', 'NewCustomerController@registerMjNewCustomer');

    $router->get('/order/logistics/mj', 'MjConnectorController@getMjorderLogistics');
    $router->post('/order/sync/mj', 'MjConnectorController@syncOrder');
    $router->post('/order/sales/refund/mj', 'MjConnectorController@orderRefundAgree');

});

/**
 * 对外商城三合一接口
 */
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1/api'], function ($router) {
    // 标签
    $router->get('/mall/tag', 'Manager\\MallController@getTags');
});

$router->group(['namespace' => '\App\Http\Index\V2\Controllers', 'middleware' => ['auth'], 'prefix' => '/v2/api'], function ($router) {
    // 标签
    $router->get('/mall/tag', 'MallController@getTags');
});

$router->group(['namespace' => '\App\Http\Index\V2\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v2'], function ($router) {
    // 标签
    $router->get('/mall/tag', 'MallController@getTags');
    $router->get('/mall/taglist', 'MallController@getTagsList');
    $router->get('/mall/goods', 'MallController@fxGooosList');
    $router->post('/mall/introducelog', 'MallController@introduceGoodsLog');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylymanager'], 'prefix' => '/v1'], function ($router) {
    $router->post('/manager/query/member/mj', 'NewCustomerController@queryMjNewCustomer');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => [], 'prefix' => '/api'], function ($router) {
    $router->post('/blade-auth/oauth/token', 'MsgController@app');
    $router->get('/qywechat/oauth/callback', 'WechatController@qywechatOauthCallback');
    $router->get('/hipp/participate/status', 'PartnerController@webCheckStatus');
    $router->get('/hcp/campaign/list', 'ActivityController@hcpCampaignList');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['MiddleManger'], 'prefix' => '/v1'], function ($router) {
    /*** 钉钉补学分流程接口 ***/
    $router->get('/processinstance', 'DingdingToolsController@getProcessinstance');
    $router->get('/processinstance/deduct', 'DingdingToolsController@getDeductProcessItems');
    $router->get('/process/list', 'DingdingToolsController@getProcessItems');
    $router->get('/process/item', 'DingdingToolsController@getProcessItem');
    $router->post('/process/send', 'DingdingToolsController@sendCredits');

    /*** 喜宝后台管理 ***/
    $router->get('/mall/partnerqrcode', 'PartnerController@getQrcodeList');
    $router->get('/mall/invitelog', 'PartnerController@getHipplogList');
    $router->post('/mall/hipp/invitecheck', 'PartnerController@inviteLogCheck');
    $router->post('/mall/hipp/qrcodecheck', 'PartnerController@partnerqrcodeCheck');

});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1'], function ($router) {

    //获取喜宝招募海报
    $router->get('/mall/posterurl', 'PartnerController@getQrcodePoster');
    //查询喜宝参与状态
    $router->get('/mall/attendstatus', 'PartnerController@getAttendStatus');
    //获取小程序招募海报
    $router->get('/activity/miniposter', 'ActivityController@getMiniPoster');
    //获取商品分享海报
    $router->get('/activity/goodsposter', 'ActivityController@getGoodsPoster');
    //获取商品分享链接
    $router->get('/mall/sharematerial', 'MallController@getShareMaterial');
    //商城跳板
    $router->get('/mall/skipshoping', 'MallController@skipShoping');

    /*************** 医学检测对接 *************************/
    $router->get('/medical/orders', 'MedicalController@myOrders');
    $router->post('/medical/appoint', 'MedicalController@appoint');
    $router->post('/medical/cancel', 'MedicalController@cancel');
    $router->get('/medical/report', 'MedicalController@report');
    $router->post('/medical/logistics', 'MedicalController@Logistics');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['MiddleManger'], 'prefix' => '/v1/manager'], function ($router) {
    $router->get('/medical/orders', 'MedicalController@orders');
    $router->get('/medical/order/info', 'MedicalController@orderInfo');
    $router->post('/medical/order/save', 'MedicalController@saveOrder');
    $router->post('/medical/cancel', 'MedicalController@cancel');
    $router->get('/medical/report', 'MedicalController@report');

    /*** SFE后台管理 ***/
    $router->get('/sfe/roles', 'SalesEffectiveController@roleList');
    $router->post('/sfe/role', 'SalesEffectiveController@saveRole');
    $router->get('/sfe/role/info', 'SalesEffectiveController@findRole');
    $router->get('/sfe/role/get_role_select', 'SalesEffectiveController@getRoleSelect');

    $router->post('/sfe/credits', 'SalesEffectiveController@creditsSetting');
    $router->get('/sfe/credits/item_info', 'SalesEffectiveController@findItemCredits');
    $router->get('/sfe/credits', 'SalesEffectiveController@creditsList');
    $router->post('/sfe/credits/del', 'SalesEffectiveController@delCreditsItem');

    $router->post('/sfe/team', 'SalesEffectiveController@saveTeam');
    $router->get('/sfe/team/info', 'SalesEffectiveController@findTeam');
    $router->get('/sfe/teams', 'SalesEffectiveController@teamList');
    $router->get('/sfe/team/get_team_select', 'SalesEffectiveController@getTeamSelect');
    $router->post('/sfe/team/set_team_manager', 'SalesEffectiveController@setTeamManager');
    $router->get('/sfe/team/get_team_by_user', 'SalesEffectiveController@getTeamByUser');
    $router->get('/sfe/team/scan_team', 'SalesEffectiveController@scanTeam');
    $router->post('/sfe/team/remove_user', 'SalesEffectiveController@removeUserFromTeam');

    $router->post('/sfe/user', 'SalesEffectiveController@saveUser');
    $router->get('/sfe/user/user_info', 'SalesEffectiveController@findUser');
    $router->get('/sfe/users', 'SalesEffectiveController@userList');
    $router->get('/sfe/user/create_qrcode', 'SalesEffectiveController@createUserQrCode');
    $router->get('/sfe/user/get_distribution_list', 'SalesEffectiveController@getDistributionList');
    $router->post('/sfe/user/update_distribution', 'SalesEffectiveController@updateDistribution');
    $router->get('/sfe/user/get_user_select', 'SalesEffectiveController@getUserSelect');
    $router->post('/sfe/user/update_user_status', 'SalesEffectiveController@updateUserStatus');
    $router->get('/sfe/user/get_visiting_list', 'SalesEffectiveController@getVisitingList');
    $router->get('/sfe/recruit/log', 'SalesEffectiveController@getRecruitLog');
    $router->post('/sfe/recruits', 'SalesEffectiveController@createRecruit');
    $router->post('/sfe/distribution', 'SalesEffectiveController@createDistribution');
    $router->get('/sfe/correlation/log', 'SalesEffectiveController@correlationLog');
    $router->get('/sfe/correlation/item', 'SalesEffectiveController@findCorrelation');

});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['YlyDocWx','qywechatAuth'], 'prefix' => '/v1'], function ($router) {

    $router->get('/sfe/index', 'SalesEffectiveController@index');
    $router->get('/sfe/mychp', 'SalesEffectiveController@mychp');
    $router->get('/sfe/mymysalary', 'SalesEffectiveController@mysalary');
    $router->get('/sfe/credits', 'SalesEffectiveController@myReward');
    $router->get('/sfe/credits/list', 'SalesEffectiveController@myRewardLog');
    $router->get('/sfe/credits/stat', 'SalesEffectiveController@getRewardStat');
    $router->get('/sfe/team/retinue', 'SalesEffectiveController@getRetinue');
    $router->get('/sfe/team/rewardsetting', 'SalesEffectiveController@getRewardSetting');

    $router->get('/sfe/user/get_my_hcp_counts', 'SalesEffectiveController@myHcpCounts');
    $router->get('/sfe/user/get_my_hcp', 'SalesEffectiveController@myHcpList');
    $router->get('/sfe/user/get_my_team', 'SalesEffectiveController@myTeam');
    $router->post('/sfe/user/set_team_reward', 'SalesEffectiveController@setTeamReward');
    $router->get('/sfe/user', 'SalesEffectiveController@userInfo');
    $router->get('/sfe/user/my_visit_qrcode', 'SalesEffectiveController@myVisitQrcode');
    $router->get('/sfe/user/my_recruit_code', 'SalesEffectiveController@myRecruitCode');
    $router->get('/sfe/user/refresh_visit_qrcode', 'SalesEffectiveController@refreshMyVisitQrcode');
    $router->get('/sfe/user/miniPoster', 'SalesEffectiveController@getMiniPoster');

    $router->get('/sfe/cgm/data/overview', 'SalesEffectiveController@cgmDataOverView');
    $router->get('/sfe/cgm/data/list', 'SalesEffectiveController@cgmDataList');
    $router->get('/sfe/cgm/team/data/list', 'SalesEffectiveController@myTeamDataList');
    $router->post('/sfe/cgm/withdraw', 'SalesEffectiveController@withdraw');   //提现申请

});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //检查SFE维护关系
    $router->post('/sfe/user/checkdistribution', 'SalesEffectiveController@checkHcpDistribution');
    //查询某个邀请码是否有效
    $router->get('/sfe/recruitcode/check', 'SalesEffectiveController@checkUserRecruitCode');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['signAuth'], 'prefix' => '/v1'], function ($router) {
    // SFE - 扫码创建与 HCP 的维护关系
    $router->get('/sfe/user/scan_qrcode', 'SalesEffectiveController@scanResult');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    //临时访客记录
    $router->post('/user/temporary/visit', 'MallController@visitNotice');
});

//检查活动医生资格 - 辉瑞三期&赛诺菲
$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'prefix' => '/v1/vaccine'], function ($router) {
    $router->get('/activity/doc/identity', 'SalesEffectiveController@checkDocVaccineIdentity');
});
