<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketUsersModel;
use App\Http\Index\V1\Models\MarketPendingOrderModel;
use Illuminate\Support\Facades\Log;

class DTC
{
    public function handle($param)
    {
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

    /**
     * 用户注册
     *
     * @param array $data 注册参数
     * @return void
     */
    public function register($data)
    {
        if (empty($data['mobile'])) {
            $msg = 'mobile空';
            Log::error(['param' => $data, $msg]);
            return ['code' => 3000110, 'msg' => $msg];
        }
        $type   = $data['type'] ?? MarketUsersModel::TYPE_WYETH;
        $mobile = $data['mobile'];

        $marketUsersModel = new MarketUsersModel();
        $user             = $marketUsersModel->findUserByMobile($mobile, '', $type);

        //已购买新客商品返回老客
        if (!empty($user) && $user->have_bought == 1) {
            $msg = 'already buy';
            Log::info(['mobile' => $mobile, 'msg' => $msg]);
            return ['code' => 200, 'msg' => $msg];
        }

        //未购买新客商品-》查询惠氏新客接口-》本地表新客状态对比-》有状态变动同步两个商城
        $result = $this->getWyethIsNewCustomer($mobile);

        if (empty($user) || $user->is_notify != 2 || $result['data']['isNew'] != $user->new_customer) {
            $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;
            $res           = $this->notifyShop($mobile, $isNewCustomer);

            $userData = [
                'account_id'   => isset($data['accountId']) ? $data['accountId'] : '',
                'nickname'     => isset($data['nickname']) ? $data['nickname'] : '',
                'mobile'       => $mobile,
                'origin'       => isset($data['origin']) ? $data['origin'] : '',
                'new_customer' => $result['data']['isNew'],
                'is_notify'    => $res == 1 ? 2 : 3
            ];

            if (empty($user)) {
                $marketUsersModel->addDataGetId($userData);
            } else {
                $marketUsersModel->updateDataKV(['mobile' => $mobile], $userData);
            }
        }

        return $result;
    }

    /**
     * 查询新客接口
     *
     * @param $mobile
     * @return \Illuminate\Http\JsonResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getIsWyethNewCustomer($mobile)
    {
        $marketUsersModel = new MarketUsersModel();
        $user             = $marketUsersModel->findUserByMobile($mobile);

        //已购买新客商品返回老客
        if (!empty($user) && $user->have_bought == 1) {
            return ['code' => 200, 'data' => ['is_new_customer' => 2]];
        }

        //未购买新客商品-》查询惠氏新客接口-》本地表新客状态对比-》有状态变动同步两个商城
        $result = $this->getWyethIsNewCustomer($mobile);

        if (empty($user) || $user->is_notify != 2 || $result['data']['isNew'] != $user->new_customer) {
            $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;
            $res           = $this->notifyShop($mobile, $isNewCustomer);

            $userData = [
                'mobile'       => $mobile,
                'new_customer' => $result['data']['isNew'],
                'is_notify'    => $res == 1 ? 2 : 3
            ];

            if (empty($user)) {
                $marketUsersModel->addDataGetId($userData);
            } else {
                $marketUsersModel->updateDataKV(['mobile' => $mobile], $userData);
            }
        }

        $result['data']['is_new_customer'] = $result['data']['isNew'];
        unset($result['data']['isNew']);
        return $result;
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
        $newCustomerUrl    = config('yly.wyeth.url_get_member_info_by_mobile_md5');
        $newCustomerParams = $this->buildWyethParams($mobile);

        $curlResult = httpPostUrlencoded($newCustomerUrl, $newCustomerParams, [], 1);
        if (isset($curlResult['error'])) {
            Log::error(['url' => $newCustomerUrl, 'params' => $newCustomerParams, 'res' => $curlResult]);
            return [
                'code' => 3000131,
                'data' => [
                    'isNew' => 2
                ],
                'msg'  => '调用惠氏接口错误'
            ];
        }

        $curlResult = xml2Json($curlResult);
        if (!isset($curlResult['Flag']) || !$curlResult['Flag']) {
            Log::error(['url' => $newCustomerUrl, 'params' => $newCustomerParams, 'res' => $curlResult]);
            return [
                'code' => 3000132,
                'data' => [
                    'isNew' => 2
                ],
                'msg'  => '惠氏新客接口解析失败'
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
     * 新客下单，同步新客标签
     *
     * @param [type] $data
     * @return void
     */
    public function placeOrder($data)
    {
        if (!isset($data['hasNewGoods']) || $data['hasNewGoods'] != 1) {
            return [
                'code' => 200,
                'msg'  => '订单不包含新客商品'
            ];
        }
        $type = $data['type'] ?? MarketUsersModel::TYPE_FEIHE;

        $marketUsersModel = new MarketUsersModel();
        try {
            $res = $marketUsersModel->updateUserHaveBought($data['mobile'], $type);
        } catch (\Exception $e) {
            Log::error(['msg' => $e->getMessage(), 'notice' => '更新新客是否下单失败,紧急处理:' . $data['mobile']]);
            return [
                'code' => 3000133,
                'msg'  => '更新新客状态失败'
            ];
        }

        if ($res != 1) {
            $msg = '更新新客是否下单异常:' . $data['mobile'];
            Log::error(['msg' => $msg]);
            return [
                'code' => 3000134,
                'msg'  => $msg
            ];
        }

        $res = $this->notifyShop($data['mobile'], 1);

        //更新通知状态
        $userData = ['is_notify' => $res == 1 ? 2 : 3];
        $marketUsersModel->updateDataKV(['mobile' => $data['mobile']], $userData);

        //查询惠氏接口，如果已经是老客，记录日志
        $result = $this->getWyethIsNewCustomer($data['mobile']);
        if ($result['data']['isNew'] != 1) {
            $orderData = [
                'order_sn'   => $data['ordeSn'],
                'origin'     => $data['sourceCode'],
                'account_id' => $data['accountId'],
                'mobile'     => $data['mobile'],
                'unionid'    => $data['unionid'],
                'pay_time'   => $data['payTime'],
                'status'     => 1,
            ];
            (new MarketPendingOrderModel())->addDataGetId($orderData);
        }

        return [
            'code' => 200,
            'data' => []
        ];
    }

    /**
     * 新客退单
     *
     * @param array $data
     * @return void
     */
    public function chargeback($data)
    {
        if (!isset($data['hasNewGoods']) || $data['hasNewGoods'] != 1) {
            return [
                'code' => 200,
                'msg'  => '订单不包含新客商品'
            ];
        }

        if (empty($data['chargebackTime'])) {
            $msg = '请确认是否为退单';
            Log::error(['data' => $data, 'notice' => $msg]);
            return [
                'code' => 3000135,
                'msg'  => $msg
            ];
        }
        $type = $data['type'] ?? MarketUsersModel::TYPE_FEIHE;

        $marketUsersModel = new MarketUsersModel();
        try {
            $res = $marketUsersModel->updateUserHaveNotBought($data['mobile'], $type);
        } catch (\Exception $e) {
            $msg = '更新新客是否退单失败:' . $data['mobile'];
            Log::error(['msg' => $e->getMessage(), 'notice' => $msg]);
            return [
                'code' => 3000133,
                'msg'  => $msg
            ];
        }

        $res = $this->notifyShop($data['mobile'], 0);

        //更新通知状态
        $userData = ['is_notify' => $res == 1 ? 2 : 3];
        $marketUsersModel->updateDataKV(['mobile' => $data['mobile']], $userData);
        return [
            'code' => 200,
            'data' => []
        ];
    }

    /**
     * 通知商城更新新客标签
     * TODO 同步有赞和人人是否要增加用户类型
     * @param string $mobile
     * @param integer $isNewCustomer
     * @param integer $i
     * @return void
     */
    private function notifyShop($mobile, $isNewCustomer, $i = 0)
    {
        $responseYouZanJson = $this->syncNewCustomerToYouZan($mobile, $isNewCustomer);
        $responseRenRenJson = $this->syncNewCustomerToRenRen($mobile, $isNewCustomer);
        $responseYouZan     = json_decode($responseYouZanJson, true);
        $responseRenRen     = json_decode($responseRenRenJson, true);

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
     * 构建惠氏新客接口的参数
     *
     * @param $mobile
     * @return array
     */
    private function buildWyethParams($mobile)
    {
        $ts    = time();
        $token = config('yly.wyeth.wyeth_token');
        $sig   = md5($token . $ts);

        $mobileTelMD5 = wyethMobileMD5($mobile);

        $jsonParameter = [
            "token"     => $token,
            "ts"        => $ts,
            "sig"       => $sig,
            "mobiletel" => $mobileTelMD5,
        ];

        return [
            "JsonParameter" => json_encode($jsonParameter)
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

        $apiName = $isNewCustomer ? 'youzan.scrm.tag.relation.add' : 'youzan.scrm.tag.relation.delete';

        $yzParams = [
            'apiName'    => $apiName,
            'apiVersion' => '4.0.0',
            'kdtId'      => config('yly.youzan.kdtId'),
            'params'     => [
                'account_type' => 'Mobile',
                'account_id'   => strval($mobile),
                'tags'         => [
                    ['tag_name' => $tagName]
                ]
            ]
        ];

        return httpPostJson($url, $yzParams);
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
            'mobile'          => $mobile,
            'is_new_customer' => $isNewCustomer
        ];

        return httpPostJson($url, $rrParams);
    }

    /**
     * 获取是否为新客
     * @param $mobile
     * @param string $type
     * @return array|\Illuminate\Http\JsonResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getIsNewCustomer($mobile, $type = '')
    {
        switch ($type) {
            case MarketUsersModel::TYPE_WYETH:
                // 惠氏
                $result = $this->getIsWyethNewCustomer($mobile);
                break;
            case MarketUsersModel::TYPE_FEIHE:
                // 飞鹤
                $result = ['code' => 403, 'msg' => '飞鹤接口暂未开通'];
                break;
            default:
                // 默认惠氏
                $result = $this->getIsWyethNewCustomer($mobile);  // 默认惠氏
        }
        return $result;
    }
}
