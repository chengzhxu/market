<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CommissionService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/28 14:13
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Models\MarketOrderGoodsModel;

class OrderRights
{
    /**
     * 用户发起退款申请事件处理方法
     *
     * @param $params
     * @return array
     */
    public function refundByUser($params)
    {
        if (empty($params['oids'])) {
            return ['code' => 101001, 'msg' => '参数错误'];
        }
        $mjService = new MjOrderService();

        $miGoods = $mjService->getMjConnectGoods();
        $order =(new MarketOrderGoodsModel())->first(['oid'=>$params['oids']],['goods_id']);
        $params['refund_reason_msg']= $this->getRefundReason($params['refundReason']);

        if(in_array($order->goods_id,$miGoods)){
            return $mjService->sendRefundMessage($params);
        }

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 用户发起退款申请事件处理方法(合作方暂不接受用户取消退款)
     *
     * @param $params
     * @return array
     */
    public function refundByUserClosed($params)
    {
//        if (empty($params['oids'])) {
//            return ['code' => 101001, 'msg' => '参数错误'];
//        }
//        $mjService = new MjOrderService();
//
//        $miGoods = $mjService->getMjConnectGoods();
//        $order =(new MarketOrderGoodsModel())->first(['oid'=>$params['oids']],['goods_id']);
//        $params['refund_reason_msg']= $this->getRefundReason($params['refundReason']);
//
//        if(isset($miGoods[$order->goods_id])){
//            return $mjService->sendRefundMessage($params);
//        }

        return ['code' => 200, 'msg' => 'success'];
    }



    public function refundAgree($params)
    {
        if (empty($params['refund_id'])) {
            return ['code' => 101002, 'msg' => '参数错误'];
        }

        $refund_id     = $params['refund_id'];
        $youZanService = new YouZanService();

        $data = json_decode($youZanService->getTradeRefund($refund_id), TRUE);
        if (empty($data) || $data['code'] != 200) {
            return ['code' => 101003, 'msg' => '退款ID不合法'];
        }

        $refundParams = [
            'remark'    => $params['remark'] ?? '同意退款',
            'refund_id' => $params['refund_id'],
            'version'   => $data['data']['version'],
        ];

        $data = json_decode($youZanService->refundByAdminAgree($refundParams), TRUE);

        if (empty($data) || $data['code'] != 200) {
            Log::info('refundByAdminAgree', ['params' => $refundParams, 'res' => $data]);
            dingNotify("订单通知:\n 美赞臣同意退款，但有赞接口失败，请人工处理。\n订单号：{$params['tid']}\n售后编号：{$params['refund_id']}",config('app.dingNotify.oder_robot_token'));
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    public function refundRefuse($params)
    {
        if (empty($params['refund_id'])) {
            return ['code' => 101005, 'msg' => '参数错误'];
        }

        $refund_id     = $params['refund_id'];
        $youZanService = new YouZanService();

        $data = json_decode($youZanService->getTradeRefund($refund_id), TRUE);
        if (empty($data) || $data['code'] != 200) {
            return ['code' => 101006, 'msg' => '退款ID不合法'];
        }

        $refundParams = [
            'remark'    => $params['remark'] ?? '拒绝退款',
            'refund_id' => $params['refund_id'],
            'version'   => $data['data']['version'],
        ];

        $data = json_decode($youZanService->refundByAdminRefuse($refundParams), TRUE);

        if (empty($data) || $data['code'] != 200) {
            dingNotify("订单通知:\n 美赞臣拒绝退款，但有赞接口失败，请人工处理。\n订单号：{$params['tid']}\n售后编号：{$params['refund_id']}",config('app.dingNotify.oder_robot_token'));
            Log::info('refundByAdminAgree', ['params' => $refundParams, 'res' => $data]);
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 获取退款原因，有赞有枚举类型后期继续维护
     *
     * @param $reasonName
     * @return mixed|string
     */
    public function getRefundReason($reasonName)
    {
        static $reason = [
            'PAT_ERROR_OR_MORE_OR_DOT'    => '拍错/多拍/不喜欢',
            'SEND_GOODS_FAIL_APPOINTMENT' => '未按约定时间发货',
            'CONSULT_OK_NO_GOODS'         => '协商一致退款',
            'RETURNSNOT_OTHER'            => '其他',
        ];

        if(isset($reason[$reasonName])){
            return $reason[$reasonName];
        }else{
            return '其他';
        }

    }


}