<?php

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //查询布谷花数量
    $router->post('/asset/buguhua/store', 'YlyAssetController@storeBuguhua');
    $router->post('/asset/buguhua/use', 'YlyAssetController@consumptionBuguhua');
    $router->get('/asset/buguhua', 'YlyAssetController@getBuguhua');
    $router->post('/asset/coupons/take', 'YlyAssetController@sendCoupons');

});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Mobile', 'middleware' => ['Ylyweixin'], 'prefix' => '/v1'], function ($router) {
    $router->get('/mobile/dapai/index', 'YlydapaiController@index');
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
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Mobile', 'middleware' => ['Ylyweixin'], 'prefix' => '/market/v1'], function ($router) {
    $router->get('/mobile/app/buguhua', 'YlyappAssetController@getBuguhua');
    $router->post('/mobile/app/buguhua', 'YlyappAssetController@presentBuguhua');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['Ylymanager'], 'prefix' => '/v1'], function ($router) {
    $router->get('/manager/activity', 'ActivityController@index');
});
