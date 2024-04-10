<?php

namespace App\Http\Base\Middleware;

use Closure;
use App\Http\Index\V1\Services\Common\JWT;
use App\Http\Index\V1\Services\Common\MiddleMpAuthService;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Http\Request;

class YlyDcotorWxAuth
{
    protected $auth;
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    public function handle(Request $request, Closure $next, $guard = NULL)
    {
        $yly_wxauth = $request->cookie('yly_auth');
        if (strpos($request->userAgent(), 'MicroMessenger') !== FALSE) {
            // 微信下，非企业微信
            if (strpos($request->userAgent(), 'wxwork') === FALSE) {
                empty($yly_wxauth) && $yly_wxauth = $request->header('token');
                if (!empty($yly_wxauth)) {
                    // 可能存在测试和线上的token混淆，根据appid 区分环境
                    $jwt = (new JWT())->getPayload($yly_wxauth);
                    if ((new MiddleMpAuthService())->isSameEnv($jwt, true)) {
                        $request->ylyAuthUser = $jwt;
                    } else {
                        // 重新授权
                        $requestUrl = urlencode(env('APP_URL') . $request->getRequestUri());
                        return (new MiddleMpAuthService())->auth($requestUrl, true, true);
                    }
                } else {
                    $requestUrl = urlencode(env('APP_URL') . $request->getRequestUri());
                    return (new MiddleMpAuthService())->auth($requestUrl, true, true);
                }

            }
        } else {

            $yly_token = $request->header('yly_auth');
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
