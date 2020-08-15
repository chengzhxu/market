<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:26
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;

class ManagerSignInController extends BaseController
{
    public function create(Request $request)
    {
        $params = $this->validate($request, [
            'title'          => 'required|string|max:255',
            'describe'       => 'string|max:500',
            'start_time'     => 'date',
            'end_time'       => 'date',
            // 规则参数
            'period_time'    => 'required|int',
            'period_type'    => 'int|in:1,2',
            'prize_type'     => 'int|in:1,2,3,4',
            'is_repair_sign' => 'int|in:1,2',
            'rule'           => 'required|string',
        ]);
    }
}
