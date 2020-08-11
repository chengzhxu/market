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
    $router->get('/mobile/dapai/getThisActivity', 'YlydapaiController@getThisActivity');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers\Manager', 'middleware' => ['Ylymanager'], 'prefix' => '/v1'], function ($router) {
    $router->get('/manager/activity', 'ActivityController@index');
});
