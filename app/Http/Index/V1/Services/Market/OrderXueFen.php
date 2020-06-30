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

        //订单不加分
        $orderNotAddXuefen = config("app.orderNotAddXuefen");
        if (!empty($orderNotAddXuefen)) {
            foreach ($orderNotAddXuefen as $field => $fiedlValue) {
                if (isset($data[$field]) && $data[$field] == $fiedlValue) {
                    $msg = '配置订单不加分';
                    Log::info(['data' => $data, 'msg' => $msg]);
                    return ['code' => 200, 'msg' => $msg];
                }
            }
        }

        //自购
        $consumerRoles = $this->getAgentRole($data['accountId'], $data['unionid']);
        if (!empty($consumerRoles)) {
            return $this->selfBuyAddFen($data, $consumerRoles);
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

        return $this->handlePlaceOrder($data);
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
    public function selfBuyAddFen($data, $consumerRoles)
    {
        $resData = [
            'success' => 0,
            'fail' => 0
        ];

        list($consumerRole, $accountId) = explode(":", $consumerRoles);
        $storeId = $this->getXueFenType($consumerRole, $data['sourceCode']);

        $remark = $this->sourceCodes[$data['sourceCode']] . '下单:' . $data['payment'] . ' 订单号：' . $data['ordeSn'];
        $userFen = [
            'orderno' =>  $data['ordeSn'],
            'remark' =>  $remark,
            'module' =>  $data['sourceCode'],
            'store_id' => $storeId,
            'account_id' => $accountId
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
                $msg = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
                Log::error(['data' => $data, 'res' => $res, 'msg' => $msg]);
                $resData['fail']++;
            } else {
                $msg = '学分添加成功';
                Log::info(['data' => $data, 'res' => $res, 'msg' => $msg]);
                $resData['success']++;
            }

            //记录日志
            (new MarketOrderGoodsModel())->addDataGetId([
                'goods_id' => $goods['id'],
                'goods_num' => $goods['num'],
                'order_sn' => $data['ordeSn'],
                'order_source' => $data['sourceCode'],
                'consumer_account_id' => $accountId,
                'total_jifen' => $userFen['score'],
                'commission_time' => date("Y-m-d H:i:s"),
                'doctor_account_id' => $accountId,
                'is_effective_commission' => 1,
                'add_jifen_response' => $msg
            ]);
        }

        return [
            'code' => 200,
            'data' => $resData,
            'msg' => '学分添加完成'
        ];
    }

    /**
     * 商城下单添加学分
     *
     * @param array $data
     * @return array
     */
    public function handlePlaceOrder($data)
    {
        $paramUser = [
            'account_id' => isset($data['accountId']) ? $data['accountId'] : '',
            'unionid' => isset($data['unionid']) ? $data['unionid'] : '',
        ];

        $commissions = $this->getCommissionsByOrder($paramUser, $data['sourceCode']);
        $marketOrderGoodsModel = new MarketOrderGoodsModel();

        $resData = [
            'success' => 0,
            'fail' => 0,
        ];
        foreach ($data['goods'] as $goods) {
            //记录日志
            $log = [
                'goods_id' => $goods['id'],
                'goods_num' => $goods['num'],
                'order_sn' => $data['ordeSn'],
                'order_source' => $data['sourceCode'],
                'consumer_unionid' => $data['unionid'],
                'consumer_account_id' => $data['accountId'],
            ];

            if (empty($commissions)) {
                $log['total_jifen'] = $goods['fenHCP'];
                $log['commission_time'] = '1970-01-01 00:00:00';
                $log['is_effective_commission'] = 0;
                $resData['fail']++;
                $marketOrderGoodsModel->addDataGetId($log);
                continue;
            }

            $resUser = $this->getCommissionsUser($data['sourceCode'], $goods, $commissions);
            $user = $resUser['user'];
            $invalid = $resUser['invalid'];

            if (!empty($user)) {
                //加分
                $agentRoleFen = 'fen' . $user->agent_role;
                $storeId = $this->getXueFenType($user->agent_role, $data['sourceCode']);
                $remark = $this->sourceCodes[$data['sourceCode']] . '下单:' . $data['payment'] . ' 订单号：' . $data['ordeSn'];

                $userFen = [
                    'orderno' =>  $data['ordeSn'],
                    'remark' =>  $remark,
                    'module' =>  $data['sourceCode'],
                    'store_id' => $storeId,
                    'account_id' => $user->from_account_id,
                    'operator' => $goods['id'],
                    'score' => $goods[$agentRoleFen],
                ];
                $res = $this->addXuefen($userFen, 1);
                $resData['success']++;

                if (empty($res['code']) || $res['code'] != 200) {
                    $msg = !empty($res['msg']) ? $res['msg'] : '学分添加失败';
                    Log::error(['data' => $data, 'res' => $res, 'msg' => $msg]);
                } else {
                    $msg = '学分添加成功';
                    Log::info(['data' => $data, 'res' => $res, 'msg' => $msg]);
                }

                $log['total_jifen'] = $userFen['score'];
                $log['commission_log_id'] = $user->log_id;
                $log['commission_time'] = $user->commission_time;
                $log['doctor_account_id'] = $user->from_account_id;
                $log['is_effective_commission'] = 1;
                $log['add_jifen_response'] = $msg;
            } else {
                $log['total_jifen'] = $goods['fenHCP'];
                $log['commission_log_id'] = isset($invalid['log_id']) ? $invalid['log_id'] : 0;
                $log['commission_time'] = isset($invalid['commission_time']) ? $invalid['commission_time'] : '1970-01-01 00:00:00';
                $log['doctor_account_id'] = isset($invalid['from_account_id']) ? $invalid['from_account_id'] : 0;
                $log['is_effective_commission'] = 0;
                $log['invalid_reason'] = isset($invalid['msg']) ? $invalid['msg'] : '';
                $resData['fail']++;
            }

            $marketOrderGoodsModel->addDataGetId($log);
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
                    if ($sourceCode == $v->commission_shop && $goods[$commissionTypes[$k]] == $v->commission_id) {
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