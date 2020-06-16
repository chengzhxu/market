<?php

namespace App\Http\Index\V1\Event\Distribution;


use App\Http\Index\V1\Event\BaseEvent;
use App\Http\Index\V1\Event\EventInterface;

class CreateCommissionEvent extends BaseEvent implements EventInterface
{

    public function start($event, $params)
    {
        //$this->handle($event, $params);

        return ['code' => 200];
    }

    /**
     * 分销关系 建立
     *
     * @param array $event
     * @param array $params
     * @return bool|mixed
     */
    private function handle($event, $params)
    {

    }
}
