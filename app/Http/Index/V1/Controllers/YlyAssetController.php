<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlyAssetController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/5 11:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Models\MarketCouponReceiveLogModel;
use Illuminate\Support\Facades\Log;

class YlyAssetController extends BaseController
{
    /**
     * 为用户添加布谷花
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function storeBuguhua(Request $Request)
    {
        $params = $Request->json()->all();
        $valida = $this->validateCheck($params, 'mobile,origin,scenario,num,uniqueId,user_role');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $data = (new BuguhuaService())->addBuguhua($params);

        return $this->response([], $data['msg'], $data['code']);
    }


    /**
     * 消费布谷花
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function consumptionBuguhua(Request $Request)
    {
        $params = $Request->json()->all();

        $valida = $this->validateCheck($params, 'mobile,origin,scenario,num,uniqueId,user_role');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61002);
        }

        $data = (new BuguhuaService())->minusBuguhua($params);

        return $this->response([], $data['msg'], $data['code']);
    }


    /**
     * 获取用户布谷花总数量
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getBuguhua(Request $Request)
    {
        $params = $Request->input();

        $valida = $this->validateCheck($params, 'mobile,user_role');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61003);
        }

        $data = (new BuguhuaService())->getBuguhua($params);

        return $this->response($data['data'], $data['msg'], $data['code']);
    }


    /**
     * 为用户发送优惠券
     *
     * @params Request $Request
     * @params string $mobile 手机号
     * @params number $couponGroupId 优惠券ID
     * @return \App\Http\Base\Controllers\json
     */
    public function sendCoupons(Request $Request)
    {

        $params = $Request->json()->all();

        $valida = $this->validateCheck($params, 'mobile,couponGroupId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61003);
        }

        $data = (new YouZanService())->youzanCouponTake(['mobile' => $params['mobile'], 'coupon_group_id' => $params['couponGroupId']]);

        if (empty($data)) {
            return $this->response([], '优惠券发放失败', 61004);
        }

        $res = json_decode($data, TRUE);

        if ($res['success'] != 'true' || $res['code'] != '200') {
            return $this->response([], $res['message'], $res['code']);
        }

        return $this->response($res['data'], $res['message'], $res['code']);
    }

    /**
     * 兑换优惠券(任务系统接口)
     *
     */
    public function buguhuaExchangeCoupons(Request $Request)
    {
        $params = $Request->json()->all();

        $valida = $this->validateCheck($params, 'mobile,couponId,buguhuaNum,origin');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }
        $buguhuaService = new BuguhuaService();
        $buguhua        = $buguhuaService->getBuguhua(['mobile' => $params['mobile'], 'user_role' => 3]);

        if ($buguhua['data']['totalNum'] < $params['buguhuaNum']) {
            return $this->response([], '布谷花数量不足', 61005);
        }

        $minus = [
            'mobile'    => $params['mobile'],
            'origin'    => $params['origin'],
            'scenario'  => 7,
            'num'       => $params['buguhuaNum'],
            'uniqueId'  => randomKeys() . time(),
            'user_role' => 3
        ];

        $minres = $buguhuaService->minusBuguhua($minus);

        if ($minres['code'] == 200) {
            $res         = (new YouZanService())->youzanCouponTake(['mobile' => $params['mobile'], 'coupon_group_id' => $params['couponId']]);
            $res         = json_decode($res, TRUE);
            $couponModel = new MarketCouponReceiveLogModel();
            if (empty($res) || $res['code'] != '200' || $res['success'] != 'true') {
                Log::error('buguhuaExchangeCoupons-youzanCouponTake', $res);

                return $this->response([],'优惠券发放失败',61006);
            }

            $data = [
                'mobile'       => $params['mobile'],
                'coupon_id'    => $params['couponId'],
                'promocard_id' => $res['data']['promocard']['promocard_id'],
                'receive_type' => 2
            ];

            $couponModel->addData($data);
        }

        return $this->response([]);
    }
}