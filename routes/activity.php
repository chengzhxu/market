<?php

$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //查询布谷花数量
    $router->post('/asset/buguhua/store', 'YlyAssetController@storeBuguhua');
    $router->post('/asset/buguhua/use', 'YlyAssetController@consumptionBuguhua');
    $router->get('/asset/buguhua', 'YlyAssetController@getBuguhua');

});

$router->group(['namespace' =>'\App\Http\Index\V1\Controllers', 'middleware' => ['ylygw'], 'prefix' => '/v1'], function ($router) {

});
