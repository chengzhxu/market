<?php

namespace App\Http\Index\V1\Services;


use App\Http\Index\V1\Models\YlyShopUsersModel;
use App\Utils\ConstantsUtil;
use Illuminate\Support\Facades\Log;

class EventService
{

    public function __construct()
    {

    }

    public function register($params)
    {
        $accountId = 0;
        // 1. 如果同步新客事件
        (new NewCustomerService())->syncNewCustomer($accountId);
    }

    /**
     * 订单事件 包含下单、退单
     *
     * @param $params
     */
    public function orderActive($params)
    {
        $eventType = '';

        $mobile = '15155390732';
        $syncFlag = false;
        $isNewCustomer = 0;

        $logMessage =  __METHOD__.'#'.__LINE__ . ', ';

        $goodsId = $params['goodsId'];
        $youZanService = new YouZanService();
        $renRenService = new RenRenService();

        if ($eventType === 'event_type_youzan') {
            $goodsIds = $youZanService->getNewCustomerGoods();
            if (!in_array($goodsId, $goodsIds)) {
                Log::info($logMessage.'youzan, goodsId='.$goodsId.' not in goods of youzan new customer tag');
                return;
            }
        } elseif ($eventType === 'event_type_renren') {
            $goodsIds = $renRenService->getNewCustomerGoods();
            if (!in_array($goodsId, $goodsIds)) {
                Log::info($logMessage.'renren, goodsId='.$goodsId.' not in goods of youzan new customer tag');
                return;
            }
        } else {
            return;
        }

        $newCustomerService = new NewCustomerService();
        $ylyShopUsersModel = new YlyShopUsersModel();

        $result = $newCustomerService->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) return;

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
            $yZOpenId = $params['yz_open_id'];
            $orderNo = $params['tid'];


            // 2.2 同步老客
            if ($eventType === 'event_type_youzan') {
                $refundStatus = $youZanService->tradeBillCancelOrder($yZOpenId, $orderNo);
            }

            if ($eventType === 'event_type_renren') {
                $refundStatus = $youZanService->tradeBillCancelOrder($yZOpenId, $orderNo);
            }

            if ($refundStatus) {
                $newCustomerService->syncNewCustomerToYouZan($mobile, 0);
                $newCustomerService->syncNewCustomerToRenRen($mobile, 0);
            }
        }
    }

    /**
     * 订单事件 包含下单、退单
     *
     * @param $params
     */
    public function orderRefund($params)
    {
        $mobile = '15155390732';

        $newCustomerService = new NewCustomerService();
        $ylyShopUsersModel = new YlyShopUsersModel();

        $result = $newCustomerService->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) return;

        $isWyethNewCustomer = $result['data']['is_new_customer'];
        // $ylyNewCustomer = $ylyShopUsersModel->getNewCustomer($mobile);
        Log::info( __METHOD__.'#'.__LINE__);
        Log::info('mobile='.$mobile.', isWyethNewCustomer='.$isWyethNewCustomer);


        $ylyShopUsersModel->updateNewCustomer(['is_lock' => 0], ['mobile' => $mobile]);

        $newCustomerService->syncNewCustomerToYouZan($mobile, $isWyethNewCustomer);
        $newCustomerService->syncNewCustomerToRenRen($mobile, $isWyethNewCustomer);
    }
}
