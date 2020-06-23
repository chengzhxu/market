<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCommissionsModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\Base;

class OrderXueFen extends Base
{
    protected $sourceCodes = [
        'ewei_shopv2' => '101优选商城',
        'ehealth' => '跨境商城',
        'xiongxiaomao' => '熊小猫商城',
    ];

    /**
     * 商城下单，计算学分
     *
     * @param array $data
     * @return void
     */
    public function placeOrder($data)
    {
        if (
            (empty($data['accountId']) && empty($data['unionid'])) ||
            empty($data['goods']) ||
            empty($data['sourceCode']) ||
            !isset($this->sourceCodes[$data['sourceCode']])
        ) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $data, 'msg' => $msg]);
            return ['code' => 3000401, 'msg' => $msg];
        }

        //app不加分
        if (isset($data['platform']) && $data['platform'] == 'merchant_3rd') {
            $msg = 'app订单不加分';
            Log::error(['data' => $data, 'msg' => $msg]);
            return ['code' => 200, 'msg' => $msg];
        }

        //DTC
        if (isset($data['hasNewGoods']) && $data['hasNewGoods'] == 1) {
            $dtcGoods = [];
            foreach ($data['goods'] as $k => $goods) {
                if (isset($goods['isNewcustomerGoods']) && $goods['isNewcustomerGoods'] == 1) {
                    $dtcGoods = $goods;
                    unset($data['goods'][$k]);
                    break;
                }
            }

            if (!empty($dtcGoods)) {
                $res = $this->handleDTC($data, $dtcGoods);
                Log::info(['data' => $data, 'res' => $res, 'msg' => 'dtc商品学分']);
            }

            if (empty($data['goods'])) {
                return $res;
            }
        }

        //自购
        $consumerRole = $this->getAgentRole($data['accountId'], $data['unionid']);
        if (!empty($consumerRole)) {
            return $this->selfBuyAddFen($data, $consumerRole);
        }


        return $this->handleOrderXueFen($data, 1);
    }

    /**
     * 处理DTC商品学分
     *
     * @param array $data
     * @param array $dtcGoods
     * @return void
     */
    public function handleDTC($data, $dtcGoods)
    {
        $parentUsers = $this->getCommissions($data);
        $msg = 'DTC未查到分销人';
        if (empty($parentUsers)) {
            Log::info(['data' => $data, 'user' => $parentUsers, 'msg' => $msg]);
            return [
                'code' => 200,
                'data' => [],
                'msg' => $msg
            ];
        }

        $dtc = [];
        foreach ($parentUsers as $user) {
            if ($user->commission_type == 5) {
                $dtc = $user;
            }
        }

        if (empty($dtc)) {
            Log::info(['data' => $data, 'user' => $parentUsers, 'msg' => $msg]);
            return [
                'code' => 200,
                'data' => [],
                'msg' => $msg
            ];
        }

        $agentRoleFen = 'fen' . $user->agent_role;
        $storeId = $this->getXueFenType($user->agent_role, $data['sourceCode']);
        $remark = $this->sourceCodes[$data['sourceCode']] . '下单:' . $data['payment'] . ' 订单号：' . $data['ordeSn'];

        $userFen = [
            'orderno' =>  $data['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $data['sourceCode'],
            'store_id' => $storeId,
            'account_id' => $user->from_account_id
        ];

        if (!isset($dtcGoods[$agentRoleFen])) {
            $msg = '订单商品学分类型未设置';
            Log::error(['goods' => $dtcGoods, 'user' => $user,  'msg' => $msg]);
            return [
                'code' => 3000402,
                'data' => [],
                'msg' => $msg
            ];
        }

        $userFen['operator'] = $dtcGoods['id'];
        $userFen['score'] = $dtcGoods[$agentRoleFen];

        $res = $this->addXuefen($userFen, 1);

        return [
            'code' => empty($res['code']) || $res['code'] != 200 ? 3000403 : 200,
            'data' => [],
            'msg' => '学分添加结束'
        ];
    }

    /**
     * 处理自购学分
     *
     * @param array $data
     * @param array $consumerRole
     * @return void
     */
    public function selfBuyAddFen($data, $consumerRole)
    {
        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        $storeId = $this->getXueFenType($consumerRole, $data['sourceCode']);

        $remark = $this->sourceCodes[$data['sourceCode']] . '下单:' . $data['payment'] . ' 订单号：' . $data['ordeSn'];
        $userFen = [
            'orderno' =>  $data['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $data['sourceCode'],
            'store_id' => $storeId,
            'account_id' => $data['accountId']
        ];

        foreach ($data['goods'] as $goods) {
            $agentRoleFen = 'fen' . $consumerRole;

            if (!isset($goods[$agentRoleFen]) || $goods[$agentRoleFen] < 0) {
                Log::error(['data' => $data, 'param' => $data, 'msg' => '订单学分分值为0']);
                continue;
            }

            $userFen['operator'] = $goods['id'];
            $userFen['score'] = $goods[$agentRoleFen];
            $res = $this->addXuefen($userFen, 1);
            if (empty($res['code']) || $res['code'] != 200) {
                Log::error(['data' => $data, 'res' => $res, 'msg' => '学分添加失败']);
                $resData['fail']++;
            } else {
                Log::info(['data' => $data, 'res' => $res, 'msg' => '学分添加完成']);
                $resData['success']++;
            }
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 退单学分
     *
     * @param array $data
     * @return void
     */
    public function chargeback($data)
    {
        if (
            empty($data['sourceCode']) ||
            empty($data['payment']) ||
            empty($data['ordeSn']) ||
            empty($data['goods'])
        ) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $data, 'msg' => $msg]);
            return ['code' => 3000401, 'msg' => $msg];
        }

        //app不扣分
        if (isset($data['platform']) && $data['platform'] == 'merchant_3rd') {
            $msg = 'app订单不扣分';
            Log::error(['data' => $data, 'msg' => $msg]);
            return ['code' => 200, 'msg' => $msg];
        }

        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        $remark = $this->sourceCodes[$data['sourceCode']] . '退单:' . $data['payment'] . ' 订单号：' . $data['ordeSn'];
        $userFen = [
            'orderno' =>  $data['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $data['sourceCode'],
        ];

        foreach ($data['goods'] as $goods) {
            $jifenUser = $this->getShopXueFenAccountId($data['ordeSn'], $goods['id']);
            if (empty($jifenUser) || $jifenUser['code'] != 200 || empty($jifenUser['data'])) {
                Log::error(['goods' => $goods, 'jifenUser' => $jifenUser, 'msg' => '未查到订单信息']);
                $resData['fail']++;
                continue;
            }

            if ($jifenUser['data']['num'] < 0) {
                Log::error(['goods' => $goods, 'jifenUser' => $jifenUser, 'msg' => '学分已扣']);
                $resData['fail']++;
                continue;
            }

            $userFen['operator'] = $goods['id'];
            $userFen['account_id'] = $jifenUser['data']['account_id'];
            $userFen['store_id'] = $jifenUser['data']['store_id'];
            $userFen['score'] = $jifenUser['data']['num'];

            $res = $this->addXuefen($userFen, 0);
            if (empty($res['code']) || $res['code'] != 200) {
                Log::error(['data' => $data, 'res' => $res, 'msg' => '学分添加失败']);
                $resData['fail']++;
            } else {
                Log::info(['data' => $data, 'res' => $res, 'msg' => '学分添加完成']);
                $resData['success']++;
            }
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 学分处理
     *
     * @param array $data
     * @param integer $placeOrder
     * @return void
     */
    public function handleOrderXueFen($data, $placeOrder = 1)
    {
        //订单分销人
        $fenXiaoUsers =  $this->getFenXiaoUsers($data);
        if (!empty($fenXiaoUsers['code'])) {
            return $fenXiaoUsers;
        }

        $usersFen = $this->calculateXuefen($data, $fenXiaoUsers);

        if (empty($usersFen)) {
            $msg = '订单分销人学分为空';
            Log::info(['data' => $data, 'msg' => $msg]);
            return [
                'code' => 200,
                'data' => [],
                'msg' => $msg
            ];
        }

        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        foreach ($usersFen as $userFen) {
            if (empty($userFen['goods'])) {
                continue;
            }

            foreach ($userFen['goods'] as $goods) {
                if ($goods['score'] < 0) {
                    Log::error(['user' => $userFen, 'param' => $data, 'msg' => '订单学分分值为0']);
                    continue;
                }

                $orderHandle = $placeOrder == 1 ? '下单' : '退单';
                $remark = $this->sourceCodes[$data['sourceCode']] . $orderHandle . ':' . $data['payment'] . ' 订单号：' . $data['ordeSn'];
                $userFen['orderno'] = $data['ordeSn'];
                $userFen['remark'] = $remark;
                $userFen['module'] = $data['sourceCode'];
                $userFen['operator'] = $goods['goodsId'];
                $userFen['score'] = $goods['score'];

                $res = $this->addXuefen($userFen, $placeOrder);
                if (empty($res['code']) || $res['code'] != 200) {
                    Log::error(['data' => $data, 'res' => $res, 'msg' => '学分添加失败']);
                    $resData['fail']++;
                } else {
                    Log::info(['data' => $data, 'res' => $res, 'msg' => '学分添加完成']);
                    $resData['success']++;
                }
            }
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 查询分销人
     *
     * @param array $param
     * @return void
     */
    public function getCommissions($param)
    {
        //找到分销人24h，计算学分
        $marketCommissionsModel = new MarketCommissionsModel();
        $commissionTime = '';
        if (!empty($fenXiaoTime = config('app.fenXiaoTime'))) {
            $commissionTime = date("Y-m-d H:i:s", strtotime($fenXiaoTime));
        }

        $paramUser = [
            'account_id' => isset($param['accountId']) ? $param['accountId'] : '',
            'unionid' => isset($param['unionid']) ? $param['unionid'] : '',
        ];

        $fields = ['from_account_id', 'commission_type', 'commission_shop', 'commission_id', 'source_code', 'agent_role'];
        $parentUsers = $marketCommissionsModel->getCommissions($paramUser, $commissionTime, $param['sourceCode'], $fields);
        if (empty($parentUsers)) {
            Log::info(['param' => $param, 'time' => $commissionTime, 'msg' => 'no parent']);
        }

        return $parentUsers;
    }

    /**
     * 处理分销人学分类型
     *
     * @param array $param
     * @return void
     */
    public function getFenXiaoUsers($param)
    {
        $parentUsers = $this->getCommissions($param);
        if (empty($parentUsers)) {
            return ['code' => 200, 'data' => []];
        }

        $fenXiaoUsers = [];
        foreach ($parentUsers as $user) {
            if (isset($fenXiaoUsers[$user->commission_type][$user->from_account_id])) {
                $fenXiaoUsers[$user->commission_type][$user->from_account_id]['commission'][$user->commission_shop][] = $user->commission_id;
                continue;
            }

            $agentRole = $user->agent_role;
            $storeId = $this->getXueFenType($agentRole, $param['sourceCode']);
            if ($storeId < 0) {
                Log::error(['user' => $user, 'param' => $param, 'msg' => '未查到订单学分类型']);
                continue;
            }

            $commission =  !empty($user->commission_id) ? [$user->commission_shop => [$user->commission_id]] : [];

            $data = [
                'storeId' => $storeId,
                'accountId' => $user->from_account_id,
                'agentRole' => $agentRole,
                'commission' => $commission
            ];

            $fenXiaoUsers[$user->commission_type][$user->from_account_id] = $data;
        }

        return $fenXiaoUsers;
    }

    /**
     * 计算学分
     *
     * @param array $param
     * @param array $fenXiaoUsers
     * @return void
     */
    public function calculateXuefen($param, $fenXiaoUsers)
    {
        $commissionTypeHandle = [
            1 => '',
            2 => 'group',
            3 => 'tag',
            4 => 'id'
        ];

        //处理订单商品
        krsort($fenXiaoUsers);
        $usersFen = [];
        foreach ($param['goods'] as $goods) {
            foreach ($fenXiaoUsers as $commissionType => $users) {
                $i = 0;
                if (!isset($commissionTypeHandle[$commissionType])) {
                    Log::error(['type' => $commissionType,  'msg' => '未设置学分类型处理']);
                    continue;
                }

                if (empty($users)) {
                    continue;
                }

                foreach ($users as $user) {
                    if (!isset($usersFen[$user['accountId']])) {
                        $usersFen[$user['accountId']] = [
                            'goods' => [],
                            'store_id' => $user['storeId'],
                            'account_id' => $user['accountId'],
                        ]; //fenHCP fenXiaoB
                    }

                    $agentRoleFen = 'fen' . $user['agentRole'];

                    if (!isset($goods[$agentRoleFen])) {
                        Log::error(['goods' => $param, 'user' => $user,  'msg' => '订单商品学分类型未设置']);
                        continue;
                    }

                    if (empty($user['commission'])) {
                        $usersFen[$user['accountId']]['goods'][] = [
                            'goodsId' => $goods['id'],
                            'score' => $goods[$agentRoleFen]
                        ];
                        $i = 1;
                        break;
                    }

                    if (!isset($goods[$commissionTypeHandle[$commissionType]])) {
                        continue;
                    }

                    foreach ($user['commission'] as $sourceCode => $commission) {
                        if ($param['sourceCode'] != $sourceCode) {
                            continue;
                        }

                        if (in_array($goods[$commissionTypeHandle[$commissionType]], $commission)) {
                            $usersFen[$user['accountId']]['goods'][] = [
                                'goodsId' => $goods['id'],
                                'score' => $goods[$agentRoleFen]
                            ];
                            $i = 1;
                            break;
                        }
                    }

                    if ($i == 1) {
                        break;
                    }
                }

                if ($i == 1) {
                    break;
                }
            }
        }

        return $usersFen;
    }

    /**
     * 添加学分记录
     *
     * @param array $usersFen
     * @param integer $isAdd
     * @return void
     */
    public function addXuefen($usersFen, $isAdd = 1)
    {
        $data = [
            'key'        => 'yly_consumer',
            'nonce_str'  => rand(10000, 99999),
            'account_id' => $usersFen['account_id'],
            'store_id'   => $usersFen['store_id'],
            'score'      => $usersFen['score'],
            'module'     => $usersFen['module'],
            'orderno'    => $usersFen['orderno'],
            'remark'     => $usersFen['remark'],
            'operator'   => $usersFen['operator'],
        ];

        $url = config("app.ylyJiFen.host");
        $url .= $isAdd == 1 ? config("app.ylyJiFen.storeRecord") : config("app.ylyJiFen.refundRecord");
        $data['sign'] = $this->xueFenSign($data, config("app.ylyJiFen.keySecret.yly_consumer"));
        $resJson = httpPostJson($url, $data);
        return json_decode($resJson, true);
    }

    /**
     * 获取学分
     *
     * @param string $orderno
     * @param string $operator
     * @return void
     */
    public function getShopXueFenAccountId($orderno, $operator)
    {
        $data = [
            'orderno'    => $orderno,
            'operator'   => $operator,
        ];

        $url = config("app.ylyJiFen.host").config("app.ylyJiFen.getShopXueFenAccountId");

        $resJson = httpPostJson($url, $data);
        return json_decode($resJson, true);
    }


    public function xueFenSign($params, $secret)
    {
        $params = array_filter($params, function ($item) {
            return (is_null($item) || $item === '') ? FALSE : TRUE;
        });

        $nonceStr = $params['nonce_str'];

        ksort($params);
        $stringA = '';
        $glue    = '';

        foreach ($params as $k => $v) {
            $stringA .= $glue . $k . '=' . $v;
            $glue    = '&';
        }

        $stringSignTemp = $stringA . '&secret=' . $secret;
        $stringSign = md5(md5($stringSignTemp) . $nonceStr);

        return $stringSign;
    }

    public function getXueFenType($agentRole, $sourceCode)
    {
        $xueFenTypes = [
            'HCP' => [
                'ewei_shopv2' => 0,
                'ehealth' => 19,
                'xiongxiaomao' => 33,
            ],
            'XiaoB' => [
                'ewei_shopv2' => 45,
                'ehealth' => 47,
                'xiongxiaomao' => 48,
            ]
        ];

        if (isset($xueFenTypes[$agentRole]) && isset($xueFenTypes[$agentRole][$sourceCode])) {
            return $xueFenTypes[$agentRole][$sourceCode];
        }

        return -1;
    }
}