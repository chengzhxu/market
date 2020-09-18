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
        $ruquestUrl = $this->config['yhhost'] . '/api/order/index.php';

        $order_info = [
            'tid'               => 'EHSHOP2020090109354540705',
            'trade_status'      => 40,
            'delivery_term'     => 1,
            'buyer_nick'        => 'clien',
            'buyer_mobile'      => '13052313443',
            'receiver_mobile'   => '13052313443',
            'receiver_name'     => 'clien',
            'receiver_province' => '上海市',
            'receiver_city'     => '上海市',
            'receiver_district' => '普陀区',
            'receiver_address'  => '收件人地址详情',
            'post_amount'       => 0,
            'cod_amount'        => 0,
            'ext_cod_fee'       => 0,
            'paid'              => 168.5,
            'order_list'        => [
                [
                    'oid'            => 862,
                    'num'            => 1,
                    'price'          => 168.5,
                    'status'         => 40,
                    'refund_status'  => 0,
                    'goods_no'       => '2044081',
                    'goods_name'     => '测试商品',
                    'adjust_amount'  => 0,
                    'discount'       => 0,
                    'share_discount' => 0,
                ]
            ],
        ];

        $params = [
            'act'        => 'pushOrder',
            'app_id'     => $this->config['app_id'],
            'order_info' => json_encode($order_info, JSON_UNESCAPED_UNICODE),
            'timestamp'  => time(),
        ];

        $params['sign'] = $this->getMjSign($params);
        $data           = httpPost($ruquestUrl, $params);

        var_dump($data);
        exit;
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
        $ruquestUrl = $this->config['yhhost'] . '/api/order/index.php';

        $params = [
            'act'       => 'logisticsQuery',
            'app_id'    => $this->config['app_id'],
            'timestamp' => time(),
        ];

        $params['sign'] = $this->getMjSign($params);

        $data = httpPost($ruquestUrl, $params);

        var_dump($data);
        exit;
    }

    /**
     * 获取对接签名
     *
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
            '712627359'  => '2044081',
            '1008'    => '2041273',
            '545'    => '2042738',
            '654656' => '2044082'
        ];

        return $skuarr;
    }
}