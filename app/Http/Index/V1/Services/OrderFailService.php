<?php

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\Base;
use App\Http\Index\V1\Models\MarketOrderXuefenFailModel;

class OrderFailService extends Base
{
    public function retryOrder($id)
    {
        $marketOrderXuefenFailModel = new MarketOrderXuefenFailModel();
        $order = $marketOrderXuefenFailModel->getOrder($id);
        if (empty($order)) {
            return 0;
        }

        $url = config("app.ylyJiFen.host");
        $url .= $order->is_add == 1 ? config("app.ylyJiFen.storeRecord") : config("app.ylyJiFen.refundRecord");
        $resJson = httpPostJson($url, $order->content);
        $res = json_decode($resJson, true);

        $updatData = ['retry_times' => $order->retry_times + 1];
        if (empty($res['code']) || $res['code'] != 200) {
            Log::error(['msg' => '重试添加学分失败', 'id' => $id, 'res' => $res]);
        } else {
            $updatData['is_success'] = 1;
        }

        $marketOrderXuefenFailModel->updateData([['id', $order->id]], $updatData);
        return $order->id;
    }
}