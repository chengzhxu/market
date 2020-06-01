<?php

/* @var Router $router */

use Laravel\Lumen\Routing\Router;


$router->group(['namespace' => '\App\Http\Index\V1\Controllers', 'middleware' => ['auth'], 'prefix' => '/v1'], function ($router) {
    //添加用户
    $router->get('/new-customer/sync', 'NewCustomerController@sync');

});
