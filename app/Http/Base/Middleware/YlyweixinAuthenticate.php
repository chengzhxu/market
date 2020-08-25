<?php

namespace App\Http\Base\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use App\Http\Index\V1\Services\Common\MiddleMpAuthService;
use App\Http\Index\V1\Services\Common\JWT;

class YlyweixinAuthenticate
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
        $yly_wxauth = $request->cookie('yly_auth');
        if (empty($yly_wxauth)) {
            return (new MiddleMpAuthService())->auth($request->fullUrl());
        }else{
            $request->ylyAuthUser = (new JWT())->getPayload($yly_wxauth);
        }

        return $next($request);
    }
}



