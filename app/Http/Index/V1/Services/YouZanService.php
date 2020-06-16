<?php

namespace App\Http\Index\V1\Services;


use App\Http\Index\V1\Models\PendingOrderModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class YouZanService
{

    /**
     * 获取惠氏新客的goodsId
     *
     * @return array|false|string[]
     */
    public function getNewCustomerGoods()
    {
        $redis = Redis::connection();
        $cacheKey = 'yly:market:youzan:newcustomer:goods';

        if ($value = $redis->get($cacheKey)) {
           return explode(',', $value);
        }

        $tagAlias = config('yly.youzan.new_customer_goods');
        $url = config('yly.youzan.api_url');

        $yzParams = [
            'apiName' => 'youzan.showcase.render.api.listGoodsByTagAlias',
            'apiVersion' => '1.0.0',
            'kdtId' => config('yly.youzan.kdtId'),
            'params' => [
                'tag_alias' => $tagAlias,
                'page' => 1,
                'page_size' => 100,
            ]
        ];

        $goodsIds = [];
        while(true) {
            $response = ToolsUtil::curlPost($url, $yzParams);
            Log::info('yly-youzan-listGoodsByTagAlias-res: url=' . $url . ', yzParams=' . ToolsUtil::jsonEncode($yzParams) . ', result=' . $response);
            if (empty($response)) break;

            $result = ToolsUtil::jsonDecode($response, true);
            if ($result['code'] != 200) break;

            $list = $result['data']['list'];
            $tempGoodsIds = array_column($list, 'id');
            $goodsIds = array_merge($tempGoodsIds, $goodsIds);

            $hasMore = $result['data']['has_more'];
            if (!$hasMore) {
                break;
            }

            $yzParams['params']['page']++;
        }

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
        $origin = 'yz';

        // 暂时存入退单表
        $pendingRefundOrderModel = new PendingOrderModel();

        $data = [
            'order_sn' => $tid,
            'origin' => $origin
        ];
        return $pendingRefundOrderModel->add($data);

//        $url = config('yly.youzan.api_url');
//
//        $yzParams = [
//            'apiName' => 'youzan.trade.bill.cancel.get',
//            'apiVersion' => '1.0.0',
//            'kdtId' => config('yly.youzan.kdtId'),
//            'params' => [
//                'yz_open_id' => $yzOpenId, // 有赞用户id，用户在有赞的唯一id
//                'tid' => $tid, // 有赞订单号
//            ]
//        ];
//
//        $response = ToolsUtil::curlPost($url, $yzParams);
//        Log::info('yly-youzan-tradeBillCancelOrder-res: url=' . $url . ', yzParams=' . ToolsUtil::jsonEncode($yzParams) . ', result=' . $response);
//
//        $result = jsonDecode($response, true);
//        if ($result['code'] != 200) return null;
//
//        return $result['data']['is_success'];
    }
}
