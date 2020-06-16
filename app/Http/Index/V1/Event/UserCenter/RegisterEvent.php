<?php

namespace App\Http\Index\V1\Event\UserCenter;


use App\Http\Index\V1\Event\BaseEvent;
use App\Http\Index\V1\Event\EventInterface;

class RegisterEvent extends BaseEvent implements EventInterface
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

    public function handle($event, $params)
    {
    }
}
