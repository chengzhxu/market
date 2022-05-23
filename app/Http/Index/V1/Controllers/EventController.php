<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EventController extends BaseController
{
    /**
     * 有赞 人人推送事件
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function push(Request $request)
    {
        $eventArr = $request->post();
        $columns  = ['eventData', 'eventType', 'eventId', 'eventVersion', 'eventCategory', 'eventTime', 'eventSource'];

        foreach ($columns as $column) {
            if (empty($eventArr[$column])) {
                Log::error(['msg' => $column . ' is empty', 'data' => $eventArr]);

                return $this->response([], $column . ' is empty', 3005900);
            }
        }

//        $sign = md5(ToolsUtil::jsonEncode($eventArr['event_data']));
//        if ($sign !== $eventArr['signature']) {
//            Log::error('signature error, md5sign=' . $sign);
//            return $this->response([]);
//        }

        $result = (new EventService())->push($eventArr);
//        if (!empty($result['code']) && $result['code'] != 200) {
//            return $this->response([], $result['msg'], $result['code']);
//        }
        Log::info('eventPush', [$eventArr, $result]);

        if ( !empty($result['data']) && !empty($result['code'])) {
            $msg = !empty($result['msg']) ? $result['msg'] : '';

            return $this->response($result['data'], $msg, $result['code']);
        }

        return $this->response([]);
    }
}
