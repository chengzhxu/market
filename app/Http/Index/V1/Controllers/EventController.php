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
     * @param  Request  $request
     * @return JsonResponse
     */
    public function push(Request $request)
    {
        // 1. 记录推送事件的参数
        $logMessage = __METHOD__ . '#' . __LINE__;
        // raw参数
        Log::info($logMessage . file_get_contents("php://input"));

        // 2. 解析参数 验证签名
        $eventArr = $request->post();
        if (!isset($eventArr['eventData'])) {
            Log::error('eventData not exist');
            return $this->response([], 'eventData not exist', 3005401);
        }

        $columns = [
            'eventType',
            'eventId',
            'eventVersion',
            'eventCategory',
            'eventTime',
            'eventSource',
            'signature',
        ];

        foreach ($columns as $column) {
            if (!isset($eventArr[$column]) || empty($eventArr[$column])) {
                Log::error($column . ' is empty');
                return $this->response([], $column . ' is empty', 200);
            }
        }

//        $sign = md5(ToolsUtil::jsonEncode($eventArr['event_data']));
//        if ($sign !== $eventArr['signature']) {
//            Log::error('signature error, md5sign=' . $sign);
//            return $this->response([]);
//        }

        $result = (new EventService())->push($eventArr);
        if (is_array($result) && $result['code'] != 200) {
            return $this->response([], $result['msg'], $result['code']);
        }

        return $this->response([]);
    }
}
