<?php

namespace App\Http\Base\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Support\Facades\Redis;

class YlymanagerAuthenticate
{
    /**
     * The authentication guard factory instance.
     *
     * @var \Illuminate\Contracts\Auth\Factory
     */
    protected $auth;

    /**
     * Create a new middleware instance.
     *
     * @param  \Illuminate\Contracts\Auth\Factory  $auth
     * @return void
     */
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = null)
    {
        $token = $request->header('token');
//        if ($token) {
//            $redis = Redis::connection('ylyadmin');
//            $resData = $redis->get($token);
//
//            if ($resData == false) {
//                return ['code' => '403', 'msg' => '登陆已经过期，请重新登陆'];
//            }
//        } else {
//            return ['code' => '403', 'msg' => 'token不存在'];
//        }

        return $next($request);
    }
}



