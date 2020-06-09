<?php

namespace App\Http\Index\V1\Event;


use App\Http\Index\V1\Models\YlyShopUsersModel;
use App\Http\Index\V1\Services\NewCustomerService;
use App\Http\Index\V1\Services\YouZanService;
use App\Utils\ConstantsUtil;
use Illuminate\Support\Facades\Log;

class YouZanOrderCreatedEvent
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
        $this->handle($event, $params);

        return ['code' => 200];
    }


    /**
     * 订单事件 下单
     *
     * @param array $event
     * @param array $params
     * @return bool|mixed
     */
    public function handle($event, $params)
    {
        $orderData = $params['full_order_info'];
        $mobile =  $orderData['buyer_info']['buyer_phone'];
        $goodsId = $orderData['full_order_info']['orders'][0]['item_id'];

        $syncFlag = false;
        $logMessage =  __METHOD__.'#'.__LINE__ . ', ';

        $youZanService = new YouZanService();
        $goodsIds = $youZanService->getNewCustomerGoods();
        if (!in_array($goodsId, $goodsIds)) {
            $logMessage .= 'youzan, goodsId='.$goodsId.' not in goods of youzan new customer tag';
            Log::error($logMessage);
            return ['code' => 500, 'msg' => $logMessage];
        }

        $newCustomerService = new NewCustomerService();
        $ylyShopUsersModel = new YlyShopUsersModel();

        $result = $newCustomerService->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) return $result;

        $isWyethNewCustomer = $result['data']['is_new_customer'];
        Log::info($logMessage.'mobile='.$mobile.', isWyethNewCustomer='.$isWyethNewCustomer);

        if ($isWyethNewCustomer) { // 惠氏新客
            // 1.1 获取yly新客老客情况
            $ylyNewCustomer = $ylyShopUsersModel->getNewCustomer($mobile);

            // 1,2 下单事件 置为老客
            // 1.2.1 yly新客记录不存在
            if ( is_null($ylyNewCustomer) ) {
                $newCustomerData = [
                    'phone'        => $mobile,
                    'new_customer' => 2,
                    'is_lock'      => 1,
                    'origin'       => ConstantsUtil::YLYSHOP_ORIGIN_APP,
                    'remark'       => '',
                ];
                $newCustomerId = $ylyShopUsersModel->addNewCustomer($newCustomerData);
                $newCustomerId > 0 && $syncFlag = true;

            } elseif ( $ylyNewCustomer->new_customer == 1 ) { // 新客
                // 1.2.2 yly新客
                $newCustomerData = [
                    'new_customer' => 2,
                    'is_lock'      => 1,
                ];

                $updateAffected = $ylyShopUsersModel->updateNewCustomer($newCustomerData, ['phone' => $mobile]);
                $updateAffected && $syncFlag = true;
            } elseif ( $ylyNewCustomer->new_customer == 2 ) {  // 老客
                // 1.2.2 yly老客
                $syncFlag = true;
            }

            if ($syncFlag) {
                $newCustomerService->syncNewCustomerToYouZan($mobile, 0);
                $newCustomerService->syncNewCustomerToRenRen($mobile, 0);
            }

        } else  { // 惠氏老客
            // 2.1 退单接口
            $yZOpenId = $orderData['buyer_info']['yz_open_id'];
            $orderNo = $orderData['order_info']['tid'];

            $refundStatus = $youZanService->tradeBillCancelOrder($yZOpenId, $orderNo);
            if ($refundStatus) {
                $newCustomerService->syncNewCustomerToYouZan($mobile, 0);
                $newCustomerService->syncNewCustomerToRenRen($mobile, 0);
            }
        }
    }
}
