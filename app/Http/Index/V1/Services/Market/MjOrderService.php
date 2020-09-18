<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MjService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/9/16 19:20
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Models\MarketOrderGoodsModel;

class MjOrderService
{
    private $config;

    public function __construct()
    {
        $this->config = config('yly.mjservice');
    }

    /**
     * 同步下单数据到美赞臣代理商
     *
     */
    public function pushOrder()
    {
        $miGoods               = $this->getNewCustomerGoods();
        $marketOrderGoodsModel = new MarketOrderGoodsModel();
        $mjGoodsId             = array_keys($miGoods);
        $filter                = ['order_source' => 'app', 'notify' => 1];

        $orders = $marketOrderGoodsModel->getMjOrders($filter, $mjGoodsId, ['order_sn', 'order_status']);

        if (empty($orders)) {
            return ['data' => [], 'code' => 200, 'msg' => '暂无订单'];
        }

        foreach ($orders as $v) {
            $orderData = json_decode((new YouZanService())->youzanOrderInfo($v->order_sn), TRUE);
            if ($orderData['code'] != 200) {
                continue;
            }
            $orderData = $orderData['data']['full_order_info'];

            $order_info = [
                'tid'               => $v->order_sn,
                'trade_status'      => 40,
                'delivery_term'     => 1,
                'buyer_nick'        => $orderData['buyer_info']['fans_nickname'],
                'buyer_mobile'      => isset($orderData['buyer_info']['buyer_phone']) ? $orderData['buyer_info']['buyer_phone'] : '',
                'receiver_mobile'   => $orderData['address_info']['receiver_tel'],
                'receiver_name'     => $orderData['address_info']['receiver_name'],
                'receiver_province' => $orderData['address_info']['delivery_province'],
                'receiver_city'     => $orderData['address_info']['delivery_city'],
                'receiver_district' => $orderData['address_info']['delivery_district'],
                'receiver_address'  => $orderData['address_info']['delivery_address'],
                'post_amount'       => $orderData['pay_info']['post_fee'],
                'cod_amount'        => 0,
                'ext_cod_fee'       => 0,
                'paid'              => $orderData['pay_info']['payment']
            ];

            $order_list = [];
            foreach ($orderData['orders'] as $value) {
                $order_list[] = [
                    'oid'            => $value['item_id'],
                    'num'            => $value['num'],
                    'price'          => $value['payment'],
                    'status'         => 40,
                    'refund_status'  => 0,
                    'goods_no'       => $miGoods[$value['item_id']],
                    'goods_name'     => $value['title'],
                    'adjust_amount'  => 0,
                    'discount'       => 0,
                    'share_discount' => 0,
                ];
            }
            $order_info['order_list'] = $order_list;

            $params = [
                'act'        => 'pushOrder',
                'app_id'     => $this->config['app_id'],
                'order_info' => json_encode($order_info, JSON_UNESCAPED_UNICODE),
                'timestamp'  => time(),
            ];

            $params['sign'] = $this->getMjSign($params);

            try {
                $res = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);
            } catch (\Exception $e) {
                Log::error('同步订单到YH接口失败', ['msg' => $e->getMessage(), 'notice' => '同步订单到YH接口失败:' . $v->order_sn]);
                continue;
            }

            $res = json_decode($res, TRUE);
            if ( !empty($res) && $res['data']['overall_push_status'] == 200) {
                $updateData = ['notify' => 2];
                $marketOrderGoodsModel->updateDataKV(['order_sn' => $v->order_sn, 'order_status' => $v->order_status], $updateData);
            }

            Log::info("$v->order_sn 推送结果:", $res);
        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 同步退单数据到美赞臣代理商
     *
     */
    public function refundOrder()
    {
        $ruquestUrl = $this->config['yhhost'] . '/api/order/index.php';

        $params = [

        ];

        $data = httpPost($ruquestUrl, $params);

        var_dump($data);
        exit;
    }

    /**
     * 定时查询物流信息并调用商城接口发货
     *
     */
    public function getLogistics()
    {
        $params = [
            'act'       => 'logisticsQuery',
            'app_id'    => $this->config['app_id'],
            'timestamp' => time(),
        ];

        $params['sign'] = $this->getMjSign($params);
        $data           = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);

        $orderLogistics = [
            'order_sn'     => 'E20200918185446042304137',
            'logistics_no' => '773056611820514',
            'out_stype'    => '1',
        ];

        $orderData = json_decode((new YouZanService())->logisticsConfirm($orderLogistics), TRUE);
        var_dump($orderData);
        exit;
    }

    /**
     * 获取对接签名
     */
    private function getMjSign(array $params)
    {
        ksort($params);
        $string = '';
        foreach ($params as $k => $v) {
            $string .= $k . $v;
        }

        $signstr = $this->config['app_secret'] . $string;

        return strtoupper(md5($signstr));
    }

    /**
     * 获取美赞臣新客商品ID和SKU
     */
    public function getNewCustomerGoods()
    {
        static $skuarr = [
            '712627359' => '2044081',
            '1008'      => '2041273',
            '644678447' => '2042738',
            '583702328' => '2044082'
        ];

        return $skuarr;
    }
}