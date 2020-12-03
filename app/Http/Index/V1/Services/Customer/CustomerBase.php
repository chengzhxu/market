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
     * 通知商城
     * @param $mobile
     * @param $isNewCustomer
     * @param int $i
     * @param string $source
     * @return int
     */
    public function notifyShop($mobile, $isNewCustomer, $i = 0, $youzanFansId = '')
    {
        $youZanService = new YouZanService();

        $responseYouZanFansId = ['code' => 200];
        if (!empty($youzanFansId)) {
            $responseYouZanJson = $youZanService->updateTagByFansId($youzanFansId, $isNewCustomer);
            $responseYouZanFansId     = json_decode($responseYouZanJson, true);
        }

        if ($isNewCustomer == 1) {
            // 先删除老客标签
            $youZanService->syncDeleteTag($mobile, config('yly.youzan.old_customer_tag'));
            // 新客添加标签
            $responseYouZanJson = $youZanService->syncAddTag($mobile, config('yly.youzan.new_customer_tag'));
            $responseYouZan     = json_decode($responseYouZanJson, true);
        } else {
            // 老客先删除新客标签，再添加老客标签
            $responseYouZanJson = $youZanService->syncDeleteTag($mobile, config('yly.youzan.new_customer_tag'));
            $responseYouZan     = json_decode($responseYouZanJson, true);
            if (!empty($responseYouZan['code']) && $responseYouZan['code'] == 200) {
                $responseYouZanJson = $youZanService->syncAddTag($mobile, config('yly.youzan.old_customer_tag'));
                $responseYouZan     = json_decode($responseYouZanJson, true);
            }
        }

        $responseRenRenJson = (new RenRenService())->syncNewCustomerToRenRen($mobile, $isNewCustomer);
        $responseRenRen     = json_decode($responseRenRenJson, true);

        if (
            !empty($responseYouZanFansId['code']) &&
            !empty($responseYouZan['code']) &&
            !empty($responseRenRen['code']) &&
            ($responseYouZanFansId['code'] == 200 || $responseYouZanFansId['code'] == 141500201) &&
            $responseYouZan['code'] == 200 &&
            $responseRenRen['code'] == 200
        ) {
            return 1;
        }

        if ($i < 1) {
            sleep(1);
            $i++;
            return $this->notifyShop($mobile, $isNewCustomer, $i, $youzanFansId);
        }

        Log::error(['mobile' => $mobile, 'YouZan' => $responseYouZan, 'RenRen' => $responseRenRen, 'YouZanFansId' => $responseYouZanFansId, 'msg' => '通知商城失败']);
        return 0;
    }

    /**
     * 通知商城 2.0 版本  应有赞收费只更新必须更新的标签
     * @param $mobile
     * @param $isNewCustomer
     * @param int $i
     * @param string $source
     * @return int
     */
    public function notifyShopV2($mobile, $isNewCustomer, $i = 0, $youzanFansId = '',$tagName,$openId = '',$accountId='')
    {
        $youZanService = new YouZanService();

        $responseYouZanFansId = ['code' => 200];
        $responseYouZanFollower = ['code' => 200];
        $responseAccountData = ['code' => 200];
        if (!empty($youzanFansId)) {
            $fansData = ['fans_id' => $youzanFansId, 'tags' => $tagName];
            if($isNewCustomer == 1){
                $responseYouZanJson = $youZanService->addTagByFansId($fansData);
                $responseYouZanFansId     = json_decode($responseYouZanJson, true);
            }else{
                $responseYouZanJson = $youZanService->deleteTagByFansId($fansData);
                $responseYouZanFansId     = json_decode($responseYouZanJson, true);
            }
        }

        if (!empty($openId)) {
            $followerData = ['weixin_openid' => $openId, 'tags' => $tagName];
            if($isNewCustomer == 1){
                $responseYouZanFollower = json_decode($youZanService->addTagByFansId($followerData),true);
            }else{
                $responseYouZanFollower = json_decode($youZanService->deleteTagByFansId($followerData),true);
            }
            Log::info('addTagByFollower', $responseYouZanFollower);
        }

        if ( !empty($accountId)) {
            $accountData = [
                'account_type' => 'OpenUserId',
                'account_id'   => strval($accountId),
                'tags'         => [
                    ['tag_name' => $tagName]
                ]
            ];

            if($isNewCustomer == 1){
                $responseAccountData = json_decode($youZanService->addTagsByScrmid($accountData),true);
            }else{
                $responseAccountData = json_decode($youZanService->deleteTagsByScrmid($accountData),true);
            }
            Log::info('addTagByScrmId', $responseAccountData);
        }


        if ($isNewCustomer == 1) {
            $responseYouZanJson = $youZanService->syncAddTag($mobile,$tagName);
            $responseYouZan     = json_decode($responseYouZanJson, true);
        } else {
            $responseYouZanJson = $youZanService->syncDeleteTag($mobile, $tagName);
            $responseYouZan     = json_decode($responseYouZanJson, true);
        }

        /** 人人商城接口暂未调整，暂时关闭人人商城同步功能
        $responseRenRenJson = (new RenRenService())->syncNewCustomerToRenRen($mobile, $isNewCustomer);
        $responseRenRen     = json_decode($responseRenRenJson, true);
        */

        if (
            !empty($responseYouZanFansId['code']) &&
            !empty($responseYouZan['code']) &&
            ($responseYouZanFansId['code'] == 200 || $responseYouZanFansId['code'] == 141500201) &&
            ($responseYouZanFollower['code'] == 200 || $responseYouZanFollower['code'] == 142400105) &&
            $responseAccountData['code'] == 200 &&
            $responseYouZan['code'] == 200
        ) {
            return 1;
        }

        if ($i < 1) {
            sleep(1);
            $i++;
            return $this->notifyShopV2($mobile, $isNewCustomer, $i, $youzanFansId,$tagName,$openId,$accountId);
        }

        Log::error(['mobile' => $mobile, 'YouZan' => $responseYouZan,'YouZanFansId' => $responseYouZanFansId, 'msg' => '通知商城失败']);
        return 0;
    }
}
