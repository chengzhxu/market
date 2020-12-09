<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CouponService.module
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/15 16:10
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCouponReceiveLogModel;
use App\Http\Index\V1\Services\YouZanService;
use Illuminate\Support\Facades\Redis;

class CouponService
{
    public function getCouponReceiveLog($filter)
    {
        $item = (new MarketCouponReceiveLogModel())->first($filter);

        return $item;
    }

    public function couponReceive($params, $only = TRUE)
    {
        if (empty($params['coupon_id']) || ((empty($params['mobile'])) && empty($params['openid']))) {
            return ['code' => 61001, 'msg' => '领取此优惠券参数错误'];
        }

        $filter = [
            'coupon_id' => $params['coupon_id']
        ];

        if ( !empty($params['mobile'])) {
            $filter['mobile'] = $params['mobile'];
        } else if ( !empty($params['openid'])) {
            $filter['openid'] = $params['openid'];
        }

        $item = $this->getCouponReceiveLog($filter);

        if ($item && $only) {
            return ['code' => 61001, 'msg' => '用户已领取此优惠券'];
        }

        $data = $filter;
        !empty($params['unionid']) && $data['unionid'] = $params['unionid'];
        !empty($params['openid']) && $data['openid'] = $params['openid'];
        !empty($params['mobile']) && $data['mobile'] = $params['mobile'];

        $model = new MarketCouponReceiveLogModel();

        if ( !empty($params['mobile'])) {
            $take = ['mobile' => $params['mobile'], 'coupon_group_id' => $params['coupon_id']];
        } else if ( !empty($params['openid'])) {
            $take = ['weixin_openid' => $params['openid'], 'coupon_group_id' => $params['coupon_id']];
        }

        $res = json_decode((new YouZanService())->youzanCouponTake($take), TRUE);

        if (empty($res)) {
            return ['code' => 61031, 'msg' => '网络延迟,请刷新重新'];
        }

        if (($res['code'] != '200' || $res['success'] != 'true')) {
            Log::info('youzanCouponTake-res', ['params' => $take, 'res' => $res]);
            if ( !empty($take['mobile'])) {
                (new YouZanService())->youzanCustomerCreate(['mobile' => $params['mobile']]);
                $res = json_decode((new YouZanService())->youzanCouponTake($take), TRUE);
                Log::info('youzanCouponTake-res-two', ['params' => $take, 'res' => $res]);

                if(($res['code'] != '200' || $res['success'] != 'true')){
                    return ['code' => $res['code'], 'msg' => $res['message']];
                }

            } else if ( !empty($take['weixin_openid'])) {
                Redis::setex("market:couponReceive:{$params['unionid']}", 3600, json_encode($params));

                return ['code' => 200, 'msg' => 'success'];
            } else {
                return ['code' => 61032, 'msg' => '优惠券发放失败'];
            }
        }

        $data['promocard_id'] = $res['data']['promocard']['promocard_id'];

        if ( !$model->addDataGetId($data)) {
            return ['code' => 61033, 'msg' => '优惠券发放失败'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }
}
