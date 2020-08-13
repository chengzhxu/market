<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Event\DefaultEvent;
use App\Http\Index\V1\Event\Distribution\CreateCommissionEvent;
use App\Http\Index\V1\Event\EventCampaign;
use App\Http\Index\V1\Event\Order\CreateOrderEvent;
use App\Http\Index\V1\Event\Order\RefundOrderEvent;
use App\Http\Index\V1\Event\UserCenter\RegisterEvent;
use App\Http\Index\V1\Models\Market\CampaignProcessorModel;
use App\Http\Index\V1\Models\Market\EventLogModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EventService extends BaseService
{

    public function push($eventArr)
    {
        $eventType = $eventArr['eventType'];
        $eventSource = $eventArr['eventSource'];
        $eventData = $eventArr['eventData'];
        unset($eventArr['eventData']);
        if (!empty($eventData['unionId'])) {
            $eventData['unionid'] = $eventData['unionId'];
        }

        transformToCameKeys($eventData);
        $eventUser = $this->getAccount($eventData);

        // 1.事件日志表
        $eventLog = [
            'event_data'     => ToolsUtil::jsonEncode($eventData),
            'event_type'     => $eventType,
            'event_category' => $eventArr['eventCategory'],
            'event_id'       => $eventArr['eventId'],
            'event_version'  => $eventArr['eventVersion'],
            'event_source'   => $eventArr['eventSource'],
            'event_time'     => $eventArr['eventTime'],
        ];

        $eventLog = array_merge($eventLog, $eventUser);
        (new EventLogModel())->addLog($eventLog);

        // 3. 营销处理
        // 3.1 构建营销处理器参数\
        $campaignCodes = (new CampaignProcessorModel())->getCampaignCodesEventType($eventType);
        if (empty($campaignCodes)) {
            $message = 'event_success, event_type='.$eventType.' has no campaign codes';
            Log::info($message);
            return ['code' => 200, 'msg' => $message];
        }

        $param = $this->buildCampaignParams($eventType, $eventSource, $eventData);
        if (false === $param) {
            $message = 'campaign param build error, eventArr='.ToolsUtil::jsonEncode($eventArr);
            Log::error($message);
            return ['code' => 3005203, 'msg' => $message];
        }

        // 3.2 执行营销处理器
        $marketClass = "App\\Http\\Index\\V1\\Services\\MarketService";
        if ( !class_exists($marketClass) ) {
            return ['code' => 3005200,  'msg' => "campaign processor class ['.$marketClass.'] not exist"];
        }

        $marketInstance = new $marketClass;
        if ( !method_exists($marketInstance, 'handle') ) {
            return ['code' => 3005201,  'msg' => "campaign processor class method [".$marketClass."::handle] not exist"];
        }

        foreach ($campaignCodes as $campaignCode) {
            $marketInstance->handle($campaignCode, $param);
        }

        return ['code' => 200];
    }

    /**
     * 营销活动参数统一处理
     *
     * @param string $eventType
     * @param string $eventSource
     * @param array $eventData
     * @return bool|array
     */
    private function buildCampaignParams($eventType, $eventSource, $eventData)
    {
        $classObj = new EventCampaign($eventType, $eventSource);

        $eventType = Str::camel(Str::lower($eventType));

        if ( !method_exists($classObj, $eventType) ) {
            return $eventData;
        }

        return call_user_func_array(array($classObj, $eventType), [$eventData]);
    }


    private function getAccount($eventData)
    {
        $data = [];

        isset($eventData['accountId']) && $data['account_id'] = $eventData['accountId'];
        isset($eventData['unionid']) && $data['unionid'] = $eventData['unionid'];
        isset($eventData['openid']) && $data['openid'] = $eventData['openid'];

        return $data;
    }
}
