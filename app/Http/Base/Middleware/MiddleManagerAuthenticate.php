<?php

namespace App\Http\Base\Middleware;

use App\Utils\ToolsUtil;
use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use App\Http\Index\V1\Services\Common\MiddleService;

class MiddleManagerAuthenticate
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
     * @param \Illuminate\Contracts\Auth\Factory $auth
     * @return void
     */
    public function __construct(Auth $auth)
    {
        $this->auth = $auth;
    }

    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure $next
     * @param string|null $guard
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $token = $request->header('Blade-Auth');

        if ( !env('APP_DEBUG')) {
            if ($token) {
                $res = (new MiddleService())->saberCheckToken($token);

                if ($res == FALSE) {
                    return ToolsUtil::result(401, '登陆已经过期，请重新登陆');
                }
                $request->saberUser = $res;
            } else {
                return ToolsUtil::result(401, 'token不存在');
            }
        } else {
            // 调试
            $request->saberUser = [
                "user_name" => "admin",
                "real_name" => "管理员",
                "user_id"   => "1123598821738675201"
            ];
        }

        return $next($request);
    }
}



