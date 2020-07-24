<?php
/**
 * 有赞商城服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 16:34
 */

namespace App\Http\Index\V1\Services;


class YouZanService
{
    /**
     * 同步新客到有赞商城
     * @param $mobile
     * @param $isNewCustomer
     * @return bool|string
     */
    public function syncNewCustomerToYouZan($mobile, $isNewCustomer)
    {
        $tagName  = config('yly.youzan.new_customer_tag');
        $url      = config('yly.youzan.api_url');
        $apiName  = $isNewCustomer ? 'youzan.scrm.tag.relation.add' : 'youzan.scrm.tag.relation.delete';
        $yzParams = [
            'apiName'    => $apiName,
            'apiVersion' => '4.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'account_type' => 'Mobile',
                'account_id'   => strval($mobile),
                'tags'         => [
                    ['tag_name' => $tagName]
                ]
            ]
        ];
        return httpPostJson($url, $yzParams);
    }
}
