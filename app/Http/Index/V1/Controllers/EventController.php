<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\EventService;
use App\Http\Index\V1\Services\YouZanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EventController extends BaseController
{
    /**
     * 有赞 人人推送事件
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function push(Request $request)
    {
        Log::info(__METHOD__ . '#' . __LINE__);
        // raw参数
        Log::info(file_get_contents("php://input"));

        // 处理过后的数组
        Log::info($request->post());


        $event = 'register';
        $msg = \GuzzleHttp\json_encode(['a' => 'b']);

        $clsArr = [
            // event => 方法
            'register' => 'register',
            'order'    => 'order',
        ];

        try {
            $cls = new \ReflectionClass(EventService::class);
            $clsInstance = $cls->newInstance();
            $clsMethod = $clsInstance->getMethod($clsArr[$event]);
            $clsMethod->invokeArgs($clsInstance, [$msg]);
        } catch (\ReflectionException $e) {
            Log::info('error ReflectionException');
        }

        return $this->response([]);
    }
}
