<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Event\RenrenOrderCreatedEvent;
use App\Http\Index\V1\Event\YouZanConsumerCreatedEvent;
use App\Http\Index\V1\Event\YouZanOrderCreatedEvent;
use App\Http\Index\V1\Event\YouZanOrderRefundEvent;
use App\Http\Index\V1\Models\Market\CampaignProcessorModel;
use App\Http\Index\V1\Models\Market\EventLogModel;
use Illuminate\Support\Facades\Log;

class EventService extends BaseService
{

    public function push($eventArr)
    {
        $eventType = $eventArr['event_type'];
        $eventData = $eventArr['event_data'];
        unset($eventArr['event_data']);

        $eventUser = $this->getAccount($eventData);
        // 1.事件日志表
        $eventLog = [
            'event_data'   => $eventData,
            'event_type'   => $eventType,
            'event_id'     => $eventArr['event_id'],
            'version'      => $eventArr['version'],
            'event_source' => $eventArr['event_source'],
            'event_time'   => $eventArr['time'],
        ];

        $eventLog = array_merge($eventLog, $eventUser);
        (new EventLogModel())->addLog($eventLog);


        // 2. 事件处理
        $classes = $this->getEventProcessors();
        if (!isset($classes[$eventType])) {
            return $this->response([], 'event_type=' . $eventType, ' has no event class', 3005001);
        }

        $className = $classes[$eventType];

        try {
            $classObj = new \ReflectionClass($className);
            $classInstance = $classObj->newInstance();
            $classMethod = $classObj->getMethod('start');
            $classMethod->invokeArgs($classInstance, [$eventArr, $eventData]);
        } catch (\ReflectionException $e) {
            $message  = 'event reflection=' . $e->getMessage();
            Log::error($message);
            return ['code' => 500, 'msg' => $message];
        }

        // 3. 营销处理
        // 3.1 营销事件参数
        // 3.2
        $campaignProcessors = (new CampaignProcessorModel())->getProcessorsByEventType($eventType);
        $param = []
        $processors = [];
        $namespace = "App\\Http\\Index\\V1\\Services\\Market\\";
        foreach ($campaignProcessors as $value) {
            list($class, $method) = explode(':', $value);
            $param['method'] = $method;
            (new $namespace.$class())->handle($param);
        }

    }

    private function getEventProcessors()
    {
        return [
            // event_type => event class
            // 有赞 用户注册事件
            'SCRM_CUSTOMER_CREATED_EVENT' => YouZanConsumerCreatedEvent::class,

            // 有赞 订单下单事件
            'SCRM_ORDER_CREATED_EVENT'    => YouZanOrderCreatedEvent::class,

            // 有赞 订单退款事件
            'SCRM_ORDER_REFUND_EVENT'     => YouZanOrderRefundEvent::class,

            // 人人 订单下单事件
            'RENREN_ORDER_REFUND_EVENT'   => RenrenOrderCreatedEvent::class,
        ];
    }

    private function getAccount($eventData)
    {
        $data = [];

        isset($eventData['account_id']) && $data['account_id'] = $eventData['account_id'];
        isset($eventData['unionid']) && $data['unionid'] = $eventData['unionid'];
        isset($eventData['openid']) && $data['openid'] = $eventData['openid'];

        return $data;
    }
}
