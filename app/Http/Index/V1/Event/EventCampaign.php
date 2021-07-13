<?php

namespace App\Http\Index\V1\Event;

use App\Http\Index\V1\Services\Market\MjOrderService;
use Ylyphp\Middle\Log;

class EventCampaign
{
    private $eventType;
    private $eventSource;

    public function __construct($eventType, $eventSource)
    {
        $this->eventType   = $eventType;
        $this->eventSource = $eventSource;
    }

    /**
     * 分销关系建立
     *
     * @param  array $params
     * @return array|bool
     */
    public function createCommission($params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid'])) {
            return FALSE;
        }

        if ( !isset($params['fromAccountId'])) {
            return FALSE;
        }

        $fields = ['fromAccountId', 'accountId', 'unionid', 'agentRole', 'sourceCode', 'commissionType', 'commissionShop', 'commissionId', 'commissionTime', 'remark'];
        $data   = [];
        foreach ($fields as $field) {
            if (isset($params[$field])) {
                $data[$field] = $params[$field];
            }
        }

        return $data;
    }

    /**
     * 注册
     *
     * @param $params
     * @return array|bool
     */
    public function addUser($params)
    {
        $data = [];

        if ( !isset($params['mobile'])) return FALSE;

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
     * @param  array $params
     * @return array|bool
     */
    public function createOrder($params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid'])) {
            return FALSE;
        }

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        if ( !isset($params['fullOrderInfo'])) return FALSE;
        $orderData = $params['fullOrderInfo'];

        if ( !isset($orderData['orderInfo']['tid'])) return FALSE;
        $data['orderStatus'] = 1;
        $data['ordeSn']      = $orderData['orderInfo']['tid'];
        $data['mobile']      = !empty($orderData['buyerInfo']['buyerPhone']) ? $orderData['buyerInfo']['buyerPhone'] : '';
        $data['fansId']      = !empty($orderData['buyerInfo']['fansId']) ? $orderData['buyerInfo']['fansId'] : '';
        $data['payment']     = $orderData['payInfo']['payment'];
        $data['sourceCode']  = $this->eventSource;

        if (isset($orderData['sourceInfo']['source']['platform'])) {
            $data['platform'] = $orderData['sourceInfo']['source']['platform'];
        }

        $mjNewCustomerGoods = (new MjOrderService())->getNewCustomerGoods();
        $data['goods']      = [];
        $hasWyethNewGoods   = 0;
        $hasMjNewGoods      = 0;
        foreach ($orderData['orders'] as $order) {
            $goodsId = $order['itemId'];
            $goods   = [
                'id'               => $goodsId, //必传
                'oid'              => $order['oid'], //必传
                'num'              => $order['num'], //必传
                'tag'              => !empty($order['purchaseRightList']['umpTagsText']) ? $order['purchaseRightList']['umpTagsText'] : [],   //标签
                'group'            => !empty($order['itemGroups']['groupName']) ? $order['itemGroups']['groupName'] : [],
                'fenHCP'           => isset($order['hcpCredit']) ? $order['hcpCredit'] : 0, //必传
                'fenXiaoB'         => isset($order['xiaoBCredit']) ? $order['xiaoBCredit'] : 0, //必传
                'pcmoneyRatio'     => isset($order['pcmoneyRatio']) ? $order['pcmoneyRatio'] : 0,
                'pcmoneyAmount'    => isset($order['pcmoneyAmount']) ? $order['pcmoneyAmount'] : 0,
                'proPcmoneyRatio'  => isset($order['proPcmoneyRatio']) ? $order['proPcmoneyRatio'] : 0,
                'proPcmoneyAmount' => isset($order['proPcmoneyAmount']) ? $order['proPcmoneyAmount'] : 0,
            ];

            if (isset($order['isNewCustomerGoods'])) {
                $goods['isNewcustomerGoods'] = $order['isNewCustomerGoods'];
            }

            $data['goods'][] = $goods;

            if (isset($order['isNewCustomerGoods']) && $order['isNewCustomerGoods']) {
                $hasWyethNewGoods = 1;
            }

            if (in_array($goodsId, $mjNewCustomerGoods)) {
                $hasMjNewGoods = 1;
            }
        }

        $data['hasWyethNewGoods'] = $hasWyethNewGoods;
        $data['hasMjNewGoods']    = $hasMjNewGoods;
        $data['payTime']          = strpos($orderData['orderInfo']['payTime'], "-") !== FALSE ? $orderData['orderInfo']['payTime'] : date("Y-m-d H:i:s", floor($orderData['orderInfo']['payTime'] / 1000));

        return $data;
    }

    /**
     * 退款订单
     *
     * @param  array $params
     * @return array|bool
     */
    public function refundOrder(array $params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid'])) {
            return FALSE;
        }

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        if ( !isset($params['fullOrderInfo'])) return FALSE;
        $orderData = $params['fullOrderInfo'];

        if ( !isset($orderData['orderInfo']['tid'])) return FALSE;

        $data['orderStatus'] = 2;
        $data['ordeSn']      = $orderData['orderInfo']['tid'];
        $data['mobile']      = !empty($orderData['buyerInfo']['buyerPhone']) ? $orderData['buyerInfo']['buyerPhone'] : '';
        $data['fansId']      = !empty($orderData['buyerInfo']['fansId']) ? $orderData['buyerInfo']['fansId'] : '';
        $data['payment']     = $orderData['payInfo']['payment'];
        $data['sourceCode']  = $this->eventSource;
        $data['refundOrder'] = $orderData['refundOrder'];

        if (isset($orderData['sourceInfo']['source']['platform'])) {
            $data['platform'] = $orderData['sourceInfo']['source']['platform'];
        }

        $oids = [];
        if ( !empty($orderData['refundOrder']['oids'])) {
            $oids[] = $orderData['refundOrder']['oids'];
        }

        $mjNewCustomerGoods = (new MjOrderService())->getNewCustomerGoods();
        $hasWyethNewGoods   = 0;
        $hasMjNewGoods      = 0;
        foreach ($orderData['orders'] as $order) {
            if ( !empty($oids) && !in_array($order['oid'], $oids)) {
                continue;
            }

            $goods = [
                'id'               => $order['itemId'], //必传
                'oid'              => $order['oid'], //必传
                'num'              => $order['num'], //必传
                'tag'              => !empty($order['purchaseRightList']['umpTagsText']) ? $order['purchaseRightList']['umpTagsText'] : [],   //标签
                'group'            => !empty($order['itemGroups']['groupName']) ? $order['itemGroups']['groupName'] : [],
                'fenHCP'           => isset($order['hcpCredit']) ? $order['hcpCredit'] : 0, //必传
                'fenXiaoB'         => isset($order['xiaoBCredit']) ? $order['xiaoBCredit'] : 0, //必传
                'pcmoneyRatio'     => isset($order['pcmoneyRatio']) ? $order['pcmoneyRatio'] : 0,
                'pcmoneyAmount'    => isset($order['pcmoneyAmount']) ? $order['pcmoneyAmount'] : 0,
                'proPcmoneyRatio'  => isset($order['proPcmoneyRatio']) ? $order['proPcmoneyRatio'] : 0,
                'proPcmoneyAmount' => isset($order['proPcmoneyAmount']) ? $order['proPcmoneyAmount'] : 0,
            ];

            if (isset($order['isNewCustomerGoods'])) {
                $goods['isNewcustomerGoods'] = $order['isNewCustomerGoods'];
            }

            $data['goods'][] = $goods;

            if (isset($order['isNewCustomerGoods']) && $order['isNewCustomerGoods']) {
                $hasWyethNewGoods = 1;
            }

            if (in_array($order['itemId'], $mjNewCustomerGoods)) {
                $hasMjNewGoods = 1;
            }
        }

        $data['hasWyethNewGoods'] = $hasWyethNewGoods;
        $data['hasMjNewGoods']    = $hasMjNewGoods;
        $data['payTime']          = strpos($orderData['orderInfo']['payTime'], "-") !== FALSE ? $orderData['orderInfo']['payTime'] : date("Y-m-d H:i:s", floor($orderData['orderInfo']['payTime'] / 1000));
        $data['chargebackTime']   = !empty($orderData['refundOrder']['refundTime']) ? $orderData['refundOrder']['refundTime'] : date("Y-m-d H:i:s");

        return $data;
    }

    /**
     * 关闭订单
     *
     * @param  array $params
     * @return array|bool
     */
    public function closeOrder(array $params)
    {
        return $this->closeOrder($params);
    }

    /**
     * 推送
     *
     * @param  array $params
     * @return bool
     */
    public function pushMsg(array $params)
    {
        if (
            !isset($params['pushType']) ||
            !isset($params['appId']) ||
            !isset($params['toUser'])
        ) {
            return FALSE;
        }

        $data = [
            'toUser'   => $params['toUser'],
            'appId'    => $params['appId'],
            'pushType' => $params['pushType']
        ];

        isset($params['content']) && $data['content'] = $params['content'];
        isset($params['data']) && $data['data'] = $params['data'];

        return $data;
    }

    public function consumerEvent(array $params)
    {
        if (
            !isset($params['toUser']) ||
            !isset($params['appId']) ||
            !isset($params['event']) ||
            !isset($params['eventKey'])
        ) {
            return FALSE;
        }

        return [
            'toUser'   => $params['toUser'],
            'appId'    => $params['appId'],
            'event'    => $params['event'],
            'eventKey' => $params['eventKey'],
        ];
    }

    public function doctorEvent(array $params)
    {
        if (
            !isset($params['toUser']) ||
            !isset($params['appId']) ||
            !isset($params['event']) ||
            !isset($params['eventKey'])
        ) {
            return FALSE;
        }

        return [
            'toUser'   => $params['toUser'],
            'appId'    => $params['appId'],
            'event'    => $params['event'],
            'eventKey' => $params['eventKey'],
        ];
    }

    public function refundBuyercreated(array $params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid'])) {
            return FALSE;
        }

        if (empty($params['fullOrderInfo']['refundOrder'])) return FALSE;
        $data = $params['fullOrderInfo']['refundOrder'];

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        return $data;
    }


    public function refundBuyerclosed(array $params)
    {
        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid'])) {
            return FALSE;
        }

        if (empty($params['fullOrderInfo']['refundOrder'])) return FALSE;
        $data = $params['fullOrderInfo']['refundOrder'];

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        return $data;
    }
}
