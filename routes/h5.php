<?php

/**
 * H5 相关接口
 * @var Router $router
 * User: Sean
 * Date: 2021/02/23
 * Time: 14:20
 */
use Laravel\Lumen\Routing\Router;

$router->group([
    'namespace'  => '\App\Http\Index\V1\Controllers\H5Editor',
    'prefix'     => '/v1/h5',
    'middleware' => ['MiddleManger']
], function () use ($router) {
    $router->get('/get', 'PageController@getInfo');
    $router->get('/get/list', 'PageController@getList');
    $router->post('/save', 'PageController@save');
    $router->post('/save/tpl', 'PageController@saveTPL');
    $router->post('/save/image', 'ImageController@saveImage');
});

$router->group([
    'namespace'  => '\App\Http\Index\V1\Controllers\H5Editor',
    'prefix'     => '/v1/h5'
], function () use ($router) {
    $router->post('/oauth', 'OauthController@index');

    $router->get('/get/tpl/cate', 'PageController@getTplCate');
    $router->get('/get/tpl/list', 'PageController@getTplList');
    $router->get('/get/tpl/page', 'PageController@getTplPage');

    $router->get('/get/bed/cate', 'ImageController@getCategory');
    $router->get('/get/bed/image', 'ImageController@getImages');
});

$router->group([
    'namespace'  => '\App\Http\Index\V1\Controllers\H5Editor',
    'prefix'     => '/v1/h5',
    'middleware' => ['h5']
], function () use ($router) {
    $router->get('/mobile/get', 'PageController@getInfo');
    $router->post('/save/form', 'PageController@saveForm');
});

/**
 * 后台管理
 */
$router->group([
    'namespace'  => '\App\Http\Index\V1\Controllers\H5Editor',
    'prefix'     => '/v1/h5',
    'middleware' => ['MiddleManger']
], function () use ($router) {
    $router->get('/manager/get/list', 'ManagerController@getPageList');
    $router->post('/manager/remove', 'ManagerController@removePage');
    $router->get('/manager/get/tpl/list', 'ManagerController@getTplPageList');
});
