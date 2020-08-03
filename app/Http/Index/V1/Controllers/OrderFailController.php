<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\OrderFailService;

class OrderFailController extends BaseController
{
    public function retryOrder($id)
    {
        $nextId = (new OrderFailService())->retryOrder((int)$id);
        return $this->response(['id' => $nextId]);
    }

}
