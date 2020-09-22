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
use App\Http\Index\V1\Services\Market\MjOrderService;
use App\Http\Index\V1\Services\YouZanService;

class OrderRights
{
    /**
     * 用户发起退款申请
     *
     * @param $params
     * @return array
     */
    public function refundByUser($params)
    {
        var_dump($params);
        exit;

        return ['code' => 200, 'msg' => 'success'];
    }


    public function refundAgree($params)
    {
        if (empty($params['refund_id'])) {
            return ['code' => 61001, 'msg' => '参数错误'];
        }

        $refund_id     = $params['refund_id'];
        $youZanService = new YouZanService();

        $data = json_decode($youZanService->getTradeRefund($refund_id), TRUE);
        if (empty($data) || $data['code'] != 200) {
            return ['code' => 61002, 'msg' => '退款ID不合法'];
        }

        $refundParams = [
            'remark'    => $params['remark'] ?? '同意退款',
            'refund_id' => $params['refund_id'],
            'version'   => $data['data']['version'],
        ];

        $data = json_decode($youZanService->refundByAdminAgree($refundParams), TRUE);

        if (empty($data) || $data['code'] != 200) {
            Log::info('refundByAdminAgree', ['params' => $refundParams, 'res' => $data]);

            return ['code' => 61003, 'msg' => '发起退款失败，请重试'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    public function refundRefuse($params)
    {
        if (empty($params['refund_id'])) {
            return ['code' => 61001, 'msg' => '参数错误'];
        }

        $refund_id     = $params['refund_id'];
        $youZanService = new YouZanService();

        $data = json_decode($youZanService->getTradeRefund($refund_id), TRUE);
        if (empty($data) || $data['code'] != 200) {
            return ['code' => 61002, 'msg' => '退款ID不合法'];
        }

        $refundParams = [
            'remark'    => $params['remark'] ?? '拒绝退款',
            'refund_id' => $params['refund_id'],
            'version'   => $data['data']['version'],
        ];

        $data = json_decode($youZanService->refundByAdminRefuse($refundParams), TRUE);

        if (empty($data) || $data['code'] != 200) {
            Log::info('refundByAdminAgree', ['params' => $refundParams, 'res' => $data]);

            return ['code' => 61003, 'msg' => '发起退款失败，请重试'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }
}