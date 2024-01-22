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
                // 取带下划线的header总为空
                empty($yly_wxauth) && $yly_wxauth = $request->header('yly-auth');
                if (empty($yly_wxauth)) {
                    // sfe 没测试环境公众号 走线上公众号授权
                    return (new MiddleMpAuthService(['doc_appId' => 'wx29789b394bafb7ea']))->auth($request->url(), true, true);
                }

                $request->ylyAuthUser = (new JWT())->getPayload($yly_wxauth);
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
