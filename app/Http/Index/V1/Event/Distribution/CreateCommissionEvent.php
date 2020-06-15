<?php

namespace App\Http\Index\V1\Event\Distribution;


use App\Http\Index\V1\Event\BaseEvent;

class CreateCommissionEvent extends BaseEvent
{
    public function start($event, $params)
    {
        //$this->handle($event, $params);

        return ['code' => 200];
    }
}
