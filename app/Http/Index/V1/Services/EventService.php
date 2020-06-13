<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Event\DefaultEvent;
use App\Http\Index\V1\Event\Distribution\CreateCommissionEvent;
use App\Http\Index\V1\Event\EventCampaign;
use App\Http\Index\V1\Event\Order\CreateOrderEvent;
use App\Http\Index\V1\Event\Order\RefundOrderEvent;
use App\Http\Index\V1\Event\RenrenOrderCreatedEvent;
use App\Http\Index\V1\Event\UserCenter\RegisterEvent;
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
            'event_data'     => jsonEncode($eventData),
            'event_type'     => $eventType,
            'event_category' => $eventArr['event_category'],
            'event_id'       => $eventArr['event_id'],
            'event_version'  => $eventArr['event_version'],
            'event_source'   => $eventArr['event_source'],
            'event_time'     => $eventArr['event_time'],
        ];

        $eventLog = array_merge($eventLog, $eventUser);
        (new EventLogModel())->addLog($eventLog);


        // 2. 事件处理
        $eventClasses = $this->getEventProcessors();
        if (!isset($eventClasses[$eventType])) { // 未找到处理器，调用通用处理器
            $eventClassName = DefaultEvent::class;
        } else {
            $eventClassName = $eventClasses[$eventType];
        }

        try {
            $eventObj = new \ReflectionClass($eventClassName);
            $eventInstance = $eventObj->newInstance();
            $eventMethod = $eventObj->getMethod('start');
            $eventMethod->invokeArgs($eventInstance, [$eventArr, $eventData]);
        } catch (\ReflectionException $e) {
            $message  = 'event reflection=' . $e->getMessage();
            Log::error($message);
        }


        // 3. 营销处理
        // 3.1 构建营销处理器参数
        $param = $this->buildCampaignParams($eventType, $eventData);
        if (false === $param) {
            $message = 'campaign param build error';
            Log::error($message);
            return ['code' => 3005203, $message];
        }

        // 3.2 执行营销处理器
        $marketClass = "App\\Http\\Index\\V1\\Services\\MarketService";
        if ( !class_exists($marketClass) ) {
            return ['code' => 3005200, "campaign processor class ['.$marketClass.'] not exist"];
        }

        $marketInstance = new $marketClass;
        if ( method_exists($marketInstance, 'handle') ) {
            return ['code' => 3005201, "campaign processor class method ['.$marketClass.'::handle] not exist"];
        }

        $campaignCodes = (new CampaignProcessorModel())->getCampaignCodesEventType($eventType);
        foreach ($campaignCodes as $campaignCode) {
            $marketInstance->handle($campaignCode, $param);
        }

        return ['code' => 200];
    }

    /**
     * 营销活动参数统一处理
     *
     * @param $eventType
     * @param $eventData
     * @return array
     */
    private function buildCampaignParams($eventType, $eventData)
    {
        $eventType = lineToHump(strtolower($eventType));

        $classObj = new EventCampaign();

        return call_user_func_array(array($classObj, $eventType), [$eventData]);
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

            'CREATE_ORDER' =>  CreateOrderEvent::class,

            'REFUND_ORDER' =>  RefundOrderEvent::class,

            'REGISTER' => RegisterEvent::class,

            'CREATE_COMMISSION' => CreateCommissionEvent::class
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
