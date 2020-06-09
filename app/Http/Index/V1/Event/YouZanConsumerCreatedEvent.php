<?php

namespace App\Http\Index\V1\Event;


use App\Http\Index\V1\Models\YlyShopUsersModel;
use App\Http\Index\V1\Services\NewCustomerService;
use App\Utils\ConstantsUtil;

class YouZanConsumerCreatedEvent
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
     * 事件处理 用户注册
     *
     * @param array $event
     * @param array $params
     * @return bool|mixed
     */
    public function handle($event, $params)
    {
        $mobile = $params['mobile'];
        $syncFlag = false;

        $newCustomerService = new NewCustomerService();
        $result = $newCustomerService->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) return false;

        $isNewCustomer = $result['data']['is_new_customer'];
        if ($isNewCustomer) {
            $ylyShopUsersModel = (new YlyShopUsersModel());
            // 1.1 获取yly新客老客情况
            $ylyNewCustomer = $ylyShopUsersModel->getNewCustomer($mobile);
            if ( is_null($ylyNewCustomer) ) {
                $newCustomerData = [
                    'phone'        => $mobile,
                    'new_customer' => 1,
                    'is_lock'      => 0,
                    'origin'       => ConstantsUtil::YLYSHOP_ORIGIN_APP,
                    'remark'       => '',
                ];
                $newCustomerId = $ylyShopUsersModel->addNewCustomer($newCustomerData);
                $newCustomerId > 0 && $syncFlag = true;
            } else {
                $isNewCustomer = $ylyNewCustomer->new_customer;
                if ($ylyNewCustomer->is_lock == 1) {
                    return $isNewCustomer;
                }

                $syncFlag = true;
            }
        } else {
            $syncFlag = true;
        }

        if ($syncFlag) {
            $newCustomerService->syncNewCustomerToYouZan($mobile, $isNewCustomer);
            $newCustomerService->syncNewCustomerToRenRen($mobile, $isNewCustomer);
        }

        return $isNewCustomer;
    }
}
