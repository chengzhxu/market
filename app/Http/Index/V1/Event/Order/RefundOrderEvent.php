<?php

namespace App\Http\Index\V1\Event\Order;


use App\Http\Index\V1\Event\BaseEvent;

class RefundOrderEvent extends BaseEvent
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
        //$this->handle($event, $params);

        return ['code' => 200];
    }


    /**
     * 订单事件 退单
     *
     * @param array $event
     * @param array $params
     */
    private function handle($event, $params)
    {
    }

}
