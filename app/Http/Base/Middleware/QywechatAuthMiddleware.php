<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  QywechatAuthMiddleware.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/21 14:38
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Base\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;
use App\Http\Index\V1\Services\QyWechat\InsiderService;

class QywechatAuthMiddleware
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
        $config    = config('yly.QywechatConfig');
        $corpid    = $request->input('corpid') ?? $config['corpid'];
        $cookieKey = "yly_qywechatauth_" . $corpid;

        $yly_token  = $request->cookie($cookieKey);
        $requestUrl = env('APP_URL') . $request->getRequestUri();

        if (strpos($request->userAgent(), 'MicroMessenger') !== FALSE) {
            if (strpos($request->userAgent(), 'wxwork') !== FALSE) {
                //wxwork 有这个为企业微信 非企业微信走微信
                if (empty($yly_token)) {
                    $config = ['corpid' => $corpid, 'corpsecret' => $config['sfe']['corpsecret']];

                    return (new InsiderService($config))->mobileAuth($requestUrl);
                }

                $request->qyWechatUser = json_decode(decrypt($yly_token));
            }
        } else {
            $yly_token = $request->header($cookieKey);
            empty($yly_token) && $yly_token = $request->cookie($cookieKey);

            if ( !env('APP_DEBUG')) {
                if ( !empty($yly_token)) {
                    $request->qyWechatUser = json_decode(decrypt($yly_token));
                } else {
                    return ['code' => 403, 'msg' => '用户未登陆'];
                }

            } else {
                $user         = new \stdClass();
                $user->mobile = '13052313443';

                $request->qyWechatUser = $user;
            }

        }

        return $next($request);
    }
}

