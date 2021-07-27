<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CommissionService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/28 14:13
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;

class OrderPartner
{
    /**
     * 同步下单成功事件到合作方
     *
     * @param $order
     * @return array
     */
    public function syncOrderEvent($order)
    {
        $orderGoods = $order['goods'];
        $mjService = new MjOrderService();
        $miGoods = $mjService->getMjConnectGoods();

        $hasMjGoods = 0;
        foreach ($orderGoods as $goods) {
            if(in_array($goods['id'],$miGoods)){
                $hasMjGoods = 1;
            }
        }

        if($hasMjGoods == 1){
            if($order['orderStatus'] == 1 && $mjService->MjDtcFengkong($order['orderSn'])){
                return $mjService->pushOrder($order['orderSn'],$order);
            }elseif ($order['orderStatus'] == 2){
                return $mjService->pushRefundOrder($order['refundOrder']);
            }
        }

        return ['code' => 200, 'msg' => 'success'];
    }
}