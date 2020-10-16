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
     * @param $mobile
     * @param $tagName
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
    public function addTagByFansId($fansId, $tagName)
    {
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.add',
            'apiVersion' => '3.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'fans_id' => $fansId,
                'tags'    => $tagName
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
    public function deleteTagByFansId($fansId, $tagName)
    {
        $yzParams = [
            'apiName'    => 'youzan.users.weixin.follower.tags.delete',
            'apiVersion' => '3.0.0',
            'kdtId'      => $this->config['kdtId'],
            'params'     => [
                'fans_id' => $fansId,
                'tags'    => $tagName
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
    public function youzanCouponDetail($couponId)
    {
        $cacheKey = 'market:youzanCouponDetail:' . $couponId;
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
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

        if (!empty($data) && $data['code'] == 200) {
            Redis::setex($cacheKey, 3600, $result);
        }

        return $result;
    }
}
