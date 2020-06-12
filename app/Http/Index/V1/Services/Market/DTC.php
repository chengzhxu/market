<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketWyethUsersModel;
use Illuminate\Support\Facades\Log;

class DTC implements MarketInterface
{
    //$param = ['method' => 'register', 'data' => []]
    public function handle($param) {
        if (empty($param['method']) || !in_array($param['method'], ['register', 'placeOrder', 'chargeback'])) {
            Log::error(['param' => $param, 'msg' => 'dtc方法不存在']);
            return -1;
        }

        if (empty($param['data']['mobile'])) {
            Log::error(['param' => $param, 'msg' => 'mobile空']);
            return -2;
        }

        return $this->{$param['method']}($param['data']);
    }

    public function register($data)
    {
        return $this->getWyethNewCustomer($data['mobile'], $data);
    }

    //查询惠氏新老客接口
    public function getWyethNewCustomer($mobile, $data = [])
    {
        $marketWyethUsersModel = new MarketWyethUsersModel();
        $user = $marketWyethUsersModel->findUserByMobile($mobile);
        //已购买新客商品返回老客
        if (!empty($user) && $user['have_bought'] == 1) {
            Log::info(['mobile' => $mobile, 'msg' => 'already buy']);
            return 2;
        }

        //未购买新客商品-》查询惠氏新客接口-》本地表新客状态对比-》有状态变动同步两个商城
        $result = $this->getWyethIsNewCustomer($mobile);
        if (empty($user) || $result['data']['isNew'] != $user['new_customer']) {
            $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;

            $userData = [
                'account_id' => isset($data['account_id']) ? $data['account_id'] : '',
                'nickname' => isset($data['nickname']) ? $data['nickname'] : '',
                'mobile' => $mobile,
                'origin' => isset($data['origin']) ? $data['origin'] : '',
                'new_customer' => $result['data']['isNew'],
            ];
            if (empty($user)) {
                $res = $marketWyethUsersModel->addDataGetId($userData);
            } else {
                $res = $marketWyethUsersModel->updateData(['mobile' => $mobile], $userData);
            }

            if ($res) {
                $this->notifyShop($mobile, $isNewCustomer);
            }
            return $result['data']['isNew'];
        }

        return 2;
    }


    //下单
    public function placeOrder($data)
    {
        $marketWyethUsersModel = new MarketWyethUsersModel();
        //是否包含新客商品字段

        //App\Http\Index\V1\Services\RenRenService()->getNewCustomerGoods()


        //更新表状态
        $res = $marketWyethUsersModel->updateUserHaveBought($data['mobile']);
        if ($res == 1) {
            $this->notifyShop($data['mobile'], 1);
        }
    }

    //退单
    public function chargeback($data)
    {
        $marketWyethUsersModel = new MarketWyethUsersModel();
        //更新表状态;当天退单更新为新客
        $res = $marketWyethUsersModel->updateUserHaveNotBought($data['mobile']);
        if ($res == 1) {
            $this->notifyShop($data['mobile'], 1);
        }
    }

    //商城接口幂等、重试
    private function notifyShop($mobile, $isNewCustomer, $i = 0)
    {
        $responseYouZan = $this->syncNewCustomerToYouZan($mobile, $isNewCustomer);
        $responseRenRen = $this->syncNewCustomerToRenRen($mobile, $isNewCustomer);

        if (
            !empty($responseYouZan['code']) &&
            !empty($responseRenRen['code']) &&
            $responseYouZan['code'] == 200 &&
            $responseRenRen['code'] == 200
        ) {
            return 1;
        }

        if ($i < 1) {
            sleep(1);
            $i++;
            return $this->notifyShop($mobile, $isNewCustomer, $i);
        }

        Log::error(['mobile' => $mobile, 'YouZan' => $responseYouZan, 'RenRen' => $responseRenRen, 'msg' => '通知商城失败']);
        return 0;
    }


    /**
     * 获取惠氏新客
     *
     * @param $mobile
     * @return array isNew 1:新客，2:老客
     *
     */
    public function getWyethIsNewCustomer($mobile)
    {
        $newCustomerUrl =  config('yly.wyeth.url_get_member_info_by_mobile_md5');
        $newCustomerParams = $this->buildWyethParams($mobile);

        $curlResult = curlPostForm($newCustomerUrl, $newCustomerParams);
        if (isset($curlResult['error'])) {
            Log::error(['url' => $newCustomerUrl, 'params' => $newCustomerParams, 'res' => $curlResult]);
            return [
                'code' => 3000031,
                'data' => [
                    'isNew' => 2
                ],
                'msg' => '调用惠氏接口错误'
            ];
        }

        $curlResult = xml2Json($curlResult);
        if (!isset($curlResult['Flag']) || !$curlResult['Flag']) {
            Log::error(['url' => $newCustomerUrl, 'params' => $newCustomerParams, 'res' => $curlResult]);
            return [
                'code' => 3000032,
                'data' => [
                    'isNew' => 2
                ],
                'msg' => '惠氏新客接口解析失败'
            ];
        }

        return [
            'code' => 200,
            'data' => [
                'isNew' => isset($curlResult['isgaoman']) && $curlResult['isgaoman'] == 0 ? 1 : 2
            ]
        ];
    }

    /**
     * 构建惠氏新客接口的参数
     *
     * @param $mobile
     * @return array
     */
    private function buildWyethParams($mobile)
    {
        $ts = time();
        $token = config('yly.wyeth.wyeth_token');
        $sig = md5($token . $ts);

        $mobileTelMD5 = wyethMobileMD5($mobile);

        $jsonParameter = [
            "token"     => $token,
            "ts"        => $ts,
            "sig"       => $sig,
            "mobiletel" => $mobileTelMD5,
        ];

        return [
            "JsonParameter" => \GuzzleHttp\json_encode($jsonParameter)
        ];
    }

    /**
     * 同步新客到有赞
     *
     * @param $mobile
     * @param $isNewCustomer
     */
    public function syncNewCustomerToYouZan($mobile, $isNewCustomer)
    {
        $tagName = config('yly.youzan.new_customer_tag');

        $url = config('yly.youzan.api_url');

        $apiName =  $isNewCustomer ? 'youzan.scrm.tag.relation.add' : 'youzan.scrm.tag.relation.delete';

        $yzParams = [
            'apiName' => $apiName,
            'apiVersion' => '4.0.0',
            'kdtId' => config('yly.youzan.kdtId'),
            'params' => [
                'account_type' => 'Mobile',
                'account_id' => strval($mobile),
                'tags' => [
                    ['tag_name' => $tagName]
                ]
            ]
        ];

        return curlPost($url, $yzParams);
    }

    /**
     * 同步新客到人人商城
     *
     * @param $mobile
     * @param $isNewCustomer
     */
    public function syncNewCustomerToRenRen($mobile, $isNewCustomer)
    {
        $url = config('yly.renren.api_new_customer_url');

        $rrParams = [
            'mobile' => $mobile,
            'is_new_customer' => $isNewCustomer
        ];

        return curlPost($url, $rrParams);
    }
}
