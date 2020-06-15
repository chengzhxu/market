<?php

namespace App\Http\Index\V1\Event\Order;


use App\Http\Index\V1\Event\BaseEvent;
use App\Http\Index\V1\Models\Market\WyethUsersModel;
use App\Http\Index\V1\Services\NewCustomerService;
use App\Http\Index\V1\Services\YouZanService;
use App\Utils\ConstantsUtil;
use Illuminate\Support\Facades\Log;

class CreateOrderEvent extends BaseEvent
{

    /**
     * 事件的通用执行方法
     *
     * @param $event
     * @param $params
     * @return int[]
     */
    public function start($event, $params)
    {
        $this->handle($event, $params);

        return ['code' => 200];
    }


    /**
     * 订单事件 下单
     *
     * @param array $event
     * @param array $params
     * @return bool|mixed
     */
    public function handle($event, $params)
    {

    }
}
