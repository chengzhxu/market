<?php
/**
 * 有赞商城服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 16:34
 */

namespace App\Http\Index\V1\Services;


use Illuminate\Support\Facades\Log;

class YouZanService
{
    /**
     * 请求有赞接口
     * @param $apiName
     * @param $params
     * @param string $apiVersion
     * @return array|bool|string
     */
    private function request($apiName, $params, $apiVersion = '4.0.0')
    {
        $url      = config('yly.youzan.api_url');
        $yzParams = [
            'apiName'    => $apiName,
            'apiVersion' => $apiVersion,
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => $params
        ];
        $result   = httpPostJson($url, $yzParams);
        if (empty($result)) {
            return json_encode(['code' => 500, 'msg' => '请求有赞接口错误']);
        }
        Log::debug('YouZanService', ['url' => $url, 'params' => $yzParams, 'result' => $result]);
        return httpPostJson($url, $yzParams);
    }

    /**
     * 同步添加标签
     * @param $mobile
     * @param $tagName
     * @return array|bool|string
     */
    public function syncAddTag($mobile, $tagName)
    {
        return $this->request('youzan.scrm.tag.relation.add', [
            'account_type' => 'Mobile',
            'account_id'   => strval($mobile),
            'tags'         => [
                ['tag_name' => $tagName]
            ]
        ]);
    }

    /**
     * 同步删除标签
     * @param $mobile
     * @param $tagName
     * @return array|bool|string
     */
    public function syncDeleteTag($mobile, $tagName)
    {
        return $this->request('youzan.scrm.tag.relation.delete', [
            'account_type' => 'Mobile',
            'account_id'   => strval($mobile),
            'tags'         => [
                ['tag_name' => $tagName]
            ]
        ]);
    }

    /**
     * 同步添加标签
     * @param $mobile
     * @param $tagName
     * @return array|bool|string
     */
    public function updateTagByFansId($fansId, $isNew)
    {
        $url      = config('yly.youzan.api_url');

        //删除旧标签
        $tagName  = $isNew == 1 ? config('yly.youzan.old_customer_tag') : config('yly.youzan.new_customer_tag');
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.delete',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'fans_id'   => $fansId,
                'tags' => $tagName
            ]
        ];
        $delRes = httpPostJson($url, $yzParams);
        if (empty($delRes['code']) || $delRes['code'] != 200) {
            Log::error(['msg' => '删除有赞标签失败', 'params' => $yzParams, 'result' => $delRes]);
        }

        //添加新标签
        $tagName  = $isNew == 1 ? config('yly.youzan.new_customer_tag') : config('yly.youzan.old_customer_tag');
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.add',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'fans_id'   => $fansId,
                'tags' => $tagName
            ]
        ];
        return httpPostJson($url, $yzParams);
    }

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


    /**
     * 调用有赞接口为用户发放优惠券
     * @param $mobile
     * @param $isNewCustomer
     * @return bool|string
     */
    public function youzanCouponTake($mobile, $couponGroupId)
    {

        $url      = config('yly.youzan.api_url');

        $yzParams = [
            'apiName'    => 'youzan.ump.coupon.take',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'mobile'          => $mobile,
                'coupon_group_id' => $couponGroupId
            ]
        ];

        return httpPostJson($url, $yzParams);
    }


}
