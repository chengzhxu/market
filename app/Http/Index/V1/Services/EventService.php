<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Event\RenrenOrderCreatedEvent;
use App\Http\Index\V1\Event\YouZanConsumerCreatedEvent;
use App\Http\Index\V1\Event\YouZanOrderCreatedEvent;
use App\Http\Index\V1\Event\YouZanOrderRefundEvent;
use Illuminate\Support\Facades\Log;

class EventService extends BaseService
{

    public function push($eventArr)
    {
        $classes = [
            // event_type => event class
            // 有赞 用户注册事件
            'SCRM_CUSTOMER_CREATED_EVENT' => YouZanConsumerCreatedEvent::class,

            // 有赞 订单下单事件
            'SCRM_ORDER_CREATED_EVENT'    => YouZanOrderCreatedEvent::class,

            // 有赞 订单退款事件
            'SCRM_ORDER_REFUND_EVENT'     => YouZanOrderRefundEvent::class,

            // 人人 订单下单事件
            'RENREN_ORDER_REFUND_EVENT'     => RenrenOrderCreatedEvent::class,
        ];

        $eventType = $eventArr['event_type'];
        if (!isset($classes[$eventType])) {
            return ['code' => 400, 'msg' => 'event_type=' . $eventType, ' has no event class'];
        }

        $className = $classes[$eventType];

        $eventData = $eventArr['event_data'];
        unset($eventArr['event_data']);

        try {
            $classObj = new \ReflectionClass($className);
            $classInstance = $classObj->newInstance();
            $classMethod = $classObj->getMethod('start');
            return $classMethod->invokeArgs($classInstance, [$eventArr, $eventData]);
        } catch (\ReflectionException $e) {
            $message  = 'event reflection=' . $e->getMessage();
            Log::error($message);
            return ['code' => 500, 'msg' => $message];
        }
    }
}
