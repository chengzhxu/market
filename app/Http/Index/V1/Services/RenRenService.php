<?php

namespace App\Http\Index\V1\Services;


use App\Http\Index\V1\Models\RenRenModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class RenRenService
{

    /**
     * 获取惠氏新客的goodsId
     *
     * @return array|false|string[]
     */
    public function getNewCustomerGoods()
    {
        $redis = Redis::connection();
        $cacheKey = 'yly:marketing:renren:newcustomer:goods';

        if ($value = $redis->get($cacheKey)) {
            return explode(',', $value);
        }

        $goodsIds = (new RenRenModel())->getNewCustomerGoods();

        $goodsStr = join(',', $goodsIds);
        $redis->set($cacheKey, $goodsStr);
        $redis->expire($cacheKey, 3600);

        return $goodsIds;
    }

    /**
     * 退单
     *
     * @param $mobile
     * @param $orderSn
     * @return mixed|null
     */
    public function tradeBillCancelOrder($mobile, $orderSn)
    {
        $url = config('yly.renren.api_order_refund_url');

        $rrParams = [
            'order_sn' => $orderSn,
        ];

        $response = ToolsUtil::curlPost($url, $rrParams);
        Log::info('yly-renren-tradeBillCancelOrder-res: url=' . $url . ', yzParams=' . ToolsUtil::jsonEncode($rrParams) . ', result=' . $response);

        $result = ToolsUtil::jsonDecode($response, true);
        if ($result['code'] != 200) return null;

        return $result['data']['is_success'];
    }
}
