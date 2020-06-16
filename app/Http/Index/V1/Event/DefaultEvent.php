<?php

namespace App\Http\Index\V1\Event;


use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;

class DefaultEvent extends BaseEvent implements EventInterface
{

    public function start($event, $params)
    {
        //
        Log::info('进入默认事件处理器, event='.ToolsUtil::jsonEncode($event).', event_data='.ToolsUtil::jsonEncode($params));

        return ['code' => 200];
    }
}
