<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\Base;
use App\Http\Index\V1\Models\MarketOrderGoodsModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;
use App\Http\Index\V1\Models\MarketPcCommissionModel;
use App\Http\Index\V1\Models\MarketOrderXuefenFailModel;

class OrderXueFen extends Base
{
    protected $sourceCodes = [
        'ewei_shopv2'  => '101优选商城',
        'ehealth'      => '跨境商城',
        'xiongxiaomao' => '熊小猫商城',
        'app'          => 'app有赞',
        'APP'          => 'app有赞',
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
        if ( !empty($orderNotAddXuefen)) {
            foreach ($orderNotAddXuefen as $field => $fiedlValue) {
                if (isset($order[$field]) && $order[$field] == $fiedlValue) {
                    $msg = '白名单订单不加分';
                    Log::info(['data' => $order, 'msg' => $msg]);
                    foreach ($orderGoods as $goods) {
                        $this->addOrderGoodsRecord($order, $goods, ['commission_time' => '', 'from_account_id' => '', 'log_id' => -2], 0, 0, $msg);
                    }

                    return ['code' => 200, 'msg' => $msg];
                }
            }
        }

        //自购
        $accountId     = !empty($order['accountId']) ? $order['accountId'] : '';
        $unionid       = !empty($order['unionid']) ? $order['unionid'] : '';
        $consumerRoles = $this->getAgentRole($accountId, $unionid);
        if ( !empty($consumerRoles)) {
            return $this->selfBuyAddFen($order, $orderGoods, $consumerRoles);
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
            'fail'    => 0
        ];

        list($consumerRole, $accountId) = explode(":", $consumerRoles);
        $storeId = $this->getXueFenType($consumerRole, $order['sourceCode']);

        $remark  = $this->sourceCodes[$order['sourceCode']] . '下单:' . $order['payment'] . ' 订单号：' . $order['ordeSn'];
        $userFen = [
            'orderno'    => $order['ordeSn'],
            'remark'     => $remark,
            'module'     => $order['sourceCode'],
            'store_id'   => $storeId,
            'account_id' => $accountId
        ];

        foreach ($orderGoods as $goods) {
            $agentRoleFen = 'fen' . $consumerRole;
            if ( !isset($goods[$agentRoleFen]) || $goods[$agentRoleFen] < 0) {
                Log::error(['data' => $order, 'param' => $order, 'msg' => '订单学分分值为0']);
                continue;
            }

            $userFen['operator'] = $goods['oid'];
            $userFen['score']    = $goods[$agentRoleFen];
            $res                 = $this->addXuefen($userFen, 1);
            $this->addPcCommission($order, $goods, $accountId, $consumerRole);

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
                'log_id'          => -1,
            ];
            $this->addOrderGoodsRecord($order, $goods, $commissionUser, $userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg'  => '学分添加完成'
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
        $marketOrderGoodsModel = new MarketOrderGoodsModel();
        $log                   = [
            'goods_id'                => $goods['id'],
            'oid'                     => $goods['oid'],
            'goods_num'               => $goods['num'],
            'order_sn'                => $order['ordeSn'],
            'order_source'            => $order['sourceCode'],
            'consumer_unionid'        => isset($order['unionid']) ? $order['unionid'] : '',
            'consumer_account_id'     => isset($order['accountId']) ? $order['accountId'] : '',
            'total_jifen'             => !empty($totalJifen) ? $totalJifen : $goods['fenHCP'],
            'is_effective_commission' => $isEffective,
            'add_jifen_response'      => $msg,
            'pcmoney_amount'          => $goods['pcmoneyAmount'],
            'pro_pcmoney_amount'      => $goods['proPcmoneyAmount']
        ];

        if ( !empty($commissionUser)) {
            $log['commission_time']   = $commissionUser['commission_time'];
            $log['doctor_account_id'] = $commissionUser['from_account_id'];
            $log['commission_log_id'] = $commissionUser['log_id'];
        }

        if (isset($order['orderStatus'])) {
            $log['order_status'] = (int)$order['orderStatus'];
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
            'unionid'    => isset($order['unionid']) ? $order['unionid'] : '',
        ];

        $commissions = $this->getCommissionsByOrder($paramUser, $order['sourceCode']);
        $resData     = [
            'success' => 0,
            'fail'    => 0,
        ];

        foreach ($orderGoods as $goods) {
            if (empty($commissions)) {
                $resData['fail']++;

                $commissionUser = [
                    'commission_time' => '1970-01-01 00:00:00',
                    'from_account_id' => '',
                    'log_id'          => 0,
                ];
                $this->addOrderGoodsRecord($order, $goods, $commissionUser, 0, 0, '无分销关系');
                continue;
            }

            $resUser = $this->getCommissionsUser($order['sourceCode'], $goods, $commissions);
            $user    = $resUser['user'];
            $invalid = $resUser['invalid'];

            if (empty($user)) {
                $msg            = isset($invalid['msg']) ? $invalid['msg'] : '';
                $commissionUser = [
                    'commission_time' => isset($invalid['commission_time']) ? $invalid['commission_time'] : '1970-01-01 00:00:00',
                    'from_account_id' => isset($invalid['from_account_id']) ? $invalid['from_account_id'] : 0,
                    'log_id'          => isset($invalid['log_id']) ? $invalid['log_id'] : 0,
                ];
                $this->addOrderGoodsRecord($order, $goods, $commissionUser, 0, 0, $msg);
                $resData['fail']++;
                continue;
            }

            $agentRoleFen = 'fen' . $user->agent_role;
            $storeId      = $this->getXueFenType($user->agent_role, $order['sourceCode']);
            $remark       = $this->sourceCodes[$order['sourceCode']] . '金额:' . $order['payment'] . ' 订单:' . $order['ordeSn'] . ' 商品:' . $goods['id'] . '数量：' . $goods['num'];

            $userFen = [
                'orderno'    => $order['ordeSn'],
                'remark'     => $remark,
                'module'     => $order['sourceCode'],
                'store_id'   => $storeId,
                'account_id' => $user->from_account_id,
                'operator'   => $goods['oid'],
                'score'      => $goods[$agentRoleFen],
            ];
            $res     = $this->addXuefen($userFen, 1);
            $this->addPcCommission($order, $goods, $user->from_account_id, $user->agent_role);
            $resData['success']++;

            if (empty($res['code']) || $res['code'] != 200) {
                $msg         = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
                $isEffective = 0;
            } else {
                $msg         = '学分添加成功';
                $isEffective = 1;
            }

            $this->addOrderGoodsRecord($order, $goods, (array)$user, $userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg'  => '学分添加完成'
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
        $user   = (new MarketCommissionsModel())->getCommissions($paramUser, '', $sourceCode, $fields);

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
        if ( !empty($fenXiaoTime = config('app.fenXiaoTime'))) {
            $commissionTime = date("Y-m-d H:i:s", strtotime($fenXiaoTime));
        }

        $user    = [];
        $invalid = [];
        foreach ($commissions as $k => $val) {
            if ( !isset($commissionTypes[$k])) {
                $msg = '未知分销类型';
                Log::error(['commission_type' => $k, 'msg' => $msg]);
                $invalid['msg'] = $msg;
                continue;
            }

            if ( !empty($commissionTypes[$k])) {
                foreach ($val as $v) {
                    if ($sourceCode != $v->commission_shop) {
                        continue;
                    }

                    if (
                        (is_array($goods[$commissionTypes[$k]]) && in_array($v->commission_id, $goods[$commissionTypes[$k]])) ||
                        $goods[$commissionTypes[$k]] == $v->commission_id
                    ) {
                        if ( !empty($commissionTime) && $commissionTime > $v->commission_time) {
                            $invalid        = (array)$v;
                            $invalid['msg'] = '分销关系过期';
                        } else {
                            $user = $v;
                            break;
                        }
                    }
                }
            } else {
                $v = $val[0];
                if ( !empty($commissionTime) && $commissionTime > $v->commission_time) {
                    $invalid        = (array)$v;
                    $invalid['msg'] = '分销关系过期';
                } else {
                    $user = $v;
                }
            }

            if ( !empty($user)) {
                break;
            }

            $invalid['msg'] = '未创建分销关系';
        }

        return [
            'user'    => $user,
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

        //订单不加分
        $orderNotAddXuefen = config("app.orderNotAddXuefen");
        if ( !empty($orderNotAddXuefen)) {
            foreach ($orderNotAddXuefen as $field => $fiedlValue) {
                if (isset($order[$field]) && $order[$field] == $fiedlValue) {
                    $msg = '白名单订单不扣分';
                    Log::info(['data' => $order, 'msg' => $msg]);
                    foreach ($order['goods'] as $goods) {
                        $this->addOrderGoodsRecord($order, $goods, ['commission_time' => '', 'from_account_id' => '', 'log_id' => -3], 0, 0, $msg);
                    }

                    return ['code' => 200, 'msg' => $msg];
                }
            }
        }

        $resData = [
            'success' => 0,
            'fail'    => 0
        ];

        $remark  = $this->sourceCodes[$order['sourceCode']] . '退单:' . $order['payment'] . ' 订单号：' . $order['ordeSn'];
        $userFen = [
            'orderno' => $order['ordeSn'],
            'remark'  => $remark,
            'module'  => $order['sourceCode'],
        ];

        $orderGoods = $order['goods'];
        unset($order['goods']);

        foreach ($orderGoods as $goods) {
            $jifenUser = $this->getShopXueFenAccountId($order['ordeSn'], $goods['oid']);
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

            $this->subtractPcCommission($order, $goods);
            $userFen['operator']   = $goods['oid'];
            $userFen['account_id'] = $jifenUser['data']['account_id'];
            $userFen['store_id']   = $jifenUser['data']['store_id'];
            $userFen['score']      = $jifenUser['data']['num'];

            $res = $this->addXuefen($userFen, 0);
            if (empty($res['code']) || $res['code'] != 200) {
                $msg = !empty($res['msg']) ? $res['msg'] : '退单失败';
                $resData['fail']++;
                $isEffective = 0;
            } else {
                $resData['success']++;
                $isEffective = 1;
                $msg         = '退单成功';
            }

            $commissionUser = [
                'commission_time' => date("Y-m-d H:i:s"),
                'from_account_id' => $userFen['account_id'],
                'log_id'          => 0,
            ];
            $this->addOrderGoodsRecord($order, $goods, $commissionUser, -$userFen['score'], $isEffective, $msg);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg'  => '学分添加完成'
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
        //学分为0不调用
        if ($usersFen['score'] == 0) {
            return ['code' => 200];
        }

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

        $url          = config("app.ylyJiFen.host");
        $url          .= $isAdd == 1 ? config("app.ylyJiFen.storeRecord") : config("app.ylyJiFen.refundRecord");
        $data['sign'] = $this->xueFenSign($data, config("app.ylyJiFen.keySecret.yly_consumer"));
        $resJson      = httpPostJson($url, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res['code']) || $res['code'] != 200) {
            (new MarketOrderXuefenFailModel())->addData([
                'content' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'is_add'  => $isAdd
            ]);
            Log::error(['msg' => '添加学分失败', 'param' => $data, 'res' => $res]);
        }

        return $res;
    }

    /**
     * 添加pc佣金
     *
     * @param [type] $order
     * @param [type] $goods
     * @param [type] $userAccountId
     * @param [type] $agentRole
     * @return void
     */
    public function addPcCommission($order, $goods, $userAccountId, $agentRole)
    {
        $commissionMoney = 0;

        if ($agentRole == 'HCP') {
            if ( !empty($goods['pcmoneyAmount'])) {
                $commissionMoney = $goods['pcmoneyAmount'];
            } else if ( !empty($goods['pcmoneyRatio'])) {
                $commissionMoney = $goods['pcmoneyAmount'];
            }
        } else if ($agentRole == 'XiaoB') {
            if ( !empty($goods['proPcmoneyAmount'])) {
                $commissionMoney = $goods['proPcmoneyAmount'];
            } else if ( !empty($goods['proPcmoneyRatio'])) {
                $commissionMoney = $goods['proPcmoneyRatio'];
            }
        } else {
            Log::error(['param' => $order, 'agentRole' => $agentRole, 'msg' => '分销人角色未知']);

            return TRUE;
        }

        if ($commissionMoney == 0) {
            Log::info(['param' => $order, 'goods' => $goods, 'msg' => '分销金额为0']);

            return TRUE;
        }

        $data = [
            'order_sn'         => $order['ordeSn'],
            'goods_id'         => $goods['id'],
            'commission_money' => $commissionMoney,
            'user_account_id'  => $userAccountId,
            'agent_role'       => $agentRole,
            'source_origin'    => $order['sourceCode'],
        ];

        return (new MarketPcCommissionModel())->addData($data);
    }

    /**
     * 减去pc佣金
     *
     * @param [type] $order
     * @param [type] $goods
     * @return void
     */
    public function subtractPcCommission($order, $goods)
    {
        $pcCommission = (new MarketPcCommissionModel())->findData([
            'order_sn'      => $order['ordeSn'],
            'goods_id'      => $goods['id'],
            'source_origin' => $order['sourceCode']
        ]);

        if (empty($pcCommission)) {
            Log::error(['param' => $order, 'goods' => $goods, 'msg' => '未查到pc佣金']);

            return TRUE;
        }

        if ($pcCommission->commission_money < 0) {
            Log::info(['param' => $order, 'goods' => $goods, 'msg' => '已扣除pc佣金']);

            return TRUE;
        }

        $data = [
            'order_sn'         => $order['ordeSn'],
            'goods_id'         => $goods['id'],
            'commission_money' => -$pcCommission->commission_money,
            'user_account_id'  => $pcCommission->user_account_id,
            'agent_role'       => $pcCommission->agent_role,
            'source_origin'    => $order['sourceCode'],
        ];

        return (new MarketPcCommissionModel())->addData($data);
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
            'orderno'  => $orderno,
            'operator' => $operator,
        ];

        $url = config("app.ylyJiFen.host") . config("app.ylyJiFen.getShopXueFenAccountId");

        $resJson = httpPostJson($url, $data);

        return json_decode($resJson, TRUE);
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
        $stringSign     = md5(md5($stringSignTemp) . $nonceStr);

        return $stringSign;
    }

    public function getXueFenType($agentRole, $sourceCode)
    {
        $xueFenTypes = [
            'HCP'   => [
                'ewei_shopv2'  => 0,
                'ehealth'      => 19,
                'xiongxiaomao' => 33,
                'APP'          => 33,
                'app'          => 33,
            ],
            'XiaoB' => [
                'ewei_shopv2'  => 45,
                'ehealth'      => 47,
                'xiongxiaomao' => 48,
                'APP'          => 48,
                'app'          => 48,
            ]
        ];

        if (isset($xueFenTypes[$agentRole]) && isset($xueFenTypes[$agentRole][$sourceCode])) {
            return $xueFenTypes[$agentRole][$sourceCode];
        }

        return -1;
    }
}
