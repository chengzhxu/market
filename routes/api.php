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
    //微信模板推送
    $router->post('/msg/wechat-template', 'MsgController@wechatTemplate');
    //app推送
    $router->post('/msg/app', 'MsgController@app');
    //微信模板推送app召回
    $router->post('/msg/wechat-template/app-register', 'MsgController@wechatTemplateAppRegister');
    //推送大牌天天抽
    $router->post('/msg/dapai', 'MsgController@dapaiNotince');

    //修改pc佣金
    $router->post('/pc-commission/update', 'PcCommissionController@updateCommission');
});

$router->group(['namespace' =>'\App\Http\Index\V1\Controllers', 'middleware' => ['ylygw'], 'prefix' => '/v1'], function ($router) {
    //事件调用接口
    $router->post('/event/push', 'EventController@push');
});

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'prefix' => '/v1'], function ($router) {
    //微信回调事件
    $router->post('/wechat/callback', 'WechatController@callback');
});
