<?php

namespace App\Http\Index\V1\Event;


use App\Http\Index\V1\Services\YouZanService;

class EventCampaign
{
    private $eventType;
    private $eventSource;

    public function __construct($eventType, $eventSource)
    {
        $this->eventType = $eventType;
        $this->eventSource = $eventSource;
    }

    /**
     * 分销关系建立
     *
     * @param  array  $params
     * @return array|bool
     */
    public function createCommission($params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid']) ) {
            return false;
        }

        if ( !isset($params['fromAccountId']) ) {
            return false;
        }

        $data['fromAccountId'] = $params['fromAccountId'];

        isset($params['accountId']) && $data['accountId'] = $params['accountId'];
        isset($params['unionid']) && $data['unionid'] = $params['unionid'];

        if ( isset($params['agentRole']) ) {
            $data['agentRole'] = $params['agentRole'];
        }

        if ( isset($params['sourceCode']) ) {
            $data['sourceCode'] = $params['sourceCode'];
        }

        if ( isset($params['commissionType']) ) {
            $data['commissionType'] = $params['commissionType'];
        }

        if ( isset($params['commissionId']) ) {
            $data['commissionId'] = $params['commissionId'];
        }

        if ( isset($params['commissionTime']) ) {
            $data['commissionTime'] = $params['commissionTime'];
        }

        if ( isset($params['remark']) ) {
            $data['remark'] = $params['remark'];
        }

        return $data;
    }

    /**
     * 注册
     *
     * @param $params
     * @return array|bool
     */
    public function register($params)
    {
        $data = [];

        if (!isset($params['mobile'])) return false;

        $data['mobile'] = $params['mobile'];

        if (isset($params['accountId'])) {
            $data['accountId'] = $params['accountId'];
        }

        if (isset($params['nickname'])) {
            $data['nickname'] = $params['nickname'];
        }

        if (isset($params['origin'])) {
            $data['origin'] = $params['origin'];
        }

        return $data;
    }

    /**
     * 创建订单
     *
     * @param  array  $params
     * @return array|bool
     */
    public function createOrder($params)
    {
        $data = [];

        if (!isset($params['accountId']) && !isset($params['unionid'])) {
            return false;
        }

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        if (!isset($params['full_order_info'])) return false;
        $orderData = $params['full_order_info'];

        if ( !isset($orderData['order_info']['tid']) ) return false;
        if ( !isset($orderData['buyer_info']['buyer_phone']) ) return false;

        $data['ordeSn'] = $orderData['order_info']['tid'];
        $data['mobile'] = $orderData['buyer_info']['buyer_phone'];

        $data['goods'] = [];
        $hasNewGoods = 0;
        $isYouZan = $this->eventSource=== 'XIONGXIAOMAO';
        $goodsIds = [];
        $isYouZan && $goodsIds = (new YouZanService())->getNewCustomerGoods();
        foreach ($orderData['orders'] as $order) {
            $goodsId = $order['itemId'];
            $data['goods'][] = [
                'goodsId'  => $goodsId, //必传
                'tag'      => isset($order['tag']) ? $order['tag'] : '',   //标签
                'group'    => isset($order['group']) ? $order['group'] : '',
                'fenHCP'   => $order['commissionHcp'], //必传
                'fenXiaoB' => $order['commissionXiaob'], //必传
            ];

            if ($hasNewGoods) continue;

            // 有赞
            if ($isYouZan && in_array($goodsId, $goodsIds)) {
                $hasNewGoods = 1;
            }

            // 人人
            if (isset($order['isNewCustomerGoods']) && $order['isNewCustomerGoods']) { //
                $hasNewGoods = 1;
            }
        }

        $data['hasNewGoods'] =  $hasNewGoods;
        $data['payTime'] =  $orderData['orderInfo']['payTime'];

        return $data;
    }

    /**
     * 退款订单
     *
     * @param  array  $params
     * @return array|bool
     */
    public function refundOrder(array $params)
    {
        $data = [];

        if (!isset($params['accountId']) && !isset($params['unionid'])) {
            return false;
        }

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        if (!isset($params['full_order_info'])) return false;
        $orderData = $params['full_order_info'];

        if ( !isset($orderData['order_info']['tid']) ) return false;
        if ( !isset($orderData['buyer_info']['buyer_phone']) ) return false;

        $data['ordeSn'] = $orderData['order_info']['tid'];
        $data['mobile'] = $orderData['buyer_info']['buyer_phone'];

        $hasNewGoods = 0;
        foreach ($orderData['orders'] as $order) {
            $data['goods'][] = [
                'goodsId'  => $order['itemId'], //必传
                'tag'      => isset($order['tag']) ? $order['tag'] : '',   //标签
                'group'    => isset($order['group']) ? $order['group'] : '',
                'fenHCP'   => $order['commissionHcp'], //必传
                'fenXiaoB' => $order['commissionXiaob'], //必传
            ];

            if ($hasNewGoods) continue;
            if (isset($order['isNewCustomerGoods']) && $order['isNewCustomerGoods']) {
                $hasNewGoods = 1;
            }
        }

        $data['hasNewGoods'] =  $hasNewGoods;
        $data['payTime'] =  $orderData['orderInfo']['payTime'];
        $data['chargebackTime'] =  $orderData['refundOrder']['refundTime'];

        return $data;
    }
}
