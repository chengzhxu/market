<?php

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //查询布谷花数量
    $router->post('/asset/buguhua/store', 'YlyAssetController@storeBuguhua');
    $router->post('/asset/buguhua/use', 'YlyAssetController@consumptionBuguhua');
    $router->get('/asset/buguhua', 'YlyAssetController@getBuguhua');
    $router->post('/asset/coupons/take', 'YlyAssetController@sendCoupons');
    $router->post('/asset/coupons/buguhuaexchange', 'YlyAssetController@buguhuaExchangeCoupons');

    // 活动入口
    $router->post('/activity/new/sign_in', 'ActivityController@signIn');
    //查询签约
    $router->post('/asset/balance/contract/status', 'UserBalanceController@contractStatus');
    //签约
    $router->post('/asset/balance/contract', 'UserBalanceController@signContract');
    // 签约成功
    $router->post('/asset/balance/contract/success', 'UserBalanceController@signSuccess');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Mobile', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1'], function ($router) {
    $router->get('/mobile/dapai/index', 'YlydapaiController@index');
    $router->get('/mobile/dapai/mywinres', 'YlydapaiController@myActivityRes');
    $router->get('/mobile/dapai/activitygoods', 'YlydapaiController@getThisActivity');
    $router->post('/mobile/dapai/lottery', 'YlydapaiController@attendLottery');
    $router->get('/mobile/userid', 'YlydapaiController@getUserId');
    $router->get('/mobile/attendlog', 'YlydapaiController@getAttendLog');
    $router->get('/mobile/winning', 'YlydapaiController@getWinningLog');
    $router->get('/mobile/attendinfo', 'YlydapaiController@getAttendInfo');
    $router->get('/mobile/user', 'YlydapaiController@getUserItem');
    $router->get('/mobile/attendusers', 'YlydapaiController@getAttendUsers');
    $router->get('/mobile/winusers', 'YlydapaiController@getWinningUsers');
    $router->get('/mobile/expressinfo', 'YlydapaiController@getExpressInfo');
    $router->get('/mobile/receiveaward', 'YlydapaiController@getCreateOrderUrl');
    $router->get('/mobile/newcustomer/coupon', 'YlyNewCustomerContorller@getCouponInfo');
    $router->get('/mobile/newcustomer/marketsales', 'YlyNewCustomerContorller@kjnewCustomerRedirector');
    $router->post('/mobile/newcustomer/coupon/receive', 'YlyNewCustomerContorller@receiveCoupon');
    $router->get('/mobile/activity/summary', 'YlydapaiController@activitySummary');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Mobile', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1'], function ($router) {
    $router->get('/mobile/app/buguhua', 'YlyappAssetController@getBuguhua');
    $router->post('/mobile/app/buguhua', 'YlyappAssetController@presentBuguhua');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['Ylymanager'], 'prefix' => '/v1'], function ($router) {
    $router->get('/manager/activity', 'ActivityController@index');
    $router->post('/manager/activity/goods', 'ActivityController@createSubActivityGoods');
    $router->post('/manager/activity/goodslist', 'ActivityController@subActivityGoodsItems');
    $router->get('/manager/activity/goods', 'ActivityController@subActivityGoodsItem');
    $router->post('/manager/activity/goods/update', 'ActivityController@updateSubActivityGoods');
    $router->post('/manager/activity/goods/status', 'ActivityController@updateGoodsStatus');
});

/***************活动接口*************************/
$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['MiddleManger'], 'prefix' => '/v1/manager'], function ($router) {

    //活动接口
    $router->get('/adventure', 'AdventureController@activityItems');
    $router->get('/adventure/info', 'AdventureController@activityInfo');
    $router->post('/adventure', 'AdventureController@storeActivity');
    $router->post('/adventure/save/{id}', 'AdventureController@updateActivity');
    //活动商品接口
    $router->get('/adventure/goods', 'AdventureController@activityGoodsItems');
    $router->get('/adventure/goods/list', 'AdventureController@activityGoodsList');
    $router->get('/adventure/goods/info', 'AdventureController@activityGoodsInfo');
    $router->post('/adventure/goods', 'AdventureController@storeActivityGoods');
    $router->post('/adventure/goods/save/{id}', 'AdventureController@updateActivityGoods');
    //基础商品接口
    $router->get('/adventure/storegoods', 'AdventureController@goodsItems');
    $router->get('/adventure/storegoods/info', 'AdventureController@goodsInfo');
    $router->post('/adventure/storegoods', 'AdventureController@storeGoods');
    $router->post('/adventure/storegoods/save/{id}', 'AdventureController@updateGoods');
    //优惠券接口
    $router->get('/adventure/coupon', 'AdventureController@couponItems');
    $router->get('/adventure/coupon/info', 'AdventureController@couponInfo');
    $router->post('/adventure/coupon', 'AdventureController@storeCoupon');
    $router->post('/adventure/coupon/save/{id}', 'AdventureController@updateCoupon');
    //素材接口
    $router->get('/adventure/material', 'AdventureController@materialList');
    $router->get('/adventure/material/info', 'AdventureController@materialInfo');
    $router->post('/adventure/material', 'AdventureController@storeMaterial');
    $router->post('/adventure/material/save', 'AdventureController@updateMaterial');
    //活动日志接口
    $router->get('/adventure/log', 'AdventureController@adventrueLog');
    //添加幸运名单
    $router->post('/adventure/dapai/appointuser', 'AdventureController@appointedLuckUser');

    //合作方商品配置
    $router->get('/goodsgroup', 'MallController@CLWOItems');
    $router->get('/goodsgroup/info', 'MallController@CLWOItem');
    $router->post('/goodsgroup/create', 'MallController@storeCLWO');
    $router->post('/goodsgroup/save', 'MallController@updateCLWO');
    $router->get('/yzgoods', 'MallController@getYZgoods');
    $router->get('/coupon/search', 'MallController@getCouponList');

    //医生邀请医生
    $router->get('/docinvite/list', 'ActivityController@docInviteActivityList');
    $router->get('/docinvite/item', 'ActivityController@docInviteActivityItem');
    $router->post('/docinvite/create', 'ActivityController@createDocInviteActivity');
    $router->post('/docinvite/save', 'ActivityController@saveDocInviteActivity');
    $router->get('/docinvite/logs', 'ActivityController@getDocInviteLos');

    //医生运营活动
    $router->get('/doctor/activity/list', 'DoctorActivityController@getDoctorActivityList');        //活动列表
    $router->get('/doctor/activity/enum', 'DoctorActivityController@getDoctorActivityEnumList');    //活动枚举选择信息
    $router->post('/doctor/activity', 'DoctorActivityController@createDoctorActivity');             //创建活动信息
    $router->get('/doctor/activity/info', 'DoctorActivityController@findDoctorActivityInfo');       //获取指定活动信息
    $router->post('/doctor/activity/edit', 'DoctorActivityController@updateDoctorActivity');        //更新指定活动信息
    $router->post('/doctor/activity/show', 'DoctorActivityController@updateDoctorActivityShow');    //更新指定活动上下架状态
    $router->post('/doctor/activity/event', 'DoctorActivityController@testActivityEvent');          //模拟活动事件触发
    //医生活动中心
    $router->get('/square/doctor/activity/list', 'DoctorActivityController@getSquareDoctorActivityList');     //活动列表
    $router->get('/square/doctor/activity/enum', 'DoctorActivityController@getSquareDoctorActivityEnumList'); //枚举信息
    $router->post('/square/doctor/activity', 'DoctorActivityController@createSquareDoctorActivity'); //创建活动信息
    $router->post('/square/doctor/activity/edit', 'DoctorActivityController@updateSquareDoctorActivity'); //更新活动信息
    $router->get('/square/doctor/activity/info', 'DoctorActivityController@findSquareDoctorActivityInfo'); //获取活动信息
    $router->post('/square/doctor/activity/show', 'DoctorActivityController@updateSquareDoctorActivityShow'); //活动上下架

});

//移动端活动接口
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1/'], function ($router) {

    $router->get('adventure/index', 'AdventureController@index');
    $router->get('adventure/infoentrance', 'AdventureController@activityInfoEntrance');
    $router->get('adventure/info', 'AdventureController@activityInfo');
    $router->get('adventure/userinfo', 'AdventureController@getUserInfo');
    $router->get('adventure/log', 'AdventureController@getAdventrueLog');
    $router->get('adventure/broadcastlog', 'AdventureController@getBroadcastLog');
    $router->get('adventure/goods', 'AdventureController@getGoodsItems');
    //参加活动
    $router->post('adventure/play', 'AdventureController@playing');
    $router->get('adventure/mycouponinfo', 'AdventureController@myCouponInfo');
    //领取奖励
    $router->post('adventure/receiveaward', 'AdventureController@receiveAward');
    //获取活动列表
    $router->get('adventure/list', 'AdventureController@adventureList');
    //我的抽奖码
    $router->get('adventure/dapai/specialno', 'AdventureController@mySpecialno');
    //获取大牌参与的活动
    $router->get('adventure/dapai/attendlog', 'AdventureController@dapaiAttendLog');
    //获取大牌未参加的活动
    $router->get('adventure/dapai/notattendlog', 'AdventureController@dapainotAttendLog');
    //获取滚动弹幕
    $router->get('adventure/barrage', 'AdventureController@getBarrage');
    //大牌首页数据接口
    $router->get('adventure/dapai/index', 'AdventureController@dapaiIndex');
    //大牌活动详情接口
    $router->get('adventure/dapai/item', 'AdventureController@dapaiItem');
    //好友助力接口
    $router->post('adventure/assistance', 'AdventureController@assistance');
    //免费拿接口
    $router->post('adventure/dapai/convertibility', 'AdventureController@dapaiConvertibility');
    //获取分享素材
    $router->get('adventure/sharedata', 'AdventureController@getShareData');

});

//医生邀请医生
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1/'], function ($router) {
    //活动详情接口
    $router->get('/docinvite/activityinfo', 'ActivityController@docInviteItem');
    //邀请记录接口
    $router->get('/docinvite/invitelog', 'ActivityController@docInviteLogs');
    //获取邀请海报接口
    $router->get('/docinvite/sharedata', 'ActivityController@docInviteShareData');
    //保存注册信息接口
    $router->post('/docinvite/appoint', 'ActivityController@docInviteAppoint');
    //获取验证码接口
    $router->get('/verificationcode', 'ActivityController@verificationcode');

    $router->post('/asset/balance/withdraw', 'UserBalanceController@beginWithdraw');

    $router->get('/asset/balance/list', 'UserBalanceController@getBalanceList');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1/api'], function ($router) {
    //提供给JAVA的活动接口
    $router->get('/adventure/info', 'AdventureController@activityInfo');
    $router->get('/adventure/goods', 'AdventureController@getGoodsItems');
    $router->post('/adventure/panicbuying', 'AdventureController@panicBuying');
    $router->get('/docinvite/isshowcode', 'ActivityController@queryIsShowCode');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1/api'], function ($router) {
    //定时开奖
    $router->post('adventure/lottery', 'AdventureController@lottery');
    //拉取钉钉审批流程
    $router->get('/processinstance', 'DingdingToolsController@getProcessinstance');
    //拉取喜宝招募记录
    $router->get('/hipp/invitelog', 'PartnerController@getInviteLog');
    //喜宝佣金发放
    $router->get('/hipp/jifengrant', 'PartnerController@jifenGrant');
    //有赞订单核对
    $router->get('/youzan/orders/check', 'MallController@checkOrders');
});

//医生运营活动
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1/'], function ($router) {
    $router->post('/doctor/activity/reward', 'DoctorActivityController@getReward');                     //领取奖励
    $router->get('/doctor/activity/rewards', 'DoctorActivityController@myRewards');                     //我的奖励

});
//医生运营活动 - 活动详情
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['signAuth'], 'prefix' => '/v1/'], function ($router) {
    $router->get('/doctor/activity/detail', 'DoctorActivityController@findDoctorActivityDetail');       //活动详情
});
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1/'], function ($router) {
    $router->get('/doctor/activity/share/info', 'DoctorActivityController@getActivityShareInfo');       //获取分享内容
});

//医生活动中心
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1/'], function ($router) {
    $router->get('/square/doctor/activity/list', 'DoctorActivityController@getSquareActivityList');       //活动列表
    $router->get('/square/doctor/activity/detail', 'DoctorActivityController@findSquareActivity');        //活动详情

    $router->post('/asset/balance/withdraw/callback', 'UserBalanceController@withdrawNotice');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['MiddleManger'], 'prefix' => '/v1'], function ($router) {
    $router->post('/asset/balance/withdraw/audit', 'UserBalanceController@withDrawAudit');
    $router->get('/asset/balance/withdraw/orders', 'UserBalanceController@withdrawOrders');
    $router->get('/asset/manager/credits/list', 'UserBalanceController@getCreditsList');
    $router->get('/asset/manager/balance/list', 'UserBalanceController@getBalanceList');
    $router->get('/asset/manager/credits/info', 'UserBalanceController@getCreditsInfo');
    $router->post('/asset/balance/withdraw/batchaudit', 'UserBalanceController@withdrawBatchAudit');
});

//辉瑞保险项目 - 小程序
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1/'], function ($router) {
    $router->get('/doctor/pfizer/activity/info', 'DoctorActivityController@findPfizerInsurance');       //活动详情
    $router->get('/doctor/pfizer/activity/overview', 'DoctorActivityController@docPfizerOverview');       //活动参与情况概览
});
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => [], 'prefix' => '/v1/'], function ($router) {
    $router->post('/doctor/pfizer/activity/scan', 'DoctorActivityController@joinPfizerInsurance');      //参与记录

    $router->post('/doctor/pfizer/activity/order/create', 'DoctorActivityController@createPfizerOrder');        //创建投保单
    $router->post('/doctor/pfizer/activity/invoice/upload', 'DoctorActivityController@uploadOrderInvoice');     //上传发票
    $router->post('/doctor/pfizer/activity/invoice/audit', 'DoctorActivityController@auditOrderInvoice');       //审核发票
});

//硅基活动 - 医生端
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1/'], function ($router) {
    $router->get('/doctor/cgm/activity/info', 'CgmController@findCgmActivityInfo');      //活动详情
    $router->get('/doctor/cgm/activity/records', 'CgmController@getCgmActivityRecords');     //参与记录
});
//硅基活动 - 用户端H5
$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => [], 'prefix' => '/v1/'], function ($router) {
    $router->post('/cgm/bind', 'CgmController@bingCgmMember');        //绑定 hcp & consumer
    $router->get('/cgm/task/lists', 'CgmController@getCgmTaskList');     //任务列表
    $router->post('/cgm/task/complete', 'CgmController@completeCgmTask');     //完成任务

    $router->post('/cgm/callback', 'CgmController@callback');     //硅基回调
});
