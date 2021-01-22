<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureWelfareService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/21 11:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\AdventureModel;
use App\Http\Index\V1\Models\Activity\AdventureCouponModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use App\Http\Index\V1\Services\YouZanService;

class AdventureWelfareService
{

    public function handel(array $params)
    {
//        $welfare = [
//            'accountId' => $params['accountId'],
//            'mobile'    => $buguhuaNum['mobile'],
//            'id'        => $goodsItem->store_goods_id,
//            'sourceId'  => $goodsItem->source_id,
//            'sourceNum' => $goodsItem->source_num,
//        ];
    }

    /**
     * 发放余额
     * @param array $params
     * @return array
     */
    public function balance(array $params)
    {
        $Reward = [
            'accountId'   => $params['accountId'],
            'description' => '活动奖励',
            'money'       => $params['sourceNum'],
            'uniqueId'    => $params['accountId'] . '-welfare-' . time(),
        ];

        $res = (new MiddleService())->addMoneyReward($Reward);

        return ['code' => 200];
    }

    /**
     * 发放布谷花
     * @param array $params
     * @return array
     */
    public function buguhua(array $params)
    {
        $minus = [
            'mobile'    => $params['mobile'],
            'origin'    => 1,
            'scenario'  => 11,
            'num'       => $params['sourceNum'],
            'uniqueId'  => $params['accountId'] . '-welfare-' . time(),
            'user_role' => 3
        ];

        return (new BuguhuaService())->addBuguhua($minus);
    }

    /**
     * 发放有赞优惠券
     * @param array $params
     * @return array
     */
    public function youzanCoupon(array $params)
    {
        $data = (new YouZanService())->youzanCouponTake(['mobile' => $params['mobile'], 'coupon_group_id' => $params['sourceId']]);
        $res  = json_decode($data, TRUE);

        if (empty($res) || $res['code'] != 200) {
            Log::debug('youzanCoupon', ['params' => $params, 'res' => $res]);

            return ['code' => 62030, 'msg' => '奖品优惠券发放失败', 'data' => []];
        }

        return ['code' => 200];
    }

    /**
     * 发放第三方优惠券
     * @param array $params
     * @return array
     */
    public function othersCoupon(array $params)
    {
        $couponItem = (new AdventureCouponModel())->first(['batch_number' => $params['sourceId'], 'status' => 1]);

        $logParams = [
            'adventure_id' => $params['adventureId'],
            'goods_id'     => $params['id'],
            'account_id'   => $params['accountId'],
            'coupon_code'  => $couponItem->code,
            'unique_id'    => $params['accountId'] . '-welfare-' . time(),
        ];

        $res = (new AdventureModel())->addCouponConversionLog($logParams, $couponItem);

        return ['code' => 200];
    }

    /**
     * 默认奖励
     * @param array $params
     * @return array
     */
    public function defultLuck(array $params)
    {
        return ['code' => 200];
    }
}