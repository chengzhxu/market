<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlyNewCustomerContorller.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/13 15:10
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Mobile;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Asset\CouponService;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Services\Common\MiddleMpAuthService;
use App\Http\Index\V1\Services\Customer\YlySercice;

class YlyNewCustomerContorller extends BaseController
{
    private $request;
    private $isMicroMessenger;

    public function __construct(Request $Request)
    {
        $this->request          = $Request;
        $this->isMicroMessenger = strpos($this->request->userAgent(), 'MicroMessenger') !== FALSE ? TRUE : FALSE;
        $requestUrl             = urlencode($this->request->root() . $this->request->getRequestUri());

        if ($this->isMicroMessenger) {
            if (empty($this->request->ylyAuthUser['appid']) || $this->request->ylyAuthUser['appid'] != config('yly.wxconfig.consumer.appId')) {
                (new MiddleMpAuthService())->auth($requestUrl);
            }
        }

    }


    /**
     * 领劵入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function kjnewCustomerRedirector()
    {
        $params = $this->request->input();

        if (empty($params['itemId'])) {
            return redirect(config('yly.youzan.home_page'));
        }

        $filter = ['goods_id' => $params['itemId']];

        if ($this->isMicroMessenger) {
            $filter['unionid'] = $this->request->ylyAuthUser['unionid'];
        } else if (isset($this->request->ylyAuthUser['accountId'])) {
            $filter['accountId'] = $this->request->ylyAuthUser['accountId'];
        }

        $goods = (new MiddleService)->getMarketSalesGoodsItem($params['itemId']);
        $log   = (new YlySercice())->getIsNewCustomer($filter);

        if ($log['code'] != 200 || $log['data']['isNew'] != 1) {
            header('Location: ' . $goods['detailUrl']);
            exit();
            // return redirect($goods['detailUrl']);
        }

        header('Location: ' . config('yly.doctor.web_host') . "/index.html#/shopCoupon?itemId={$params['itemId']}");
        exit();
        // return redirect(config('yly.doctor.web_host') . "/index.html#/shopCoupon?itemId={$params['itemId']}");
    }

    /**
     * 查询优惠券详情
     */
    public function getCouponInfo()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'itemId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $goods = (new MiddleService)->getMarketSalesGoodsItem($params['itemId']);

        $couponDetail = (new YouZanService())->youzanCouponDetail($goods['couponId']);
        $denominations = isset($couponDetail['data']['denominations']) ? $couponDetail['data']['denominations'] / 100 : 0;
        $filter       = ['coupon_id' => $goods['couponId']];
        if ($this->isMicroMessenger) {
            if (isset($this->request->ylyAuthUser['phone'])) {
                $filter['mobile'] = $this->request->ylyAuthUser['phone'];
            } else {
                $filter['unionid'] = $this->request->ylyAuthUser['unionid'];
            }
        } else if (isset($this->request->ylyAuthUser['phone'])) {
            $filter['mobile'] = $this->request->ylyAuthUser['phone'];
        }

        $log = (new CouponService())->getCouponReceiveLog($filter);

        $responseData = [
            'receiveStatus'    => $log ? 1 : 2,
            'itemId'           => $goods['itemId'],
            'couponId'         => $goods['couponId'],
            'title'            => $goods['title'],
            'picUrl'           => $goods['picUrl'],
            'picThumbUrl'      => $goods['picThumbUrl'],
            'detailUrl'        => $goods['detailUrl'],
            'newCustomerPrice' => $goods['newCustomerPrice'],
            'originPrice'      => $goods['price'],
            'denominations'    => sprintf("%.2f", $denominations)
        ];

        return $this->response($responseData);
    }

    /**
     * 立即领取优惠券
     */
    public function receiveCoupon()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params, 'couponId');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61001);
        }

        $filter = ['coupon_id' => $params['couponId']];
        if ($this->isMicroMessenger) {
            $filter['unionid'] = $this->request->ylyAuthUser['unionid'];
            $filter['openid']  = $this->request->ylyAuthUser['openid'];

            if (isset($this->request->ylyAuthUser['phone'])) {
                $filter['mobile'] = $this->request->ylyAuthUser['phone'];
            }
        } else if (isset($this->request->ylyAuthUser['phone'])) {
            $filter['mobile'] = $this->request->ylyAuthUser['phone'];
        }

        $res = (new CouponService())->couponReceive($filter);

        return $this->response([], $res['msg'], $res['code']);
    }


}