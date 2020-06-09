<?php

/* @var Router $router */

use Laravel\Lumen\Routing\Router;


$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    // 新客同步
    $router->post('/new-customer/sync', 'NewCustomerController@sync');

    // 有赞、人人推送事件
    $router->post('/event/push', 'EventController@push');
});
