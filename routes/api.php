<?php

$router->get('/', function () use ($router) {
    return [
        'code' => 200,
        'data' => [
            'project' => 'market',
            'php' => PHP_VERSION,
        ]
    ];
});


$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //查询新客
    $router->post('/new-customer/sync/{type}', 'NewCustomerController@sync');
    $router->get('/new-customer/query/member/{mobile}', 'NewCustomerController@queryMember');
    //重新推送订单
    $router->post('/fail/orders/{id}', 'OrderFailController@retryOrder');
});

$router->group(['namespace' =>'\App\Http\Index\V1\Controllers', 'middleware' => ['ylygw'], 'prefix' => '/v1'], function ($router) {
    //事件调用接口
    $router->post('/event/push', 'EventController@push');
    //微信回调事件
    $router->post('/wechat/callback', 'WechatController@callback');
});
