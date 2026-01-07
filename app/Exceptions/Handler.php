<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Laravel\Lumen\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that should not be reported.
     *
     * @var array
     */
    protected $dontReport = [
        AuthorizationException::class,
        HttpException::class,
        ModelNotFoundException::class,
        ValidationException::class,
    ];

    /**
     * Report or log an exception.
     *
     * This is a great spot to send exceptions to Sentry, Bugsnag, etc.
     *
     * @param  \Exception  $exception
     * @return void
     */
    public function report(Exception $exception)
    {
        parent::report($exception);
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Exception  $exception
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function render($request, Exception $e)
    {
        if (true) {
            if (ob_get_contents()) {
                ob_end_clean();
            }

            unset($_SERVER['SERVER_NAME']);

            if (config('app.dingNotify.errorNotify')) {
                $server = isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '';
                $ip     = isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '';

                $content = "系统:" . $server . ',ip:' . $ip . ",error:" . $this->handleMessage($e);
                dingNotify($content);
            }

            // 捕获字段校验异常
            if ($e instanceof ValidationException) {
                $code    = 400;
                $message = $e->getMessage();
                if (method_exists($e, "errors")) {
                    foreach ($e->errors() as $field => $error) {
                        $message = Arr::get($error, '0');
                        break;
                    }
                }
            } else {
                $code    = 500;
                $message = $this->handleMessage($e);
            }

            return response()->json([
                "code" => $code,
                "msg"  => $message,
                "data" => [],
            ]);
        }

        return parent::render($request, $e);
    }

    /**
     * 处理错误返回信息
     *
     * @param  Exception $e 错误信息
     *
     * @return string 错误信息
     *
     * @author qishaobo
     *
     * @since  2018-06-09
     */
    public function handleMessage(Exception $e)
    {
        $message = (string) $e;

        $pos = strpos($message, 'Stack trace:');

        if ($pos > 0) {
            $message = substr($message, 0, $pos);
        }

        return $this->handleCode($message);
    }

    /**
     * 处理字符串编码(gbk->utf8)
     *
     * @param  string $message 字符串
     *
     * @return string 处理后字符串
     *
     * @author qishaobo
     *
     * @since  2018-06-09
     */
    public function handleCode($message)
    {
        $code = mb_detect_encoding($message, ['ASCII', 'UTF-8', 'GB2312', 'GBK', 'BIG5']);

        if ($code == 'EUC-CN') {
            $message = iconv("GBK", "UTF-8", $message);
        }

        return $message;
    }
}
