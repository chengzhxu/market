<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\Base;
use App\Http\Index\V1\Models\MarketOrderGoodsModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;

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
     * @param array $order 订单信息
     * @return void
     */
    public function placeOrder($order)
    {
        if (
            (empty($order['accountId']) && empty($order['unionid'])) ||
            empty($order['goods']) ||
            empty($order['sourceCode']) ||
            !isset($this->sourceCodes[$order['sourceCode']])
        ) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $order, 'msg' => $msg]);
            return ['code' => 3000401, 'msg' => $msg];
        }

        $orderGoods = $order['goods'];
        unset($order['goods']);

        //订单不加分
        $orderNotAddXuefen = config("app.orderNotAddXuefen");
        if (!empty($orderNotAddXuefen)) {
            foreach ($orderNotAddXuefen as $field => $fiedlValue) {
                if (isset($order[$field]) && $order[$field] == $fiedlValue) {
                    $msg = '配置订单不加分';
                    Log::info(['data' => $order, 'msg' => $msg]);
                    return ['code' => 200, 'msg' => $msg];
                }
            }
        }

        //自购
        $consumerRoles = $this->getAgentRole($order['accountId'], $order['unionid']);
        if (!empty($consumerRoles)) {
            return $this->selfBuyAddFen($order, $orderGoods, $consumerRoles);
        }

        //DTC
        $dtcGoods = [];
        foreach ($orderGoods as $k => $goods) {
            if (in_array(config('app.wyethDTC.tag'), $goods['tag'])) {
                $dtcGoods = $goods;
                unset($orderGoods[$k]);
                break;
            }
        }

        if (!empty($dtcGoods)) {
            $res = $this->handleDTC($order, $dtcGoods);
            Log::info(['data' => $order, 'res' => $res, 'msg' => 'dtc商品学分']);
        }

        if (empty($orderGoods)) {
            return $res;
        }

        return $this->handlePlaceOrder($order, $orderGoods);
    }

    /**
     * 处理自购学分
     *
     * @param array $data
     * @param array $consumerRole
     * @return void
     */
    public function selfBuyAddFen($order, $orderGoods, $consumerRoles)
    {
        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        list($consumerRole, $accountId) = explode(":", $consumerRoles);
        $storeId = $this->getXueFenType($consumerRole, $order['sourceCode']);

        $remark = $this->sourceCodes[$order['sourceCode']] . '下单:' . $order['payment'] . ' 订单号：' . $order['ordeSn'];
        $userFen = [
            'orderno' =>  $order['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $order['sourceCode'],
            'store_id' => $storeId,
            'account_id' => $accountId
        ];

        foreach ($orderGoods as $goods) {
            $agentRoleFen = 'fen' . $consumerRole;
            if (!isset($goods[$agentRoleFen]) || $goods[$agentRoleFen] < 0) {
                Log::error(['data' => $order, 'param' => $order, 'msg' => '订单学分分值为0']);
                continue;
            }

            $userFen['operator'] = $goods['id'];
            $userFen['score'] = $goods[$agentRoleFen];
            $res = $this->addXuefen($userFen, 1);

            if (empty($res['code']) || $res['code'] != 200) {
                $msg = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
                $resData['fail']++;
                $isEffective = 0;
            } else {
                $msg = '学分添加成功';
                $resData['success']++;
                $isEffective = 1;
            }

            //记录日志
            $commissionUser = [
                'commission_time' => date("Y-m-d H:i:s"),
                'from_account_id' => $accountId,
                'log_id' => -1,
            ];
            $this->addOrderGoodsRecord($order, $goods, $commissionUser, $userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 处理DTC商品学分
     *
     * @param array $data
     * @param array $dtcGoods
     * @return void
     */
    public function handleDTC($order, $dtcGoods)
    {
        $paramUser = [
            'account_id' => isset($order['accountId']) ? $order['accountId'] : '',
            'unionid' => isset($order['unionid']) ? $order['unionid'] : '',
        ];

        $fields = ['from_account_id', 'commission_type', 'commission_shop', 'commission_id', 'source_code', 'agent_role', 'commission_time', 'log_id'];
        $dtc = (new MarketCommissionsModel())->getCommissionDTC($paramUser, $fields);

        if (empty($dtc)) {
            $msg = 'DTC未查到分销人';
            $commissionUser = [
                'commission_time' => '1970-01-01 00:00:00',
                'from_account_id' => '',
                'log_id' => 0,
            ];
            $this->addOrderGoodsRecord($order, $dtcGoods, $commissionUser, 0, 0, $msg);
            Log::info(['data' => $order, 'user' => $dtc, 'msg' => $msg]);
            return [
                'code' => 200,
                'data' => [],
                'msg' => $msg
            ];
        }

        $commissionTime = '';
        if (!empty($fenXiaoTime = config('app.fenXiaoTime'))) {
            $commissionTime = date("Y-m-d H:i:s", strtotime($fenXiaoTime));
        }

        if (!empty($commissionTime) && $commissionTime > $dtc->commission_time) {
            $msg = '分销过期';
            $this->addOrderGoodsRecord($order, $dtcGoods, (array) $dtc, 0, 0, $msg);
            Log::info(['data' => $order, 'user' => $dtc, 'msg' => $msg]);
            return [
                'code' => 200,
                'data' => [],
                'msg' => $msg
            ];
        }

        $agentRoleFen = 'fen' . $dtc->agent_role;
        $storeId = $this->getXueFenType($dtc->agent_role, $order['sourceCode']);
        $remark = $this->sourceCodes[$order['sourceCode']] . '下单:' . $order['payment'] . ' 订单号：' . $order['ordeSn'];

        $userFen = [
            'orderno' =>  $order['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $order['sourceCode'],
            'store_id' => $storeId,
            'account_id' => $dtc->from_account_id
        ];

        if (!isset($dtcGoods[$agentRoleFen])) {
            $msg = '订单商品学分类型未设置';
            $this->addOrderGoodsRecord($order, $dtcGoods, (array) $dtc, 0, 0, $msg);
            Log::error(['goods' => $dtcGoods, 'user' => $dtc,  'msg' => $msg]);
            return [
                'code' => 3000402,
                'data' => [],
                'msg' => $msg
            ];
        }

        $userFen['operator'] = $dtcGoods['id'];
        $userFen['score'] = $dtcGoods[$agentRoleFen];

        $res = $this->addXuefen($userFen, 1);

        if (empty($res['code']) || $res['code'] != 200) {
            $msg = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
            $isEffective = 0;
        } else {
            $msg = '学分添加成功';
            $isEffective = 1;
        }

        $this->addOrderGoodsRecord($order, $dtcGoods, (array) $dtc, $userFen['score'], $isEffective, $msg);

        return [
            'code' => empty($res['code']) || $res['code'] != 200 ? 3000403 : 200,
            'data' => [],
            'msg' => '学分添加结束'
        ];
    }

    /**
     * 添加订单日志记录
     *
     * @param array $order
     * @param array $goods
     * @param array $commissionUser
     * @param integer $totalJifen
     * @param integer $isEffective
     * @param string $msg
     * @return int
     */
    public function addOrderGoodsRecord($order, $goods, $commissionUser = [], $totalJifen = 0, $isEffective = 0, $msg = '')
    {
        $marketOrderGoodsModel  = new MarketOrderGoodsModel();
        $log  = [
            'goods_id' => $goods['id'],
            'goods_num' => $goods['num'],
            'order_sn' => $order['ordeSn'],
            'order_source' => $order['sourceCode'],
            'consumer_unionid' => isset($order['unionid']) ? $order['unionid'] : '',
            'consumer_account_id' => isset($order['accountId']) ? $order['accountId'] : '',
            'total_jifen' => !empty($totalJifen) ? $totalJifen : $goods['fenHCP'],
            'is_effective_commission' => $isEffective,
            'add_jifen_response' => $msg,
        ];

        if (!empty($commissionUser)) {
            $log['commission_time'] = $commissionUser['commission_time'];
            $log['doctor_account_id'] = $commissionUser['from_account_id'];
            $log['commission_log_id'] = $commissionUser['log_id'];
        }

        return $marketOrderGoodsModel->addData($log);
    }

    /**
     * 商城下单添加学分
     *
     * @param array $data
     * @return array
     */
    public function handlePlaceOrder($order, $orderGoods)
    {
        $paramUser = [
            'account_id' => isset($order['accountId']) ? $order['accountId'] : '',
            'unionid' => isset($order['unionid']) ? $order['unionid'] : '',
        ];

        $commissions = $this->getCommissionsByOrder($paramUser, $order['sourceCode']);
        $resData = [
            'success' => 0,
            'fail' => 0,
        ];

        foreach ($orderGoods as $goods) {
            if (empty($commissions)) {
                $resData['fail']++;

                $commissionUser = [
                    'commission_time' => '1970-01-01 00:00:00',
                    'from_account_id' => '',
                    'log_id' => 0,
                ];
                $this->addOrderGoodsRecord($order, $goods, $commissionUser, 0, 0, '无分销关系');
                continue;
            }

            $resUser = $this->getCommissionsUser($order['sourceCode'], $goods, $commissions);
            $user = $resUser['user'];
            $invalid = $resUser['invalid'];

            if (empty($user)) {
                $msg = isset($invalid['msg']) ? $invalid['msg'] : '';
                $commissionUser = [
                    'commission_time' => isset($invalid['commission_time']) ? $invalid['commission_time'] : '1970-01-01 00:00:00',
                    'from_account_id' => isset($invalid['from_account_id']) ? $invalid['from_account_id'] : 0,
                    'log_id' => isset($invalid['log_id']) ? $invalid['log_id'] : 0,
                ];
                $this->addOrderGoodsRecord($order, $goods, $commissionUser, 0, 0, $msg);
                $resData['fail']++;
                continue;
            }

            $agentRoleFen = 'fen' . $user->agent_role;
            $storeId = $this->getXueFenType($user->agent_role, $order['sourceCode']);
            $remark = $this->sourceCodes[$order['sourceCode']] . '金额:' . $order['payment'] . ' 订单:' . $order['ordeSn'] .' 商品:' . $goods['id'] . '数量：'. $goods['num'];

            $userFen = [
                'orderno' =>  $order['ordeSn'],
                'remark' =>  $remark,
                'module' =>  $order['sourceCode'],
                'store_id' => $storeId,
                'account_id' => $user->from_account_id,
                'operator' => $goods['id'],
                'score' => $goods[$agentRoleFen],
            ];
            $res = $this->addXuefen($userFen, 1);
            $resData['success']++;

            if (empty($res['code']) || $res['code'] != 200) {
                $msg = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
                $isEffective = 0;
            } else {
                $msg = '学分添加成功';
                $isEffective = 1;
            }

            $this->addOrderGoodsRecord($order, $goods, (array)$user, $userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 查询分销关系
     *
     * @param array $paramUser
     * @param string $sourceCode
     * @return void
     */
    public function getCommissionsByOrder($paramUser, $sourceCode)
    {
        //commission_type:4:id,3:tag,2:group,1:全场
        $fields = ['from_account_id', 'commission_type', 'commission_shop', 'commission_id', 'source_code', 'agent_role', 'commission_time', 'log_id'];
        $user = (new MarketCommissionsModel())->getCommissions($paramUser, '', $sourceCode, $fields);

        $data = [];
        foreach ($user as $v) {
            if (isset($data[$v->commission_type])) {
                $data[$v->commission_type][] = $v;
            } else {
                $data[$v->commission_type] = [$v];
            }
        }

        krsort($data);
        return $data;
    }

    /**
     * 查询分销人
     *
     * @param string $sourceCode
     * @param array $goods
     * @param array $commissions
     * @return array
     */
    public function getCommissionsUser($sourceCode, $goods, $commissions)
    {
        $commissionTypes = [1 => '', 2 => 'group', 3 => 'tag', 4 => 'id'];

        $commissionTime = '';
        if (!empty($fenXiaoTime = config('app.fenXiaoTime'))) {
            $commissionTime = date("Y-m-d H:i:s", strtotime($fenXiaoTime));
        }

        $user = [];
        $invalid = [];
        foreach ($commissions as $k => $val) {
            if (!isset($commissionTypes[$k])) {
                $msg = '未知分销类型';
                Log::error(['commission_type' => $k, 'msg' => $msg]);
                $invalid['msg'] = $msg;
                continue;
            }

            if (!empty($commissionTypes[$k])) {
                foreach ($val as $v) {
                    if ($sourceCode != $v->commission_shop) {
                        continue;
                    }

                    if (
                        (is_array($goods[$commissionTypes[$k]]) && in_array($v->commission_id, $goods[$commissionTypes[$k]])) ||
                        $goods[$commissionTypes[$k]] == $v->commission_id
                    ) {
                        if (!empty($commissionTime) && $commissionTime > $v->commission_time) {
                            $invalid = (array) $v;
                            $invalid['msg'] = '分销关系过期';
                        } else {
                            $user = $v;
                            break;
                        }
                    }
                }
            } else {
                $v = $val[0];
                if (!empty($commissionTime) && $commissionTime > $v->commission_time) {
                    $invalid = (array) $v;
                    $invalid['msg'] = '分销关系过期';
                } else {
                    $user = $v;
                }
            }

            if (!empty($user)) {
                break;
            }

            $invalid['msg'] = '未创建分销关系';
        }

        return [
            'user' => $user,
            'invalid' => $invalid
        ];
    }

    /**
     * 退单学分
     *
     * @param array $data
     * @return void
     */
    public function chargeback($order)
    {
        if (
            empty($order['sourceCode']) ||
            empty($order['payment']) ||
            empty($order['ordeSn']) ||
            empty($order['goods'])
        ) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $order, 'msg' => $msg]);
            return ['code' => 3000401, 'msg' => $msg];
        }

        //app不扣分
        if (isset($order['platform']) && $order['platform'] == 'merchant_3rd') {
            $msg = 'app订单不扣分';
            Log::error(['data' => $order, 'msg' => $msg]);
            return ['code' => 200, 'msg' => $msg];
        }

        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        $remark = $this->sourceCodes[$order['sourceCode']] . '退单:' . $order['payment'] . ' 订单号：' . $order['ordeSn'];
        $userFen = [
            'orderno' =>  $order['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $order['sourceCode'],
        ];

        $orderGoods = $order['goods'];
        unset($order['goods']);

        foreach ($orderGoods as $goods) {
            $jifenUser = $this->getShopXueFenAccountId($order['ordeSn'], $goods['id']);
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
                $msg = !empty($res['msg']) ? $res['msg'] : '退单失败';
                $resData['fail']++;
                $isEffective = 0;
            } else {
                $resData['success']++;
                $isEffective = 1;
                $msg = '退单成功';
            }

            $commissionUser = [
                'commission_time' => date("Y-m-d H:i:s"),
                'from_account_id' => $userFen['account_id'],
                'log_id' => 0,
            ];
            $this->addOrderGoodsRecord($order, $goods, $commissionUser, $userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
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
        //第一期不加学分
        return [
            'code' => 200
        ];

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
        $res = json_decode($resJson, true);

        if (empty($res['code']) || $res['code'] != 200) {
            Log::error(['param' => $data, 'res' => $res]);
        }

        return $res;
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