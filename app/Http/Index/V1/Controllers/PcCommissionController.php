<?php

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Market\OrderXueFen;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PcCommissionController extends BaseController
{
    public function updateCommission(Request $request)
    {
        $data = $request->post();
        $columns = ['order', 'goods', 'userAccountId', 'userAgentRole'];

        foreach ($columns as $column) {
            if (empty($data[$column])) {
                Log::error(['msg' => $column . ' is empty', 'data' => $data]);
                return $this->response([], $column . ' is empty', 3005900);
            }
        }

        $order = $data['order'];
        $goods = $data['goods'];
        $userAccountId = $data['userAccountId'];
        $agentRole = $data['userAgentRole'];

        $orderXueFen = new OrderXueFen();
        foreach ($goods as $val) {
            $res = $orderXueFen->subtractPcCommission($order, $val);
            if ((int)$res != 1) {
                Log::error(['order' => $order, 'goods' => $val, 'msg' => '扣除pc佣金失败']);
            }
            $orderXueFen->addPcCommission($order, $val, $userAccountId, $agentRole);

        }

        return $this->response([]);
    }
}
