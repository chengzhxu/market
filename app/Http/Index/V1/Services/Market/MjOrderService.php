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
use App\Http\Index\V1\Models\MarketCloudShopModel;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Index\V1\Models\Market\NewCustomerLogModel;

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
    public function pushOrder($orderSn,$eventParams = [])
    {
        $miGoods = $this->getMjConnectGoods();

        $orderData = json_decode((new YouZanService())->youzanOrderInfo($orderSn), TRUE);
        if ($orderData['code'] != 200) {
            return ['data' => [], 'code' => 200, 'msg' => '获取有赞订单失败'];
        }

        $orderPromotion = $orderData['data']['order_promotion'];
        $orderData      = $orderData['data']['full_order_info'];
        $userMobile     = '';

        if ( !empty($eventParams['unionid'])) {

            if ( !isset($orderData['buyer_info']['buyer_phone'])) {
                $consumer = (new ConsumerModel())->findConsumer(['unionid' => $eventParams['unionid']], ['mobile']);
                !empty($consumer->mobile) && $userMobile = $consumer->mobile;
            } else {
                $log = (new  NewCustomerLogModel())->first(['mobile' => $orderData['buyer_info']['buyer_phone'], 'type' => 1], ['mobile']);

                if ( !empty($log)) {
                    $userMobile = $log->mobile;
                } else {
                    $consumer = (new ConsumerModel())->findConsumer(['unionid' => $eventParams['unionid']], ['mobile']);
                    !empty($consumer->mobile) && $userMobile = $consumer->mobile;
                }
            }

        } else {
            if (isset($orderData['buyer_info']['buyer_phone'])) {
                $userMobile = $orderData['buyer_info']['buyer_phone'];
            }
        }

        $order_info = [
            'tid'               => $orderSn,
            'trade_status'      => 30,
            'pay_status'        => 2,
            'delivery_term'     => 1,
            'buyer_nick'        => $orderData['buyer_info']['fans_nickname'],
            'buyer_mobile'      => $userMobile,
            'receiver_mobile'   => $orderData['address_info']['receiver_tel'],
            'receiver_name'     => $orderData['address_info']['receiver_name'],
            'receiver_province' => $orderData['address_info']['delivery_province'],
            'receiver_city'     => $orderData['address_info']['delivery_city'],
            'receiver_district' => $orderData['address_info']['delivery_district'],
            'receiver_address'  => $orderData['address_info']['delivery_address'],
            'post_amount'       => $orderData['pay_info']['post_fee'],
            'trade_time'        => $orderData['order_info']['created'],
            'pay_time'          => $orderData['order_info']['pay_time'],
            'cod_amount'        => 0,
            'ext_cod_fee'       => 0,
            'paid'              => $orderData['pay_info']['payment'],
            'buyer_message'     => $orderData['remark_info']['buyer_message'] ?? ''
        ];

        $order_list = [];
        $payment = 0;
        foreach ($orderData['orders'] as $value) {

            if ( !in_array($value['item_id'], $miGoods)) {
                continue;
            }

            $order_list[] = [
                'oid'            => $value['oid'],
                'num'            => $value['num'],
                'price'          => $value['discount_price'],
                'status'         => 30,
                'refund_status'  => 0,
                'goods_no'       => !empty($value['outer_sku_id']) ? $value['outer_sku_id'] : $value['outer_item_id'],
                'goods_name'     => $value['title'],
                'adjust_amount'  => 0,
                'discount'       => isset($orderPromotion['order_discount_fee']) ? $orderPromotion['order_discount_fee'] : 0,
                'share_discount' => 0,
            ];
            $payment += $value['payment'];
        }
        $order_info['order_list'] = $order_list;
        $order_info['paid'] = $payment + $order_info['post_amount'];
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
            Log::error('同步订单到YH接口失败', ['msg' => $e->getMessage(), 'notice' => '同步订单到YH接口失败:' . $orderSn]);

            return ['code' => 200, 'msg' => 'success'];
        }

        $res = json_decode($res, TRUE);
        if ( !empty($res) && !empty($res['data']['overall_push_status']) && $res['data']['overall_push_status'] == 200) {
            $updateData = ['notify' => 2];
            (new MarketOrderGoodsModel())->updateDataKV(['order_sn' => $orderSn, 'order_status' => 1], $updateData);
        }else{
            dingNotify("订单通知:\n 订单创建推送失败，请人工处理。\n订单号：{$orderSn}",config('app.dingNotify.oder_robot_token'));
        }

        Log::info("$orderSn 推送结果:", ['prams'=>$params,'res' => $res]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 同步退单数据到美赞臣代理商
     *
     */
    public function pushRefundOrder($orderParams)
    {
        $miGoods = $this->getMjConnectGoods();

        $orderSn   = $orderParams['tid'];
        $orderData = json_decode((new YouZanService())->youzanOrderInfo($orderSn), TRUE);
        if ($orderData['code'] != 200) {
            return ['data' => [], 'code' => 200, 'msg' => '获取有赞订单失败'];
        }
        $orderPromotion = $orderData['data']['order_promotion'];
        $orderData = $orderData['data']['full_order_info'];

        $order_info = [
            'tid'               => $orderSn,
            'refund_id'         => $orderParams['refundId'],
            'refund_status'     => 5,
            'trade_status'      => 80,
            'pay_status'        => 2,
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
            'trade_time'        => $orderData['order_info']['created'],
            'pay_time'          => $orderData['order_info']['pay_time'],
            'cod_amount'        => 0,
            'ext_cod_fee'       => 0,
            'paid'              => $orderData['pay_info']['payment'],
            'buyer_message'     => $orderData['remark_info']['buyer_message'] ?? ''
        ];

        $order_list = [];
        $payment = 0;
        foreach ($orderData['orders'] as $k=>$value) {

            if ( !in_array($value['item_id'], $miGoods)) {
                continue;
            }

            $order_list[$k] = [
                'oid'            => $value['oid'],
                'num'            => $value['num'],
                'price'          => $value['payment'],
                'status'         => 80,
                'refund_status'  => 5,
                'goods_no'       => !empty($value['outer_sku_id']) ? $value['outer_sku_id'] : $value['outer_item_id'],
                'goods_name'     => $value['title'],
                'adjust_amount'  => 0,
                'discount'       => isset($orderPromotion['order_discount_fee']) ? $orderPromotion['order_discount_fee'] : 0,
                'share_discount' => 0,
            ];
            $payment += $value['payment'];
            if ($value['oid'] == $orderParams['oids']) {
                $order_list[$k]['refund_id']     = $orderParams['refundId'];
                $order_list[$k]['refund_status'] = 5;
            }
        }
        $order_info['order_list'] = $order_list;
        $order_info['paid'] = $payment + $order_info['post_amount'];

        $params = [
            'act'        => 'pushAfterSaleOrder',
            'app_id'     => $this->config['app_id'],
            'order_info' => json_encode($order_info, JSON_UNESCAPED_UNICODE),
            'timestamp'  => time(),
        ];

        $params['sign'] = $this->getMjSign($params);

        try {
            $res = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);
        } catch (\Exception $e) {
            Log::error('同步订单到YH接口失败', ['msg' => $e->getMessage(), 'notice' => '同步订单到YH接口失败:' . $orderSn]);

            return ['data' => [], 'code' => 200, 'msg' => '同步订单到YH接口失败'];
        }

        $res = json_decode($res, TRUE);
        if ( !empty($res) && !empty($res['data']['overall_push_status']) && $res['data']['overall_push_status'] == 200) {
            $updateData = ['notify' => 2];
            (new MarketOrderGoodsModel())->updateDataKV(['order_sn' => $orderSn, 'order_status' => 2], $updateData);
        }else{
            dingNotify("订单通知:\n 订单退款推送失败，请人工处理。\n订单号：{$params['tid']}",config('app.dingNotify.oder_robot_token'));
        }

        Log::info("$orderSn 推送结果:", ['prams'=>$params,'res' => $res]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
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
        $result         = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);
        $result         = json_decode($result, TRUE);

        if ($result['code'] != 0 || empty($result['data'])) {
            return ['data' => [], 'code' => 200, 'msg' => '暂无待发货订单数据'];
        }

        foreach ($result['data'] as $ordes) {

            if (empty($ordes['oids'])) {
                $this->confirmLogistics($ordes['tid']);
                continue;
            }

            foreach ($ordes['oids'] as $k => $v) {

                if ($k > 0) {
                    //有赞接口限制 暂时等待10秒后期优化
                    sleep(10);
                }

                $orderLogistics = [
                    'order_sn'     => $ordes['tid'],
                    'oids'         => strval($v),
                    'logistics_no' => $ordes['logistics_no'],
                    'out_stype'    => strval(array_search($ordes['logistics_name'], $this->getAllExpress()))
                ];

                //可能快递公司不一致 暂时重新获取一次后期优化
                if (empty($orderLogistics['out_stype'])) {
                    $orderLogistics['out_stype'] = strval(array_search($ordes['logistics_name'], $this->getAllExpressNew()));
                }

                $logisticsRes = json_decode((new YouZanService())->logisticsConfirm($orderLogistics), TRUE);
                if ( !empty($logisticsRes) && $logisticsRes['code'] && $logisticsRes['code'] == 200) {
                    $this->confirmLogistics($ordes['tid']);
                } else {
                    Log::error('有赞发货失败', ['params' => $orderLogistics, 'res' => $logisticsRes]);
                }
            }
        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    public function sendRefundMessage($param)
    {
        $orderData = json_decode((new YouZanService())->youzanOrderInfo($param['tid']), TRUE);
        if ($orderData['code'] != 200) {
            return ['code' => 68003, 'msg' => '订单未找到'];
        }
        $miGoods   = $this->getMjConnectGoods();
        $orderData = $orderData['data']['full_order_info'];

        $order_info = [
            'tid'               => $param['tid'],
            'refund_id'         => $param['refundId'],
            'refund_status'     => 2,
            'trade_status'      => 30,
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
            'trade_time'        => $orderData['order_info']['created'],
            'pay_time'          => $orderData['order_info']['pay_time'],
            'cod_amount'        => 0,
            'ext_cod_fee'       => 0,
            'paid'              => $orderData['pay_info']['payment'],
            'buyer_message'     => $orderData['remark_info']['buyer_message'] ?? ''
        ];

        $order_list = [];
        foreach ($orderData['orders'] as $k => $value) {

            if ( !in_array($value['item_id'], $miGoods)) {
                continue;
            }

            $order_list[$k] = [
                'oid'            => $value['oid'],
                'num'            => $value['num'],
                'price'          => $value['discount_price'],
                'status'         => 30,
                'refund_status'  => 0,
                'goods_no'       => !empty($value['outer_sku_id']) ? $value['outer_sku_id'] : $value['outer_item_id'],
                'goods_name'     => $value['title'],
                'adjust_amount'  => 0,
                'discount'       => 0,
                'share_discount' => 0,
                'refund_reason'  => $param['refund_reason_msg'],
            ];

            if ($value['oid'] == $param['oids']) {
                $order_list[$k]['refund_id']     = $param['refundId'];
                $order_list[$k]['refund_status'] = 2;
            }
        }
        $order_info['order_list'] = $order_list;

        $params = [
            'act'        => 'pushAfterSaleOrder',
            'app_id'     => $this->config['app_id'],
            'order_info' => json_encode($order_info, JSON_UNESCAPED_UNICODE),
            'timestamp'  => time(),
        ];

        $params['sign'] = $this->getMjSign($params);

        try {
            $res = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);
        } catch (\Exception $e) {
            Log::error('申请退款YH接口失败', ['msg' => $e->getMessage(), 'notice' => '申请退款YH接口失败:' . $param['tid']]);

            return ['code' => 68004, 'msg' => '申请退款YH接口失败'];
        }

        $res = json_decode($res, TRUE);
        Log::info($param['tid'] . "推送结果:", $res);

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 按运营规则进行订单check
     */
    public function MjDtcFengkong($orderSn)
    {
        $data = (new MarketCloudShopModel())->cloudshoporderFengkongCheck($orderSn);

        if(empty($data)){
            return TRUE;
        }else{
            dingNotify("订单通知:\n $orderSn 订单风控拦截请及时处理，\n命中原因:{$data[0]->res}",config('app.dingNotify.oder_robot_token'));
            return FALSE;
        }
    }

    /**
     * 获取对接签名
     */
    public function getMjSign(array $params)
    {
        if (isset($params['sign'])) unset($params['sign']);
        ksort($params);
        $string = '';
        foreach ($params as $k => $v) {
            $string .= $k . $v;
        }

        $signstr = $this->config['app_secret'] . $string;

        return strtoupper(md5($signstr));
    }

    public function confirmLogistics($orderSn)
    {
        $params = [
            'act'       => 'logisticsSyncByTid',
            'app_id'    => $this->config['app_id'],
            'tids'      => $orderSn,
            'timestamp' => time(),
        ];

        $params['sign'] = $this->getMjSign($params);

        try {
            $res = httpPost($this->config['yhhost'] . '/api/order/index.php', $params);
            Log::error('确认发货信息', ['params' => $params, 'res' => $res]);
        } catch (\Exception $e) {
            Log::error('确认发货信息失败', ['msg' => $e->getMessage(), 'notice' => '确认发货信息失败']);
        }
    }

    /**
     * 仅获取美赞臣新客商品ID和SKU
     * 后期改为后台配置
     */
    public function getNewCustomerGoods()
    {
        $env = env('EVENT_ENVIRONMENT');

        if ($env == 'pro') {
            $newskuarr = [
                '679080686',
                '679068493',
                '679058885',
                '676362711',
                '918461595',
                '918467176',
            ];
        } else {
            $newskuarr = [
                '644678447',
            ];
        }

        return $newskuarr;
    }

    /**
     * 获取美赞臣对接的所有商品ID和SKU
     * 后期改为后台配置
     */
    public function getMjConnectGoods()
    {
        $env = env('EVENT_ENVIRONMENT');

        if ($env == 'pro') {
            $skuarr = [
                '722142173',
                '722137962',
                '722220802',
                '722141169',
                '722249402',
                '722138088',
                '700851606',
                '700759700',
                '700752737',
                '700794104',
                '700692996',
                '700755826',
                '700860603',
                '700690885',
                '722142844',
                '722142345',
                '700693962',
                '722141131',
                '722132899',
                '700696036',
                '722134311',
                '700677994',
                '722114970',
                '700687352',
                '722103029',
                '722023351',
                '700680370',
                '721834274',
                '700487073',
                '700473234',
                '679080686',
                '679068493',
                '679058885',
                '676362711',
                '723843031',
                '724000553',
                '918461595',
                '918467176',
                '903322702'
            ];
        } else {
            $skuarr = [
                '644678447',
                //'601185221',
                '583702328'
            ];
        }

        return $skuarr;
    }

    /**
     * 获取有赞快递公司编码
     *
     * @return array
     */
    public function getAllExpress()
    {
        static $expressArr = [
            "1"   => "申通快递",
            "2"   => "圆通速递",
            "3"   => "中通快递",
            "4"   => "韵达快递",
            "5"   => "天天快递",
            "6"   => "百世快递",
            "7"   => "顺丰速运",
            "8"   => "邮政快递包裹",
            "10"  => "EMS经济快递",
            "11"  => "EMS",
            "12"  => "邮政平邮",
            "13"  => "德邦快递",
            "16"  => "联昊通",
            "17"  => "全峰快递",
            "18"  => "全一快递",
            "19"  => "城市100",
            "20"  => "汇强快递",
            "21"  => "广东EMS",
            "22"  => "速尔",
            "23"  => "飞康达速运",
            "25"  => "宅急送",
            "27"  => "联邦快递",
            "28"  => "德邦物流",
            "30"  => "中铁快运",
            "31"  => "信丰物流",
            "32"  => "龙邦速递",
            "33"  => "天地华宇",
            "34"  => "快捷速递",
            "36"  => "新邦物流",
            "37"  => "能达速递",
            "38"  => "优速快递",
            "40"  => "国通快递",
            "41"  => "其他",
            "42"  => "顺丰快递",
            "43"  => "AAE",
            "44"  => "安信达",
            "45"  => "百福东方",
            "46"  => "BHT",
            "47"  => "邦送物流",
            "48"  => "传喜物流",
            "49"  => "大田物流",
            "50"  => "D速快递",
            "51"  => "递四方",
            "52"  => "飞康达物流",
            "53"  => "飞快达",
            "54"  => "如风达",
            "55"  => "风行天下",
            "56"  => "飞豹快递",
            "57"  => "港中能达",
            "58"  => "广东邮政",
            "59"  => "共速达",
            "60"  => "汇通快运",
            "61"  => "华宇物流",
            "62"  => "恒路物流",
            "63"  => "华夏龙",
            "64"  => "海航天天",
            "65"  => "海盟速递",
            "66"  => "华企快运",
            "67"  => "山东海红",
            "68"  => "佳吉物流",
            "69"  => "佳怡物流",
            "70"  => "加运美",
            "71"  => "京广速递",
            "72"  => "急先达",
            "73"  => "晋越快递",
            "74"  => "捷特快递",
            "75"  => "金大物流",
            "76"  => "嘉里大通",
            "77"  => "康力物流",
            "78"  => "跨越物流",
            "79"  => "龙邦物流",
            "80"  => "蓝镖快递",
            "81"  => "隆浪快递",
            "82"  => "门对门",
            "83"  => "明亮物流",
            "84"  => "全晨快递",
            "85"  => "全际通",
            "86"  => "全日通",
            "87"  => "如风达快递",
            "88"  => "三态速递",
            "90"  => "速尔物流",
            "91"  => "盛丰物流",
            "92"  => "上大物流",
            "94"  => "赛澳递",
            "95"  => "圣安物流",
            "96"  => "穗佳物流",
            "97"  => "优速物流",
            "98"  => "万家物流",
            "99"  => "万象物流",
            "100" => "新蛋奥硕物流",
            "101" => "香港邮政",
            "102" => "运通快递",
            "103" => "远成物流",
            "104" => "亚风速递",
            "105" => "一邦速递",
            "106" => "源伟丰快递",
            "107" => "元智捷诚",
            "108" => "越丰物流",
            "109" => "源安达",
            "110" => "原飞航",
            "111" => "忠信达快递",
            "112" => "芝麻开门",
            "113" => "银捷速递",
            "114" => "中邮物流",
            "115" => "中速快件",
            "116" => "中天万运",
            "117" => "河北建华",
            "118" => "乐捷递",
            "119" => "立即送",
            "120" => "通和天下",
            "121" => "微特派",
            "122" => "一统飞鸿",
            "123" => "郑州建华",
            "125" => "山西红马甲",
            "126" => "陕西黄马甲",
            "127" => "快速递",
            "128" => "安能物流",
            "129" => "新顺丰",
            "130" => "钱报速运",
            "131" => "日日顺",
            "132" => "神盾快运",
            "133" => "京华亿家",
            "134" => "南方传媒物流",
            "135" => "成都商报物流",
            "136" => "冻到家物流",
            "137" => "亚马逊物流",
            "138" => "京东快递",
            "139" => "e邮宝",
            "140" => "思迈",
            "141" => "UPS",
            "142" => "南京100",
            "143" => "民航快递",
            "144" => "贝海国际速递",
            "145" => "CJ物流",
            "146" => "央广购物",
            "147" => "易时联国际速递",
            "148" => "风先生",
            "149" => "耀启物流",
            "150" => "内蒙EMS",
            "151" => "小红帽",
            "152" => "PCA",
            "153" => "诚义物流",
            "154" => "秦远国际物流",
            "155" => "万家康快递",
            "156" => "澳邮中国快运",
            "157" => "一号线国际速递",
            "158" => "EWE国际物流",
            "159" => "爱送配送",
            "160" => "POSTNZ",
            "161" => "FASTGO",
            "162" => "天越物流",
            "163" => "德中物流",
            "164" => "行必达",
            "165" => "EFS快递",
            "166" => "中邮速递",
            "167" => "一号仓",
            "168" => "速通达跨境物流",
            "170" => "五亨国际",
            "171" => "迅物流",
            "172" => "中环国际_澳洲",
            "173" => "美仓快递",
            "174" => "澳通速递",
            "175" => "济南猎豹速递",
            "176" => "澳运速递",
            "177" => "优达生鲜",
            "178" => "P2UEXPRESS",
            "179" => "黑猫宅急便",
            "180" => "快客快运",
            "181" => "当当物流",
            "182" => "百世快运",
            "183" => "艾瑞斯远",
            "184" => "PCAExpress",
            "186" => "斑马物联网",
            "187" => "泛捷国际速运",
            "188" => "黄马甲快递",
            "189" => "蓝天快递",
            "190" => "银河物流",
            "191" => "海龟国际速运",
            "192" => "申通国际",
            "193" => "安鲜达",
            "194" => "闪送",
            "195" => "我的物流",
            "196" => "黑狗快递",
            "197" => "富腾达快递",
            "198" => "程光快递",
            "199" => "吉祥邮",
            "200" => "天时海淘转运",
            "201" => "澳大利亚AOL快递",
            "202" => "亿翔快递",
            "203" => "中澳国际物流",
            "204" => "全速快递",
            "205" => "极客快递",
            "206" => "金岸物流",
            "207" => "中联速运",
            "208" => "e邮客",
            "209" => "天马迅达",
            "220" => "DHL",
            "221" => "中铁物流",
            "222" => "美淘优递",
            "223" => "澳速物流",
            "224" => "转运中国",
            "225" => "安能快递",
            "226" => "华美国际快递",
            "227" => "佳慧尔快递",
            "228" => "西邮寄",
            "229" => "九曳供应链",
            "230" => "速必达希杰物流",
            "231" => "盛辉物流",
            "232" => "虎跃快运",
            "233" => "品骏快递",
            "234" => "狂派速递",
            "235" => "永利八达通",
            "236" => "特急送",
            "237" => "捷安达国际速递",
            "238" => "C&C全球快递",
            "239" => "全时达快递",
            "240" => "香港萬威",
            "241" => "小蜜蜂邮包",
            "242" => "长江国际速递",
            "243" => "环球速运",
            "244" => "笨鸟国际",
            "245" => "澳洲极地快递",
            "246" => "汇通天下",
            "247" => "晟邦物流",
            "248" => "速购速递",
            "249" => "易客满",
            "250" => "中通快运",
            "251" => "方舟国际速递",
            "252" => "新西兰邮政",
            "253" => "壹米滴答",
            "254" => "金社裕农物流",
            "255" => "安世通",
            "256" => "耀飞快递",
            "257" => "报通快递",
            "258" => "一运全成",
            "259" => "神马快递",
            "260" => "伊藤配送",
            "261" => "优邦速运",
            "262" => "一速递",
            "263" => "怡佳转运",
            "264" => "韵达国际",
            "265" => "澳洲云速递",
            "266" => "卓志速运",
            "267" => "飞洋快递",
            "268" => "澳德物流",
            "269" => "迅达国际速递",
            "270" => "驭丰速运",
            "271" => "51parce",
            "272" => "韵达快运",
            "273" => "同城道快递",
            "274" => "温报即时达",
            "275" => "东风全球速递",
            "276" => "派威速递",
            "277" => "威盛快递",
            "278" => "苏宁快递",
            "279" => "UEQ"
        ];

        return $expressArr;
    }


    /**
     * 获取有赞快递公司编码
     *
     * @return array
     */
    public function getAllExpressNew()
    {
        static $newexpressArr = [
            "1"   => "申通快递",
            "2"   => "圆通速递",
            "3"   => "中通快递",
            "4"   => "韵达快递",
            "5"   => "天天快递",
            "6"   => "百世快递",
            "7"   => "顺丰速运",
            "8"   => "邮政快递包裹",
            "10"  => "EMS经济快递",
            "11"  => "EMS",
            "12"  => "邮政平邮",
            "13"  => "德邦快递",
            "16"  => "联昊通",
            "17"  => "全峰快递",
            "18"  => "全一快递",
            "19"  => "城市100",
            "20"  => "汇强快递",
            "21"  => "广东EMS",
            "22"  => "速尔",
            "23"  => "飞康达速运",
            "25"  => "宅急送",
            "27"  => "联邦快递",
            "28"  => "德邦物流",
            "30"  => "中铁快运",
            "31"  => "信丰物流",
            "32"  => "龙邦速递",
            "33"  => "天地华宇",
            "34"  => "快捷速递",
            "36"  => "新邦物流",
            "37"  => "能达速递",
            "38"  => "优速快递",
            "40"  => "国通快递",
            "41"  => "其他",
            "42"  => "顺丰快递",
            "43"  => "AAE",
            "44"  => "安信达",
            "45"  => "百福东方",
            "46"  => "BHT",
            "47"  => "邦送物流",
            "48"  => "传喜物流",
            "49"  => "大田物流",
            "50"  => "D速快递",
            "51"  => "递四方",
            "52"  => "飞康达物流",
            "53"  => "飞快达",
            "54"  => "如风达",
            "55"  => "风行天下",
            "56"  => "飞豹快递",
            "57"  => "港中能达",
            "58"  => "广东邮政",
            "59"  => "共速达",
            "60"  => "汇通快运",
            "61"  => "华宇物流",
            "62"  => "恒路物流",
            "63"  => "华夏龙",
            "64"  => "海航天天",
            "65"  => "海盟速递",
            "66"  => "华企快运",
            "67"  => "山东海红",
            "68"  => "佳吉物流",
            "69"  => "佳怡物流",
            "70"  => "加运美",
            "71"  => "京广速递",
            "72"  => "急先达",
            "73"  => "晋越快递",
            "74"  => "捷特快递",
            "75"  => "金大物流",
            "76"  => "嘉里大通",
            "77"  => "康力物流",
            "78"  => "跨越物流",
            "79"  => "龙邦物流",
            "80"  => "蓝镖快递",
            "81"  => "隆浪快递",
            "82"  => "门对门",
            "83"  => "明亮物流",
            "84"  => "全晨快递",
            "85"  => "全际通",
            "86"  => "全日通",
            "87"  => "如风达快递",
            "88"  => "三态速递",
            "90"  => "速尔物流",
            "91"  => "盛丰物流",
            "92"  => "上大物流",
            "94"  => "赛澳递",
            "95"  => "圣安物流",
            "96"  => "穗佳物流",
            "97"  => "优速物流",
            "98"  => "万家物流",
            "99"  => "万象物流",
            "100" => "新蛋奥硕物流",
            "101" => "香港邮政",
            "102" => "运通快递",
            "103" => "远成物流",
            "104" => "亚风速递",
            "105" => "一邦速递",
            "106" => "源伟丰快递",
            "107" => "元智捷诚",
            "108" => "越丰物流",
            "109" => "源安达",
            "110" => "原飞航",
            "111" => "忠信达快递",
            "112" => "芝麻开门",
            "113" => "银捷速递",
            "114" => "中邮物流",
            "115" => "中速快件",
            "116" => "中天万运",
            "117" => "河北建华",
            "118" => "乐捷递",
            "119" => "立即送",
            "120" => "通和天下",
            "121" => "微特派",
            "122" => "一统飞鸿",
            "123" => "郑州建华",
            "125" => "山西红马甲",
            "126" => "陕西黄马甲",
            "127" => "快速递",
            "128" => "安能物流",
            "129" => "新顺丰",
            "130" => "钱报速运",
            "131" => "日日顺",
            "132" => "神盾快运",
            "133" => "京华亿家",
            "134" => "南方传媒物流",
            "135" => "成都商报物流",
            "136" => "冻到家物流",
            "137" => "亚马逊物流",
            "138" => "京东快递",
            "139" => "e邮宝",
            "140" => "思迈",
            "141" => "UPS",
            "142" => "南京100",
            "143" => "民航快递",
            "144" => "贝海国际速递",
            "145" => "CJ物流",
            "146" => "央广购物",
            "147" => "易时联国际速递",
            "148" => "风先生",
            "149" => "耀启物流",
            "150" => "内蒙EMS",
            "151" => "小红帽",
            "152" => "PCA",
            "153" => "诚义物流",
            "154" => "秦远国际物流",
            "155" => "万家康快递",
            "156" => "澳邮中国快运",
            "157" => "一号线国际速递",
            "158" => "EWE国际物流",
            "159" => "爱送配送",
            "160" => "POSTNZ",
            "161" => "FASTGO",
            "162" => "天越物流",
            "163" => "德中物流",
            "164" => "行必达",
            "165" => "EFS快递",
            "166" => "中邮速递",
            "167" => "一号仓",
            "168" => "速通达跨境物流",
            "170" => "五亨国际",
            "171" => "迅物流",
            "172" => "中环国际_澳洲",
            "173" => "美仓快递",
            "174" => "澳通速递",
            "175" => "济南猎豹速递",
            "176" => "澳运速递",
            "177" => "优达生鲜",
            "178" => "P2UEXPRESS",
            "179" => "黑猫宅急便",
            "180" => "快客快运",
            "181" => "当当物流",
            "182" => "百世快运",
            "183" => "艾瑞斯远",
            "184" => "PCAExpress",
            "186" => "斑马物联网",
            "187" => "泛捷国际速运",
            "188" => "黄马甲快递",
            "189" => "蓝天快递",
            "190" => "银河物流",
            "191" => "海龟国际速运",
            "192" => "申通国际",
            "193" => "安鲜达",
            "194" => "闪送",
            "195" => "我的物流",
            "196" => "黑狗快递",
            "197" => "富腾达快递",
            "198" => "程光快递",
            "199" => "吉祥邮",
            "200" => "天时海淘转运",
            "201" => "澳大利亚AOL快递",
            "202" => "亿翔快递",
            "203" => "中澳国际物流",
            "204" => "全速快递",
            "205" => "极客快递",
            "206" => "金岸物流",
            "207" => "中联速运",
            "208" => "e邮客",
            "209" => "天马迅达",
            "220" => "DHL",
            "221" => "中铁物流",
            "222" => "美淘优递",
            "223" => "澳速物流",
            "224" => "转运中国",
            "225" => "安能快递",
            "226" => "华美国际快递",
            "227" => "佳慧尔快递",
            "228" => "西邮寄",
            "229" => "九曳供应链",
            "230" => "速必达希杰物流",
            "231" => "盛辉物流",
            "232" => "虎跃快运",
            "233" => "品骏快递",
            "234" => "狂派速递",
            "235" => "永利八达通",
            "236" => "特急送",
            "237" => "捷安达国际速递",
            "238" => "C&C全球快递",
            "239" => "全时达快递",
            "240" => "香港萬威",
            "241" => "小蜜蜂邮包",
            "242" => "长江国际速递",
            "243" => "环球速运",
            "244" => "笨鸟国际",
            "245" => "澳洲极地快递",
            "246" => "汇通天下",
            "247" => "晟邦物流",
            "248" => "速购速递",
            "249" => "易客满",
            "250" => "中通快运",
            "251" => "方舟国际速递",
            "252" => "新西兰邮政",
            "253" => "壹米滴答",
            "254" => "金社裕农物流",
            "255" => "安世通",
            "256" => "耀飞快递",
            "257" => "报通快递",
            "258" => "一运全成",
            "259" => "神马快递",
            "260" => "伊藤配送",
            "261" => "优邦速运",
            "262" => "一速递",
            "263" => "怡佳转运",
            "264" => "韵达国际",
            "265" => "澳洲云速递",
            "266" => "卓志速运",
            "267" => "飞洋快递",
            "268" => "澳德物流",
            "269" => "迅达国际速递",
            "270" => "驭丰速运",
            "271" => "51parce",
            "272" => "韵达快运",
            "273" => "同城道快递",
            "274" => "温报即时达",
            "275" => "东风全球速递",
            "276" => "派威速递",
            "277" => "威盛快递",
            "278" => "苏宁快递",
            "279" => "UEQ"
        ];

        return $newexpressArr;
    }
}