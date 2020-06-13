<?php

namespace App\Http\Index\V1\Event;


use App\Http\Index\V1\Services\YouZanService;

class EventCampaign
{
    /**
     * 分销关系建立
     *
     * @param  array  $params
     * @return array|bool
     */
    public function createCommission($params)
    {
        //            'accountId' =>
        //            'unionid', //与accountId其中一个必传
        //            'fromAccountId', //必传
        //            'agentRole',
        //            'sourceCode',
        //            'commissionType', //必传
        //            'commissionId',
        //            'commissionTime', //必传
        //            'remark',

        $data = [];

        if ( !isset($params['accountId']) && !isset($params['unionid']) ) {
            return false;
        }

        if ( !isset($params['fromAccountId']) ) {
            return false;
        }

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

    public function register($params)
    {
//        'accountId'
//        'nickname'
//        'mobile' //必传
//        'origin'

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
//        'ordeSn' => 'ME123', //必传
//        'accountId', //与unionid其中一个必传
//        'unionid', //与accountId其中一个必传
//        'mobile' => '15911112222', //必传
//        'goods' => [
//            [
//                'goodsId' => 1, //必传
//                'goodsFenHCP' => 600, //必传
//                'goodsFenXiaoB' => 300, //必传
//            ]
//        ],
//        'hasNewGoods' => 1, //必传
//        'payTime' => '2020-06-11 00:00:00' //必传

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
        $goodsIds = (new YouZanService())->getNewCustomerGoods();
        foreach ($orderData['orders'] as $order) {
            $goodsId = $order['item_id'];
            $data['goods'][] = [
                'goodsId' => $goodsId, //必传
                'fenHCP' => 600, //必传
                'fenXiaoB' => 300, //必传
            ];

            if ( !$hasNewGoods ) {
                in_array($goodsId, $goodsIds) && $hasNewGoods = 1;
            }
        }

        $data['hasNewGoods']  = $hasNewGoods;

        $data['payTime'] =  $orderData['order_info']['pay_time'];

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
//        'ordeSn' => 'ME123', //必传
//        'accountId', //与unionid其中一个必传
//        'unionid', //与accountId其中一个必传
//        'mobile' => '15911112222', //必传
//        'goods' => [
//            [
//                'goodsId' => 1, //必传
//                'goodsFenHCP' => 600, //必传
//                'goodsFenXiaoB' => 300, //必传
//            ]
//        ],
//        'hasNewGoods' => 1, //必传
//        'payTime' => '2020-06-11 00:00:00', //必传
//        'chargebackTime' => '2020-06-11 15:00:00' //必传

        $data = [];

        if (!isset($params['accountId']) && !isset($params['unionid'])) {
            return false;
        }

        (isset($params['accountId'])) && $data['accountId'] = $params['accountId'];
        (isset($params['unionid'])) && $data['unionid'] = $params['unionid'];

        if (!isset($params['ordeSn'])) return false;

        if (!isset($params['mobile']))  return false;

        $data['goods'][] = [
            'goodsId' => 1, //必传
            'fenHCP' => 600, //必传
            'fenXiaoB' => 300, //必传
        ];

        $data['payTime'] =  date('Y-m-d H:i:s');
        $data['chargebackTime'] =  date('Y-m-d H:i:s');

        return $data;
    }
}
