<?php

namespace App\Http\Index\V1\Services;

use App\Http\Index\V1\Models\MarketCommissionsModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class OrderXueFen implements MarketInterface
{
    public function handle($param) {
        if (empty($param['method']) || !in_array($param['method'], ['placeOrder', 'chargeback'])) {
            Log::error(['param' => $param, 'msg' => 'method error']);
            return -1;
        }

        return $this->{$param['method']}($param['data']);
    }

    //下单
    public function placeOrder($data)
    {
        $usersFen = $this->calculateXuefen($data);
        if (empty($usersFen)) {
            return 1;
        }

        foreach ($usersFen as $userFen) {
            if ($userFen['score'] < 1) {
                Log::error(['user' => $userFen, 'param' => $data, 'msg' => '订单学分分值为0']);
                continue;
            }

            $this->addXuefen($userFen, 1);
        }

        return 1;
    }

    //退单
    public function chargeback($data)
    {
        $usersFen = $this->calculateXuefen($data);
        if (empty($usersFen)) {
            return 1;
        }

        foreach ($usersFen as $userFen) {
            if ($userFen['score'] < 1) {
                Log::error(['user' => $userFen, 'param' => $data, 'msg' => '订单学分分值为0']);
                continue;
            }

            $this->addXuefen($userFen, 0);
        }

        return 1;
    }

    //计算学分
    public function calculateXuefen($param)
    {
        //'payTime' => '2020-06-11 00:00:00' //必传
        if ((empty($param['accountId']) && empty($param['unionid'])) || empty($param['goods'])) {
            Log::error(['param' => $param, 'msg' => '订单学分用户信息不全']);
            return [];
        }

        //找到分销人24h，计算学分
        $marketCommissionsModel = new MarketCommissionsModel();
        $commissionTime = strtotime("-24 hours");
        $paramUser = [
            'accountId' => isset($param['accountId']) ? $param['accountId'] : '',
            'unionid' => isset($param['unionid']) ? $param['unionid'] : '',
        ];

        $fields = ['from_account_id', 'commission_type', 'commission_id', 'source_code', 'agent_role'];
        $parentUsers = $marketCommissionsModel->getCommissions($paramUser, $commissionTime, $fields);

        if (empty($parentUsers)) {
            Log::info(['param' => $param, 'time' => $commissionTime, 'msg' => 'no parent']);
            return [];
        }

        $userXuefenGoods = [];
        $userXuefenAll = [];
        foreach ($parentUsers as $user) {
            if (isset($userXuefenGoods[$user->from_account_id])) {
                $userXuefenGoods[$user->from_account_id]['goodsId'] = $user->commission_id;
                continue;
            }

            $agentRole = !empty($user->agent_role) ? $user->agent_role : $this->getAgentRole($user->from_account_id);
            $storeId = $this->getXueFenType($agentRole, $param['sourceCode']);
            if ($storeId < 0) {
                Log::error(['user' => $user, 'param' => $param, 'msg' => '未查到订单学分类型']);
                continue;
            }

            $data = [
                'score' => 0,
                'store_id' => $storeId,
                'account_id' => $user->from_account_id,
                'remark' => $param['ordeSn'],
                'agent_role' => $agentRole
            ];

            if (!empty($user->commission_id)) {
                $data['goodsId'] = [$user->commission_id];
                $userXuefenGoods[$user->from_account_id] = $data;
            } else {
                $userXuefenAll[$user->from_account_id] = $data;
            }
        }

        if (empty($userXuefen)) {
            return [];
        }

        //处理订单商品
        $usersFen = [];
        foreach ($param['goods'] as $goods) {
            if (!empty($userXuefenGoods)) {
                $is = 0;
                foreach ($userXuefenGoods as $k => $user) {
                    if (!in_array($goods['id'], $user['goodsId'])) {
                        continue;
                    }

                    if (!isset($usersFen[$k])) {
                        $usersFen[$k] = $user;
                        $usersFen[$k]['score'] = $goods[$user['agent_role']]; //fenHCP fenXiaoB
                    } else {
                        $usersFen[$k]['score'] += $goods[$user['agent_role']];
                    }

                    $is = 1;
                }

                if ($is == 1) {
                    continue;
                }
            }

            if (!empty($userXuefenAll)) {
                foreach ($userXuefenAll as $k => $user) {
                    if (!isset($usersFen[$k])) {
                        $usersFen[$k] = $user;
                        $usersFen[$k]['score'] = $goods[$user['agent_role']];
                    } else {
                        $usersFen[$k]['score'] += $goods[$user['agent_role']];
                    }
                }
            }
        }

        if (empty($usersFen)) {
            return [];
        }

        return $usersFen;
    }

    //添加学分记录
    public function addXuefen($usersFen, $isAdd = 1)
    {
        $data = [
            'store_id' => 0,
            'account_id' => $usersFen['account_id'],
            'score'     => $isAdd == 1 ? $usersFen['score'] : -$usersFen['score'],
            'remark' => $usersFen['remark'],
            'key'       => config("app.jifen.key"),
            'nonce_str'  => rand(10000, 99999)
        ];

        $data['sign'] = $this->xueFenSign($data, config("app.jifen.secret"));
        $resJson = curlPostJson(config("app.jifen.baseurl"), $data);
        $res = json_decode($resJson, true);
        if (empty($res['code']) || $res['code'] != 200) {
            Log::error(['data' => $data, 'res' => $res, 'msg' => '学分添加失败']);
        }

        Log::info(['data' => $data, 'res' => $res, 'msg' => '学分添加完成']);
        return 1;
    }

    public function getAgentRole($accountId)
    {
        $cacheKey = 'market:urole:' . $accountId;
        if (Redis::has($cacheKey)) {
            return Redis::get($cacheKey);
        }

        //查询角色
        $role = 'hcp';

        Redis::set($cacheKey, $role, 3600);
        return $role;
    }

    function xueFenSign($params, $secret)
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
            'hcp' => [
                'renren' => 0,
                'kuajing' => 19,
                'youzan' => 33,
            ],
            'xiaoB' => [
                'renren' => 45,
                'kuajing' => 47,
                'youzan' => 48,
            ]
        ];

        if (!empty($xueFenTypes[$agentRole][$sourceCode])) {
            return $xueFenTypes[$agentRole][$sourceCode];
        }

        return -1;
    }
}