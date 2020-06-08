<?php

namespace App\Http\Index\V1\Services;


use App\Http\Index\V1\Models\RenRenModel;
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
     * @param $yzOpenId
     * @param $tid
     * @return mixed|null
     */
    public function tradeBillCancelOrder($yzOpenId, $tid)
    {
        $url = config('yly.renren.api_url');

        $rrParams = [
        ];

        $response = curlPost($url, $rrParams);
        Log::info('yly-youzan-tradeBillCancelOrder-res: url=' . $url . ', yzParams=' . jsonEncode($rrParams) . ', result=' . $response);

        $result = jsonDecode($response, true);
        if ($result['code'] != 200) return null;

        return $result['data']['is_success'];
    }
}
