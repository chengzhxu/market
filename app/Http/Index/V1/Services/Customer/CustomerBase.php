<?php
/**
 * User: Sean
 * Date: 2020/7/22
 * Time: 16:58
 */

namespace App\Http\Index\V1\Services\Customer;


use App\Http\Index\V1\Services\RenRenService;
use App\Http\Index\V1\Services\YouZanService;
use Illuminate\Support\Facades\Log;

class CustomerBase
{
    /**
     * 同步商城
     * @param $mobile
     * @param $isNewCustomer
     * @param int $i
     * @return int
     */
    public function notifyShop($mobile, $isNewCustomer, $i = 0)
    {
        $responseYouZanJson = (new YouZanService())->syncNewCustomerToYouZan($mobile, $isNewCustomer);
        $responseRenRenJson = (new RenRenService())->syncNewCustomerToRenRen($mobile, $isNewCustomer);
        $responseYouZan     = json_decode($responseYouZanJson, true);
        $responseRenRen     = json_decode($responseRenRenJson, true);

        if (
            !empty($responseYouZan['code']) &&
            !empty($responseRenRen['code']) &&
            $responseYouZan['code'] == 200 &&
            $responseRenRen['code'] == 200
        ) {
            return 1;
        }

        if ($i < 1) {
            sleep(1);
            $i++;
            return $this->notifyShop($mobile, $isNewCustomer, $i);
        }

        Log::error('通知商城失败', ['mobile' => $mobile, 'YouZan' => $responseYouZan, 'RenRen' => $responseRenRen, 'msg' => '通知商城失败']);
        return 0;
    }
}
