<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketNewCustomerModel;
use App\Http\Index\V1\Models\MarketPendingOrderModel;
use App\Http\Index\V1\Services\Customer\CustomerService;
use App\Http\Index\V1\Models\ConsumerModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Services\Asset\CouponService;
use App\Http\Index\V1\Services\Common\MiddleService;

class DTC
{
    public function handle($param)
    {
        if (empty($param['method']) || !in_array($param['method'], ['register', 'placeOrder', 'chargeback'])) {
            Log::error('dtc方法不存在', ['param' => $param, 'msg' => 'dtc方法不存在']);

            return -1;
        }

        if (empty($param['data']['mobile'])) {
            Log::error('mobile空', ['param' => $param, 'msg' => 'mobile空']);

            return -2;
        }

        return $this->{$param['method']}($param['data']);
    }

    /**
     * 用户注册
     * 这里根据用户类型循环注册，新增用户类型可重复执行此方法
     *
     * @param $data
     * @return array
     * @throws \Exception
     */
    public function register($data)
    {
        if (empty($data['mobile'])) {
            $msg = 'mobile空';
            Log::error($msg, ['param' => $data]);

            return ['code' => 3000110, 'msg' => $msg];
        }

        if (empty($data['mobile']) || !preg_match("/^1\d{10}$/", $data['mobile'])) {
            Log::error('register:手机号格式错误', ['mobile' => $data['mobile'], 'param' => $data]);

            return ['code' => 3005001, 'msg' => '手机号格式错误'];
        }

        $customerType = config('yly.customer.type');
        $mobile       = $data['mobile'];
        $openid       = !empty($data['openid']) ? $data['openid'] : '';
        $accountId    = !empty($data['accountId']) ? $data['accountId'] : '';

        $marketUsersModel = new MarketNewCustomerModel();
        foreach ($customerType as $type) {
            $user = $marketUsersModel->findUserByMobile($mobile, '', $type);

            //已购买新客商品返回老客
            if ( !empty($user) && $user->have_bought == 1) {
                $msg = 'already buy';
                Log::info($msg, ['mobile' => $mobile, 'msg' => $msg]);
                continue;
            }

            //未购买新客商品-》查询新客接口-》本地表新客状态对比-》有状态变动同步两个商城
            $service = new CustomerService($type);
            $result  = $service->class->getIsNewCustomer($mobile);

            if (empty($user) || !empty($openid) || $user->is_notify != 2 || $result['data']['isNew'] != $user->new_customer) {
                $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;

                if ($type == 'Mj') {
                    $youzan_fansid = !empty($user) ? $user->youzan_fansid : '';
                    $res           = $service->notifyShopV2($mobile, $isNewCustomer, 0, $youzan_fansid, config('yly.youzan.new_mj_customer_goods'), $openid,$accountId);
                } else {
                    $res = $service->notifyShop($mobile, $isNewCustomer);
                }

                $userData = [
                    'account_id'   => isset($data['accountId']) ? $data['accountId'] : '',
                    'nickname'     => isset($data['nickname']) ? $data['nickname'] : '',
                    'mobile'       => $mobile,
                    'origin'       => isset($data['origin']) ? $data['origin'] : '',
                    'new_customer' => $result['data']['isNew'],
                    'is_notify'    => $res == 1 ? 2 : 3,
                    'type'         => $type,
                ];

                if (empty($user)) {
                    $marketUsersModel->addDataGetId($userData);
                } else {
                    $marketUsersModel->updateDataKV(['mobile' => $mobile, 'type' => $type], $userData);
                }
            }
        }

        return ['code' => 200, 'msg' => '注册成功'];
    }

    /**
     * 同步新客接口
     *
     * @param $mobile
     * @param $type
     * @return array
     * @throws \Exception
     */
    public function syncNewCustomer($mobile, $type)
    {
        $marketUsersModel = new MarketNewCustomerModel();
        $user             = $marketUsersModel->findUserByMobile($mobile, '', $type);

        // 已购买新客商品返回老客
        if ( !empty($user) && $user->have_bought == 1) {
            return ['code' => 200, 'data' => ['is_new_customer' => 2]];
        }

        $account_id = !empty($user) ? $user->account_id : '';
        if(empty($user) || empty($user->account_id)){
            $middleUser = (new MiddleService())->getMiddleUserByMobile($mobile);
            $middleUser    = json_decode($middleUser, TRUE);

            if ( !empty($middleUser['code']) && $middleUser['code'] == 200 && !empty($middleUser['data']['id'])) {
                $account_id = $middleUser['data']['id'];
            }
        }

        // 未购买新客商品-》查询新客接口-》本地表新客状态对比-》有状态变动同步两个商城
        $service = new CustomerService($type);
        $result  = $service->class->getIsNewCustomer($mobile);

        if (empty($user) || $user->is_notify != 2 || $result['data']['isNew'] != $user->new_customer) {
            $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;
            if ($type == 'Mj') {
                $youzan_fansid = !empty($user) ? $user->youzan_fansid : '';
                $res           = $service->notifyShopV2($mobile, $isNewCustomer, 0, $youzan_fansid, config('yly.youzan.new_mj_customer_goods'),'',$account_id);
            } else {
                $res = $service->notifyShop($mobile, $isNewCustomer);
            }
            $userData = [
                'account_id'   => $account_id,
                'mobile'       => $mobile,
                'new_customer' => $result['data']['isNew'],
                'is_notify'    => $res == 1 ? 2 : 3,
                'type'         => $type,
            ];

            if (empty($user)) {
                $marketUsersModel->addDataGetId($userData);
            } else {
                $marketUsersModel->updateDataKV(['mobile' => $mobile, 'type' => $type], $userData);
            }
        }

        $result['data']['is_new_customer'] = $result['data']['isNew'];
        unset($result['data']['isNew']);

        return $result;
    }

    /**
     * 新客下单，同步新客标签
     *
     * @param $data
     * @return array
     * @throws \Exception
     */
    public function placeOrder($data)
    {
        if ( !$data['hasWyethNewGoods'] && !$data['hasMjNewGoods']) {
            return [
                'code' => 200,
                'msg'  => '订单不包含新客商品'
            ];
        }

        $marketUsersModel = new MarketNewCustomerModel();
        $fansId           = '';
        //无手机号有赞新客
        if (empty($data['mobile']) && ( !empty($data['unionid']) && !empty($data['fansId']))) {
            $user = $marketUsersModel->findUser(['unionid' => $data['unionid'], 'youzan_fansid' => $data['fansId']]);
            if (empty($user) || empty($user->mobile)) {
                $msg = '新客订单为未记录用户，请及时处理';
                Log::error($msg, ['param' => $data, $msg]);

                return ['code' => 3000140, 'msg' => $msg];
            }
            $fansId         = $data['fansId'];
            $data['mobile'] = $user->mobile;
        } else if ( !empty($data['mobile'])) {
            $user = $marketUsersModel->findUser(['mobile' => $data['mobile']]);
            if ( !empty($user) && !empty($user->youzan_fansid)) {
                $fansId = $user->youzan_fansid;
            }
        }

        if (empty($data['mobile'])) {
            $msg = '新客订单为mobile空，请及时处理';
            Log::error($msg, ['param' => $data, $msg]);

            return ['code' => 3000132, 'msg' => $msg];
        }

        if ($data['hasMjNewGoods'] == 1) {
            $data['type'] = 'Mj';
        } else if ($data['hasWyethNewGoods'] == 1) {
            $data['type'] = 'wyeth';
        }

        $service = new CustomerService($data['type'] ?? '');
        $type    = $service->type;

        try {
            $res = $marketUsersModel->updateUserHaveBought($data['mobile'], $type);
        } catch (\Exception $e) {
            Log::error('更新新客是否下单失败,紧急处理', ['msg' => $e->getMessage(), 'notice' => '更新新客是否下单失败,紧急处理:' . $data['mobile']]);

            return [
                'code' => 3000133,
                'msg'  => '更新新客状态失败'
            ];
        }

        if ($res != 1) {
            $msg = '更新新客是否下单异常:' . $data['mobile'];
            Log::error('更新新客是否下单异常', ['msg' => $msg]);

            return [
                'code' => 3000134,
                'msg'  => $msg
            ];
        }

        $accountId = !empty($data['accountId']) ? $data['accountId'] : '';
        if ($data['type'] = 'Mj') {
            $res = $service->notifyShopV2($data['mobile'], 0, 0, $fansId, config('yly.youzan.new_mj_customer_goods'),'',$accountId);
        } else {
            // 通知商城
            $res = $service->notifyShop($data['mobile'], 0, 0, $fansId);
        }

        // 更新通知状态
        $userData = ['is_notify' => $res == 1 ? 2 : 3];
        $marketUsersModel->updateDataKV(['mobile' => $data['mobile'], 'type' => $service->type], $userData);

        // 查询接口，如果已经是老客，记录日志
        $result = $service->class->getIsNewCustomer($data['mobile']);
        if ($result['data']['isNew'] != 1) {
            $orderData = [
                'order_sn'   => $data['ordeSn'],
                'origin'     => $data['sourceCode'],
                'account_id' => $data['accountId'] ?? '',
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
     * @param $data
     * @return array
     * @throws \Exception
     */
    public function chargeback($data)
    {
        if ( !$data['hasWyethNewGoods'] && !$data['hasMjNewGoods']) {
            return [
                'code' => 200,
                'msg'  => '订单不包含新客商品'
            ];
        }

        $marketUsersModel = new MarketNewCustomerModel();
        $fansId           = '';
        //无手机号有赞新客
        if (empty($data['mobile']) && ( !empty($data['unionid']) && !empty($data['fansId']))) {
            $user = $marketUsersModel->findUser(['unionid' => $data['unionid'], 'youzan_fansid' => $data['fansId']]);
            if (empty($user) || empty($user->mobile)) {
                $msg = '新客订单为未记录用户，请及时处理';
                Log::error($msg, ['param' => $data, $msg]);

                return ['code' => 3000140, 'msg' => $msg];
            }
            $fansId         = $data['fansId'];
            $data['mobile'] = $user->mobile;
        } else if ( !empty($data['mobile'])) {
            $user = $marketUsersModel->findUser(['mobile' => $data['mobile']]);
            if ( !empty($user) && !empty($user->youzan_fansid)) {
                $fansId = $user->youzan_fansid;
            }
        }

        if (empty($data['mobile'])) {
            $msg = 'mobile空';
            Log::info($msg, ['param' => $data, $msg]);

            return ['code' => 200, 'msg' => $msg];
        }

        if (empty($data['chargebackTime'])) {
            $msg = '请确认是否为退单';
            Log::error(['data' => $data, 'notice' => $msg]);

            return [
                'code' => 3000135,
                'msg'  => $msg
            ];
        }

        if ($data['hasMjNewGoods'] == 1) {
            $data['type'] = 'Mj';
        } else if ($data['hasWyethNewGoods'] == 1) {
            $data['type'] = 'wyeth';
        }
        $service = new CustomerService($data['type'] ?? '');
        $type    = $service->type;

        try {
            $marketUsersModel->updateUserHaveNotBought($data['mobile'], $type);
        } catch (\Exception $e) {
            $msg = '更新新客是否退单失败:' . $data['mobile'];
            Log::error(['msg' => $e->getMessage(), 'notice' => $msg]);

            return [
                'code' => 3000133,
                'msg'  => $msg
            ];
        }

        // 查询是否为新客
        $result        = $service->class->getIsNewCustomer($data['mobile'], $type);
        $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;
        if ($isNewCustomer == 1) { // 仅为新客时通知商城
            if ($data['type'] = 'Mj') {
                $tagName = config('yly.youzan.new_mj_customer_goods');
                $res     = $service->notifyShopV2($data['mobile'], 1, 0, $fansId, $tagName);
            } else {
                $res = $service->notifyShop($data['mobile'], $isNewCustomer, 0, $fansId);
            }

            // 更新通知状态
            $userData = [
                'is_notify'    => $res == 1 ? 2 : 3,
                'new_customer' => 1,
                'have_bought'  => 0,
            ];
            $marketUsersModel->updateDataKV(['mobile' => $data['mobile'], 'type' => $type], $userData);
        }

        return [
            'code' => 200,
            'data' => []
        ];
    }

    /**
     * 有赞新用户首次授权通过unionID查询是否为新客
     *
     * @param $param
     * @return array
     */
    public function youzanRegister($param)
    {
        if (empty($param['unionId']) || empty($param['fansId'])) {
            $msg = "unionId、fansId不能为空";

            return [
                'code' => 3000143,
                'msg'  => $msg
            ];
        }

        if (Redis::exists("market:couponReceive:{$param['unionId']}")) {
            $couponParams = json_decode(Redis::get("market:couponReceive:{$param['unionId']}"), TRUE);
            $takeRes      = (new CouponService())->couponReceive($couponParams);
            Log::info("market:couponReceive:{$param['unionId']}", $takeRes);
        }

        $consumer = (new ConsumerModel())->findConsumer(['unionid' => $param['unionId']], ['mobile', 'nickname', 'account_id']);
        Log::info($param['unionId'] . '_youzanRegister', ['consumer' => $consumer]);
        if (empty($consumer) || empty($consumer->mobile)) {
            return [
                'code' => 200,
                'data' => []
            ];
        }

        $customerType = config('yly.customer.type');
        foreach ($customerType as $type) {
            $marketUsersModel = new MarketNewCustomerModel();
            $user             = $marketUsersModel->findUserByMobile($consumer->mobile, ['account_id', 'mobile', 'is_notify', 'new_customer', 'have_bought', 'type', 'unionid', 'youzan_fansid'], $type);

            if (empty($user)) {
                $userData = [
                    'account_id'    => $consumer->account_id,
                    'nickname'      => $consumer->nickname,
                    'mobile'        => $consumer->mobile,
                    'origin'        => isset($param['origin']) ? $param['origin'] : '',
                    'new_customer'  => 2,
                    'is_notify'     => 1,
                    'unionid'       => $param['unionId'],
                    'youzan_fansid' => $param['fansId'],
                    'type'          => $type,
                ];

                $marketUsersModel->addDataGetId($userData);
            } else if (empty($user->unionid) || empty($user->youzan_fansid)) {
                $marketUsersModel->updateDataKV(
                    ['mobile' => $consumer->mobile, 'type' => $type],
                    ['unionid' => $param['unionId'], 'youzan_fansid' => $param['fansId']]
                );
            }

            if ( !empty($user) && $user->have_bought == 1) {
                return [
                    'code' => 200,
                    'data' => []
                ];
            }

            $service = new CustomerService($type);
            $result  = $service->class->getIsNewCustomer($consumer->mobile);
            if (empty($result['data']['isNew'])) {
                return [
                    'code' => 200,
                    'data' => []
                ];
            }

            if (empty($user) || empty($user->youzan_fansid) || $user->is_notify != 2 || $result['data']['isNew'] != $user->new_customer) {
                $isNewCustomer = $result['data']['isNew'] == 1 ? 1 : 0;

                if ($type == 'Mj') {
                    $tagName = config('yly.youzan.new_mj_customer_goods');
                    $res     = $service->notifyShopV2($consumer->mobile, $isNewCustomer, 0, $param['fansId'], $tagName);
                } else {
                    $res = $service->notifyShop($consumer->mobile, $isNewCustomer, 0, $param['fansId']);
                }

                $userData = [
                    'new_customer' => $result['data']['isNew'],
                    'is_notify'    => $res == 1 ? 2 : 3,
                    'type'         => $type,
                ];

                $marketUsersModel->updateDataKV(['mobile' => $consumer->mobile, 'type' => $type], $userData);
            }
        }

        return [
            'code' => 200,
            'data' => []
        ];
    }
}
