<?php
/**
 * 有赞商城服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 16:34
 */

namespace App\Http\Index\V1\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class YouZanService
{
    private $config;

    public function __construct()
    {
        $this->config = [
            'kdtId' => config('yly.youzan.kdtId'),
            'url'   => config('yly.youzan.api_url')
        ];
    }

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
     * @params $mobile
     * @params $tagName
     * @return array|bool|string
     */
    public function updateTagByFansId($fansId, $isNew)
    {
        $url = config('yly.youzan.api_url');

        //删除旧标签
        $tagName  = $isNew == 1 ? config('yly.youzan.old_customer_tag') : config('yly.youzan.new_customer_tag');
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.delete',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'fans_id' => $fansId,
                'tags'    => $tagName
            ]
        ];
        $delRes   = httpPostJson($url, $yzParams);
        if (empty($delRes)) {
            Log::error(['msg' => '删除有赞标签失败', 'params' => $yzParams, 'result' => $delRes]);
        }
        $delRes = json_decode($delRes, TRUE);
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
                'fans_id' => $fansId,
                'tags'    => $tagName
            ]
        ];

        return httpPostJson($url, $yzParams);
    }

    /**
     * 通过scrmId 添加用户标签
     * @param $params
     * @return bool|string
     */
    public function addTagsByScrmid(array $params)
    {
        $yzParams = [
            'apiName'    => 'youzan.scrm.tag.relation.add',
            'apiVersion' => '4.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => $params
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }


    /**
     * 通过scrmId 删除用户标签
     * @param $params
     * @return bool|string
     */
    public function deleteTagsByScrmid(array $params)
    {
        $yzParams = [
            'apiName'    => 'youzan.scrm.tag.relation.delete',
            'apiVersion' => '4.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => $params
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }

    /**
     * 调用有赞接口为用户发放优惠券
     * @param $params
     * @return bool|string
     */
    public function youzanCouponTake(array $params)
    {
        $url = config('yly.youzan.api_url');

        $yzParams = [
            'apiName'    => 'youzan.ump.coupon.take',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => $params
        ];

        return httpPostJson($url, $yzParams);
    }

    /**
     *
     * 获取买家优惠券详情
     */
    public function youzanUserumpPromocardGet($promocardId)
    {
        $url = config('yly.youzan.api_url');

        $yzParams = [
            'apiName'    => 'youzan.ump.promocard.detail.get',
            'apiVersion' => '3.0.1',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'id' => $promocardId,
            ]
        ];

        return httpPostJson($url, $yzParams);
    }


    //获取买家下单url,暂只支持APP打开
    public function youzanTradeBillGoodUrlGet($goodsId, $num = 1, $orderType = 0)
    {
        $url    = config('yly.youzan.api_url');
        $kdt_id = config('yly.youzan.kdtId');

        $yzParams = [
            'apiName'    => 'youzan.trade.bill.good.url.get',
            'apiVersion' => '3.0.1',
            'kdtId'      => $kdt_id,
            'params'     => [
                'kdt_id'     => $kdt_id,
                'item_id'    => $goodsId,
                'num'        => $num,
                'use_wxpay'  => 1,
                'order_type' => $orderType,
            ]
        ];

        return httpPostJson($url, $yzParams);
    }

    /**
     * 获取订单详情
     *
     */
    public function youzanOrderInfo($order_sn)
    {
        $yzParams = [
            'apiName'    => 'youzan.trade.get',
            'apiVersion' => '4.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'tid' => $order_sn,
            ]
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }


    /**
     * 有赞发货接口
     *
     * @return mixed|string
     */
    public function logisticsConfirm($params)
    {
        $url    = config('yly.youzan.api_url');
        $kdt_id = config('yly.youzan.kdtId');

        $yzParams = [
            'apiName'    => 'youzan.logistics.online.confirm',
            'apiVersion' => '3.0.0',
            'kdtId'      => $kdt_id,
            'params'     => [
                'tid'       => $params['order_sn'],
                'out_stype' => $params['out_stype'],
                'out_sid'   => $params['logistics_no'],
            ]
        ];

        !empty($params['oids']) && $yzParams['params']['oids'] = $params['oids'];

        return httpPostJson($url, $yzParams);
    }

    /**
     * 基于维权ID查询该笔售后单的状态、金额、版本号等详情
     */
    public function getTradeRefund($refund_id)
    {
        $yzParams = [
            'apiName'    => 'youzan.trade.refund.get',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'refund_id' => $refund_id
            ]
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }

    /**
     *  商家同意退款
     */
    public function refundByAdminAgree($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.trade.refund.agree',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'remark'    => $params['remark'],
                'refund_id' => $params['refund_id'],
                'version'   => $params['version'],
            ]
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }

    /**
     *  商家拒绝退款
     */
    public function refundByAdminRefuse($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.trade.refund.refuse',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'remark'    => $params['remark'],
                'refund_id' => $params['refund_id'],
                'version'   => $params['version'],
            ]
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }

    /**
     *  创建有赞客户
     */
    public function youzanCustomerCreate($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.scrm.customer.create',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'mobile' => $params['mobile'],
            ]
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }


    /**
     * 通过fansId添加标签
     * @params $mobile
     * @params $tagName
     * @return array|bool|string
     */
    public function addTagByFansId($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.add',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => $params
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }

    /**
     * 通过fansId添加标签
     * @params $mobile
     * @params $tagName
     * @return array|bool|string
     */
    public function deleteTagByFansId($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.delete',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => $params
        ];

        return httpPostJson($this->config['url'], $yzParams);
    }


    /**
     * 获取优惠券详情
     * @params $mobile
     * @params $tagName
     * @return array|bool|string
     */
    public function youzanCouponDetail($couponId, $useCache = TRUE)
    {
        $cacheKey = 'market:youzanCouponDetail:' . $couponId;
        if (Redis::exists($cacheKey) && $useCache) {
            return json_decode(Redis::get($cacheKey), TRUE);
        }

        $yzParams = [
            'apiName'    => 'youzan.ump.coupon.detail.get',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'id' => $couponId,
            ]
        ];

        $result = httpPostJson($this->config['url'], $yzParams);
        $data   = json_decode($result, TRUE);

        if ( !empty($data) && isset($data['code']) && $data['code'] == 200) {
            Redis::setex($cacheKey, 3600, $result);
        } else {
            return [];
        }

        return $data;
    }

    /**
     * 获取有赞在售商品列表
     * @param $params
     * @return mixed|string
     */
    public function getYouzanGoodsList($params)
    {

        $yzParams = [
            'apiName'    => 'youzan.items.onsale.get',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => $params
        ];

        $result = httpPostJson($this->config['url'], $yzParams);
        $result = json_decode($result, TRUE);

        if (empty($result) || empty($result['data']['items'])) {
            return ['items' => [], 'count' => 0];
        }

        return $result['data'];
    }

    /**
     * 通过商品别名获取有赞商品
     * @param $alias
     * @param bool $useCache
     * @return array|mixed
     */
    public function getGoodsDetailAlias($alias, $useCache = TRUE)
    {
        $cacheKey = 'market:getGoodsDetailAlias:' . $alias;
        if (Redis::exists($cacheKey) && $useCache) {
            return json_decode(Redis::get($cacheKey), TRUE);
        }

        $yzParams = [
            'apiName'    => 'youzan.item.detail.api.Item.alias',
            'apiVersion' => '1.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => ['alias' => $alias]
        ];

        $result = httpPostJson($this->config['url'], $yzParams);
        $data   = json_decode($result, TRUE);

        if ( !empty($data) && isset($data['code']) && $data['code'] == 200) {
            Redis::setex($cacheKey, 7200, $result);
        } else {
            return [];
        }

        return $data;
    }

    /**
     *（分页查询）查询优惠券/码活动列表
     * https://doc.youzanyun.com/detail/API/0/159
     * @param array $params
     * @return array
     */
    public function getCouponList($params)
    {

        $yzParams = [
            'apiName'    => 'youzan.ump.coupon.search',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                "page_no"    => $params['page_no'] ?? 1,
                "group_type" => $params['group_type'] ?? 'PROMOCARD',
                "status"     => $params['status'] ?? '',
                "page_size"  => $params['page_size'] ?? 10,
            ]
        ];

        $result = httpPostJson($this->config['url'], $yzParams);
        $result = json_decode($result, TRUE);

        if (empty($result)) {
            Log::info('YouZanService', ['params' => $yzParams, 'result' => $result]);

            return [];
        }

        return $result['data'];
    }


    /**
     * 有赞订单搜索
     * @param $params
     * @return array
     */
    public function searchOrders($params)
    {
        $yzParams = [
            'apiName'    => 'youzan.trades.sold.get',
            'apiVersion' => '4.0.1',
            'kdtId'      => $this->config['kdtId'],
            'params'     => $params
        ];

        $result = httpPostJson($this->config['url'], $yzParams);
        $result = json_decode($result, TRUE);

        if (empty($result) || $result['code'] != 200) {
            return ['full_order_info_list' => [], 'total_results' => 0];
        }

        return $result['data'];

    }
}
