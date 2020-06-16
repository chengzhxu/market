<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCommissionsModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class OrderXueFen
{
    public function filterParam($param)
    {
        if ((empty($param['accountId']) && empty($param['unionid'])) || empty($param['goods'] || empty($param['sourceCode']))) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $param, 'msg' => $msg]);
            return ['code' => 3000401, 'msg' => $msg];
        }

        return [];
    }

    //下单
    public function placeOrder($data)
    {
        return $this->handleOrderXueFen($data, 1);
    }

    //退单
    public function chargeback($data)
    {
        return $this->handleOrderXueFen($data, 0);
    }

    public function handleOrderXueFen($data, $placeOrder = 1)
    {
        if (!empty($resFilter = $this->filterParam($data))) {
            return $resFilter;
        }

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

        foreach ($usersFen as $userFen) {
            if ($userFen['score'] < $placeOrder) {
                Log::error(['user' => $userFen, 'param' => $data, 'msg' => '订单学分分值为0']);
                continue;
            }

            $res = $this->addXuefen($userFen, 0);
            if (empty($res['code']) || $res['code'] != 200) {
                Log::error(['data' => $data, 'res' => $res, 'msg' => '学分添加失败']);
            } else {
                Log::info(['data' => $data, 'res' => $res, 'msg' => '学分添加完成']);
            }
        }

        return [
            'code' => 200,
            'data' => [],
            'msg' => '学分添加完成'
        ];
    }


    public function getFenXiaoUsers($param)
    {
        //找到分销人24h，计算学分
        $marketCommissionsModel = new MarketCommissionsModel();
        $commissionTime = strtotime("-24 hours");
        $paramUser = [
            'account_id' => isset($param['accountId']) ? $param['accountId'] : '',
            'unionid' => isset($param['unionid']) ? $param['unionid'] : '',
        ];

        $fields = ['from_account_id', 'commission_type', 'commission_shop', 'commission_id', 'source_code', 'agent_role'];
        $parentUsers = $marketCommissionsModel->getCommissions($paramUser, $commissionTime, $param['sourceCode'], $fields);
        if (empty($parentUsers)) {
            Log::info(['param' => $param, 'time' => $commissionTime, 'msg' => 'no parent']);
            return ['code' => 200, 'data' => []];
        }

        $fenXiaoUsers = [];
        foreach ($parentUsers as $user) {
            if (isset($fenXiaoUsers[$user->commission_type][$user->from_account_id])) {
                $fenXiaoUsers[$user->commission_type][$user->from_account_id]['commission'][$user->commission_shop][] = $user->commission_id;
                continue;
            }

            $agentRole = !empty($user->agent_role) ? $user->agent_role : $this->getAgentRole($user->from_account_id);
            $storeId = $this->getXueFenType($agentRole, $param['sourceCode']);
            if ($storeId < 0) {
                Log::error(['user' => $user, 'param' => $param, 'msg' => '未查到订单学分类型']);
                continue;
            }

            $commission =  !empty($user->commission_id) ? [$user->commission_shop => [$user->commission_id]] : [];

            $data = [
                'storeId' => $storeId,
                'accountId' => $user->from_account_id,
                'remark' => $param['ordeSn'],
                'agentRole' => $agentRole,
                'commission' => $commission
            ];

            $fenXiaoUsers[$user->commission_type][$user->from_account_id] = $data;
        }

        return $fenXiaoUsers;
    }

    //计算学分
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
                            'score' => 0,
                            'storeId' => $user['storeId'],
                            'accountId' => $user['accountId'],
                            'remark' => $user['remark'],
                            'agentRole' => $user['agentRole'],
                        ]; //fenHCP fenXiaoB
                    }

                    $agentRoleFen = 'fen' . $user['agentRole'];

                    if (!isset($goods[$agentRoleFen])) {
                        Log::error(['goods' => $param, 'user' => $user,  'msg' => '订单商品学分类型未设置']);
                        continue;
                    }

                    if (empty($user['commission'])) {
                        $usersFen[$user['accountId']]['score'] += $goods[$agentRoleFen];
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
                            $usersFen[$user['accountId']]['score'] += $goods[$agentRoleFen];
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

    //添加学分记录
    public function addXuefen($usersFen, $isAdd = 1)
    {
        $data = [
            'store_id' => 0,
            'account_id' => $usersFen['accountId'],
            'score'     => $isAdd == 1 ? $usersFen['score'] : -$usersFen['score'],
            'remark' => $usersFen['remark'],
            'key'       => config("app.jifen.key"),
            'nonce_str'  => rand(10000, 99999)
        ];

        $data['sign'] = $this->xueFenSign($data, config("app.jifen.secret"));
        $resJson = curlPostJson(config("app.jifen.baseurl"), $data);
        return json_decode($resJson, true);
    }

    public function getAgentRole($accountId)
    {
        $cacheKey = 'market:urole:' . $accountId;
        if (Redis::has($cacheKey)) {
            return Redis::get($cacheKey);
        }

        //查询角色
        $role = 'HCP';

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
            'HCP' => [
                'renren' => 0,
                'kuajing' => 19,
                'youzan' => 33,
            ],
            'XiaoB' => [
                'renren' => 45,
                'kuajing' => 47,
                'youzan' => 48,
            ]
        ];

        if (isset($xueFenTypes[$agentRole]) && isset($xueFenTypes[$agentRole][$sourceCode])) {
            return $xueFenTypes[$agentRole][$sourceCode];
        }

        return -1;
    }
}