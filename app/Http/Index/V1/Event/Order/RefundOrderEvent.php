<?php

namespace App\Http\Index\V1\Event\Order;


use App\Http\Index\V1\Event\BaseEvent;
use App\Http\Index\V1\Models\Market\WyethUsersModel;
use App\Http\Index\V1\Services\NewCustomerService;
use App\Http\Index\V1\Services\YouZanService;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;

class RefundOrderEvent extends BaseEvent
{

    /**
     * 事件的通用执行方法
     *
     * @param $event
     * @param $params
     * @return int[]
     */
    public function start($event, $params)
    {
        //$this->handle($event, $params);

        return ['code' => 200];
    }


    /**
     * 订单事件 包含下单、退单
     *
     * @param array $event
     * @param array $params
     */
    public function handle($event, $params)
    {
        $tid = $params['tid'];

        $orderData = $this->getOrderInfo($tid);
        if (empty($orderData)) return;

        $mobile = $orderData['buyer_info']['buyer_phone'];

        $newCustomerService = new NewCustomerService();
        $wyethUsersModel = new WyethUsersModel();

        $result = $newCustomerService->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) return;

        $isWyethNewCustomer = $result['data']['is_new_customer'];
        // $ylyNewCustomer = $wyethUsersModel->getNewCustomer($mobile);
        $logMessage =  __METHOD__.'#'.__LINE__.', ';
        Log::info($logMessage.'mobile='.$mobile.', isWyethNewCustomer='.$isWyethNewCustomer);

        $wyethUsersModel->updateNewCustomer(['is_lock' => 0], ['mobile' => $mobile]);

        $newCustomerService->syncNewCustomerToYouZan($mobile, $isWyethNewCustomer);
        $newCustomerService->syncNewCustomerToRenRen($mobile, $isWyethNewCustomer);
    }

    /**
     * 根据订单号获取订单信息->判断订单号是否属于新客商品
     *
     * @param $tid
     * @return bool|mixed
     */
    private function getOrderInfo($tid)
    {
        $url = config('yly.youzan.api_url');

        $yzParams = [
            'apiName' => 'youzan.trades.sold.get',
            'apiVersion' => '4.0.1',
            'kdtId' => config('yly.youzan.kdtId'),
            'params' => [
                'tid' => $tid,
            ]
        ];

        $response = ToolsUtil::curlPost($url, $yzParams);
        Log::info('youzan.trades.sold.get: url=' . $url . ', yzParams=' . \GuzzleHttp\json_encode($yzParams, JSON_UNESCAPED_UNICODE) . ', result=' . $response);
        // curl报错
        if (empty($response)) return false;

        // code!=200
        $result = \GuzzleHttp\json_decode($response, true);
        if ($result['code'] != 200) return false;

        // 订单数据不存在
        if (empty($result['data']['full_order_info_list'])) return false;

        $fullOrderInfo = $result['data']['full_order_info_list'][0]['full_order_info'];

        $goodsIds = (new YouZanService())->getNewCustomerGoods();

        if (!in_array($fullOrderInfo['orders'][0]['item_id'], $goodsIds)) {
            return false;
        }

        return $fullOrderInfo;
    }
}
