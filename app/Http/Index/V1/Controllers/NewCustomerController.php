<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;

class NewCustomerController extends BaseController
{

    // 同步新客数据
    public function sync()
    {
        dingNotify('医学分报警测试' . 'test');

        return $this->response(['hello' => 'world']);
    }

}
