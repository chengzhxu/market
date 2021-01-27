<?php

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //查询布谷花数量
    $router->post('/asset/buguhua/store', 'YlyAssetController@storeBuguhua');
    $router->post('/asset/buguhua/use', 'YlyAssetController@consumptionBuguhua');
    $router->get('/asset/buguhua', 'YlyAssetController@getBuguhua');
    $router->post('/asset/coupons/take', 'YlyAssetController@sendCoupons');
    $router->post('/asset/coupons/buguhuaexchange', 'YlyAssetController@buguhuaExchangeCoupons');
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

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Mobile', 'middleware' => ['Ylyweixin'], 'prefix' => '/market/v1'], function ($router) {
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
