<?php

namespace App\Http\Index\V1\Event;


interface EventInterface
{

    public function start($event, $params);
}
