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
     * @param  \Illuminate\Contracts\Auth\Factory $auth
     * @return void
     */
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  \Closure $next
     * @param  string|null $guard
     * @return mixed
     */
    public function handle($request, Closure $next, $guard = NULL)
    {
        $yly_wxauth = $request->cookie('yly_auth');
        $requestUrl = urlencode($request->root() . $request->getRequestUri());

        if (strpos($request->userAgent(), 'MicroMessenger') !== FALSE) {

            if (empty($yly_wxauth)) {
                return (new MiddleMpAuthService())->auth($requestUrl);
            }

            $request->ylyAuthUser = (new JWT())->getPayload($yly_wxauth);
        } else {
            $yly_token = $request->header('ylyAuth');
            empty($yly_token) && $yly_token = $request->header('yly_auth');
            empty($yly_token) && $yly_token = $request->header('token');
            empty($yly_token) && $yly_token = $request->cookie('yly_auth');
            empty($yly_token) && $yly_token = $request->cookie('yly_token');

            if ( !empty($yly_token)) {
                $request->ylyAuthUser = (new JWT())->getPayload($yly_token);
            } else {
                return ['code' => 403, 'msg' => '用户未登陆'];
            }
        }

        return $next($request);
    }
}



