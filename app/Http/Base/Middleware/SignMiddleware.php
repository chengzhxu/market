<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:19
 */

namespace App\Http\Base\Middleware;


use App\Http\Index\V1\Services\Common\JWT;
use Closure;
use Illuminate\Contracts\Auth\Factory as Auth;

class SignMiddleware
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
    public function handle($request, Closure $next, $guard = null)
    {
        $jwt = $request->header('yly_auth');
        empty($jwt) && $jwt = $request->header('ylyAuth');
        empty($jwt) && $jwt = $request->cookie('yly_auth');

        if (!empty($jwt)) {
            $request->ylyAuthUser = (new JWT())->getPayload($jwt);
        }

        return $next($request);
    }
}
