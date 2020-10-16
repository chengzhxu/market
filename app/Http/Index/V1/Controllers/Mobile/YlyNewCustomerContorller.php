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

class YlyNewCustomerContorller extends BaseController
{
    private $request;
    private $isMicroMessenger;

    public function __construct(Request $Request)
    {
        $this->request          = $Request;
        $this->isMicroMessenger = strpos($this->request->userAgent(), 'MicroMessenger') !== FALSE ? TRUE : FALSE;
        $requestUrl = urlencode($this->request->root() . $this->request->getRequestUri());

        if($this->isMicroMessenger && $this->request->ylyAuthUser['appid'] != config('yly.wxconfig.consumer.appId')){
            return (new MiddleMpAuthService())->auth($requestUrl);
        }

    }


    /**
     * 领劵入口
     * @return \Illuminate\Http\RedirectResponse|\Laravel\Lumen\Http\Redirector
     */
    public function kjnewCustomerRedirector()
    {
        var_dump($this->request->ylyAuthUser);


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

        $couponDetail = json_decode((new YouZanService())->youzanCouponDetail($goods['couponId']), TRUE);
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
            'detailUrl'        => $goods['detailUrl'],
            'newCustomerPrice' => $goods['newCustomerPrice'],
            'originPrice'      => $goods['originPrice'],
            'denominations'    => sprintf("%.2f", $couponDetail['data']['denominations'] / 100)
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
            if (isset($this->request->ylyAuthUser['phone'])) {
                $filter['mobile'] = $this->request->ylyAuthUser['phone'];
            } else {
                $filter['unionid'] = $this->request->ylyAuthUser['unionid'];
            }
        } else if (isset($this->request->ylyAuthUser['phone'])) {
            $filter['mobile'] = $this->request->ylyAuthUser['phone'];
        }


    }


}