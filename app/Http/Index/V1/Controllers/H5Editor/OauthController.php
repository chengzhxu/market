<?php

namespace App\Http\Index\V1\Controllers\H5Editor;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Http\Request;

class OauthController extends BaseController
{
    public function index(Request $request)
    {
        $params = $this->validate($request, [
            't' => 'required|string',
        ]);

        $res = (new MiddleService())->saberCheckToken($params['t']);

        if ( !$res) {
            return $this->response([], '登陆已经过期，请重新登陆', 401);
        } else {
            return $this->response($res, '', 200);
        }
    }
}
