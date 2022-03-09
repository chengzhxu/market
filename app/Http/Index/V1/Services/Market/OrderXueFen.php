<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\SFE\CreditsModel;
use App\Http\Index\V1\Models\SFE\TeamSettingModel;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketOrderGoodsModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;
use App\Http\Index\V1\Models\RenRenModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\SFE\CreditsService;
use App\Http\Index\V1\Models\SFE\SnapsHotModel;
use App\Http\Index\V1\Models\SFE\DistributionModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Models\SFE\RoleModel;

class OrderXueFen extends Base
{
    protected $sourceCodes = [
        'ewei_shopv2'  => '101优选商城',
        'ehealth'      => '跨境商城',
        'xiongxiaomao' => '熊小猫商城',
        'app'          => 'app有赞',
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

        return $this->handlePlaceOrder($order, $orderGoods);
    }

    /**
     * 商城下单添加学分
     *
     * @params array $data
     * @return array
     */
    public function handlePlaceOrder($order, $orderGoods)
    {
        $paramUser = [
            'account_id' => isset($order['accountId']) ? $order['accountId'] : '',
            'unionid'    => isset($order['unionid']) ? $order['unionid'] : '',
        ];

        $orderGoodsModel = new MarketOrderGoodsModel();
        $largeCom        = $this->getCommissionsByType($paramUser, ['commission_type' => 1]);

        foreach ($orderGoods as $goods) {
            $log = $orderGoodsModel->first(['order_sn' => $order['orderSn'], 'oid' => $goods['oid']]);

            if ( !empty($log)) {
                continue;
            }

            $itemCom = $this->getCommissionsByType($paramUser, ['commission_type' => 4, 'commission_id' => $goods['id']]);

            if ( !empty($itemCom) && $itemCom->last_effect_time > date("Y-m-d H:i:s")) {
                $commissionUser = [
                    'from_account_id'         => $itemCom->from_account_id,
                    'commission_time'         => $itemCom->commission_time,
                    'agent_role'              => $itemCom->agent_role,
                    'log_id'                  => $itemCom->log_id,
                    'is_effective_commission' => 1,
                ];
            } else if ( !empty($largeCom && $largeCom->last_effect_time > date("Y-m-d H:i:s"))) {
                $commissionUser = [
                    'from_account_id'         => $largeCom->from_account_id,
                    'commission_time'         => $largeCom->commission_time,
                    'agent_role'              => $largeCom->agent_role,
                    'log_id'                  => $largeCom->log_id,
                    'is_effective_commission' => 1,
                ];
            } else {
                $commissionUser = [
                    'from_account_id'         => '',
                    'commission_time'         => '',
                    'agent_role'              => '',
                    'log_id'                  => 0,
                    'is_effective_commission' => 0,
                ];
            }

            $logId = $this->addOrderGoodsRecord($order, $goods, $commissionUser);

            if ($logId > 0 && !empty($commissionUser['from_account_id'])) {

                $data = [
                    'orderGoodsId'    => $logId,
                    'orderSn'         => $order['orderSn'],
                    'oid'             => $goods['oid'],
                    'title'           => $goods['title'],
                    'itemId'          => $goods['id'],
                    'num'             => $goods['num'],
                    'payment'         => $goods['payment'],
                    'agent_accountId' => $commissionUser['from_account_id'],
                    'agent_role'      => $commissionUser['agent_role'],
                    'consumerid'      => $paramUser['account_id'],
                ];

                $this->operateGoodsXueFen($data);
            }

        }

        return [
            'code' => 200,
            'data' => [],
            'msg'  => '学分添加完成'
        ];
    }

    /**
     * 查询分销关系
     *
     * @param array $paramUser
     * @param array $filter
     * @return void
     */
    public function getCommissionsByType($paramUser, $filter = [])
    {
        //commission_type:4:id,3:tag,2:group,1:全场
        $fields = [
            'from_account_id', 'commission_type', 'commission_shop',
            'commission_id', 'source_code', 'agent_role', 'commission_time', 'log_id',
            'last_effect_time'
        ];

        $user = (new MarketCommissionsModel())->getCommissions($paramUser, $filter, $fields);

        return $user;
    }


    /**
     * 添加订单日志记录
     *
     * @param array $order
     * @param array $goods
     * @param array $commissionUser
     * @return int
     */
    public function addOrderGoodsRecord($order, $goods, $commissionUser = [])
    {
        $marketOrderGoodsModel = new MarketOrderGoodsModel();

        $log = [
            'goods_id'            => $goods['id'],
            'oid'                 => $goods['oid'],
            'goods_num'           => $goods['num'],
            'order_sn'            => $order['orderSn'],
            'order_source'        => $order['sourceCode'],
            'order_status'        => $order['orderStatus'],
            'consumer_unionid'    => isset($order['unionid']) ? $order['unionid'] : '',
            'consumer_account_id' => isset($order['accountId']) ? $order['accountId'] : '',
        ];

        if ( !empty($commissionUser)) {
            $log['commission_time']         = $commissionUser['commission_time'];
            $log['doctor_account_id']       = $commissionUser['from_account_id'];
            $log['commission_log_id']       = $commissionUser['log_id'];
            $log['is_effective_commission'] = $commissionUser['is_effective_commission'];;
        }

        return $marketOrderGoodsModel->addDataGetId($log);
    }


    /**
     * 退单学分
     *
     * @params array $data
     * @return void
     */
    public function chargeback($order)
    {
        if (
            empty($order['sourceCode']) ||
            empty($order['orderSn']) ||
            empty($order['goods'])
        ) {
            $msg = '订单学分用户信息不全';
            Log::error(['param' => $order, 'msg' => $msg]);

            return ['code' => 3000401, 'msg' => $msg];
        }

        $params = [
            'orderno' => $order['orderSn']
        ];

        foreach ($order['goods'] as $goods) {
            $jifenLog = (new RenRenModel())->queryScoreList(['orderno' => $order['orderSn'], 'operator' => $goods['oid']]);

            if (empty($jifenLog)) {
                Log::error('queryScoreList', ['goods' => $goods, 'msg' => '未查到订单信息']);
                continue;
            }

            foreach ($jifenLog as $v) {

                if ($v->num < 0) {
                    Log::error('佣金回收', ['goods' => $goods, 'msg' => '学分已扣']);
                    continue;
                }

                $params['operator']   = $v->operator;
                $params['account_id'] = $v->account_id;
                $params['consumerid'] = $v->consumerid;
                $params['store_id']   = $v->store_id;
                $params['score']      = $v->num;
                $params['module']     = $v->module;
                $params['remark']     = '用户退单佣金回收';

                $res = (new YlyxuefenService())->addXuefen($params, 0);

                if ( !empty($res['code']) && $res['code'] == 200) {
                    $this->deductReward($params, FALSE);
                } else {
                    Log::error('佣金回收失败', ['params' => $params, 'res' => $res]);
                }
            }
        }

        return [
            'code' => 200,
            'data' => [],
            'msg'  => '学分添加完成'
        ];
    }

    /**
     * 操作订单佣金和学分
     * @params array $params
     */
    public function operateGoodsXueFen(array $params)
    {
        $setting = (new CreditsService())->getCreditsSetting($params['itemId']);

        $filter = [
            'hcp_accountid' => $params['agent_accountId'],
            'is_effective'  => 1,
        ];

        $fields = [
            'u.id', 'u.account_id', 'role.role_jifen_key as roleKey', 'role.role_category', 'com.last_time',
            'role.role_jifen_code as roleJifenCode', 'role.jifen_effect_days'
        ];

        $sales = (new DistributionModel())->getHcpSales($filter, $fields);

        $snap = [
            'item_id'       => $params['itemId'],
            'order_sn'      => $params['orderSn'],
            'oid'           => $params['oid'],
            'activity_type' => 'sellGoods',
            'role_reward'   => json_encode($setting),
            'hcp_sales'     => json_encode($sales),
        ];

        (new SnapsHotModel())->addData($snap);

        $scoreTmp = [];

        if ( !empty($setting)) {
            foreach ($setting as $v) {
                if ($v->score > 0) {
                    $scoreTmp[$v->roleKey] = $v->score * $params['num'];
                } else if ($v->percent > 0) {
                    $scoreTmp[$v->roleKey] = sprintf("%.2f", $v->percent * $params['payment'] / 100);
                } else {
                    $scoreTmp[$v->roleKey] = 0;
                }
            }
        } else {
            return FALSE;
        }

        //历史链路待处理
        if ($params['agent_role'] != 'HCP') {
            $store_id = 48;

            return FALSE;
        }

        $this->grantHcpXueFen($params, $scoreTmp);

        if ( !empty($sales)) {
            $this->grantSalesXueFen($sales, $params, $scoreTmp);
            unset($sales);
        }

        return TRUE;
    }

    /**
     * 发放Hcp学分
     */
    public function grantHcpXueFen($params, $scoreTmp)
    {
        if (empty($scoreTmp['hcp']) || $scoreTmp['hcp'] <= 0) {
            return ['code' => 86410, 'data' => [], 'msg' => '未设置HCP分佣'];
        }

        $userFilter = [
            'user.account_id'     => $params['agent_accountId'],
            'role.role_jifen_key' => 'hcp'
        ];

        $user = (new UsersModel())->findUser($userFilter);

        if ( !empty($user->teamId)) {

            $teamSetting = (new TeamSettingModel())->queryTeamReward(['team_id' => $user->teamId, 'reward_type' => 'sellGoods']);

            if (empty($teamSetting) || empty($teamSetting->reward_setting)) {

                $jifenParams = [
                    'orderno'    => $params['orderSn'],
                    'module'     => 'market',
                    'store_id'   => $user->roleJifenCode,
                    'account_id' => $params['agent_accountId'],
                    'operator'   => $params['oid'],
                    'score'      => $scoreTmp['hcp'],
                    'remark'     => '订单分销',
                    'title'      => $params['title'],
                    'consumerid' => $params['consumerid']
                ];

                $this->payReward($jifenParams, FALSE);

                return ['code' => 86412, 'data' => [], 'msg' => '未设置团队佣金分配直接发给关联HCP'];
            }

            $scoreSetting = json_decode($teamSetting->reward_setting, TRUE);
            krsort($scoreSetting);
            $userTeams  = (new UsersService())->getUserTeams($user->teamId);
            $userParent = [];
            (new UsersService())->getUserParent($user->id, $userParent);

            if (count($userParent) < $teamSetting->team_altitude) {
                $num         = $teamSetting->team_altitude - count($userParent) + 1;
                $diffSetting = array_slice($scoreSetting, 0, $num);
                $userSetting = array_sum($diffSetting);
            } else {
                $userSetting = 0;
            }

            foreach ($userParent as $list) {

                $userLevel = $userTeams[$list->account_id]->level;

                if ($list->account_id == $params['agent_accountId'] && $userSetting > 0) {
                    $score = $scoreTmp['hcp'] * $userSetting / 100;
                } else {
                    $score = $scoreTmp['hcp'] * $scoreSetting[$userLevel] / 100;
                }

                $jifenParams = [
                    'orderno'    => $params['orderSn'],
                    'module'     => 'market',
                    'store_id'   => $user->roleJifenCode,
                    'account_id' => $list->account_id,
                    'operator'   => $params['oid'],
                    'score'      => $score,
                    'remark'     => '订单分销',
                    'title'      => $params['title'],
                    'consumerid' => $params['consumerid']
                ];

                $this->payReward($jifenParams, FALSE);
            }

        } else {
            $role = (new RoleModel())->first(['id' => 1], ['role_jifen_code']);

            $jifenParams = [
                'orderno'    => $params['orderSn'],
                'module'     => 'market',
                'store_id'   => $role->role_jifen_code,
                'account_id' => $params['agent_accountId'],
                'operator'   => $params['oid'],
                'score'      => $scoreTmp['hcp'],
                'remark'     => '订单分销',
                'title'      => $params['title'],
                'consumerid' => $params['consumerid']
            ];

            $this->payReward($jifenParams, FALSE);
        }

    }

    /**
     * 发放销售人员学分
     */
    public function grantSalesXueFen($sales, $params, $scoreTmp)
    {
        $creditsModel = new CreditsModel();

        foreach ($sales as $k => $sa) {
            $catCredits = $creditsModel->getCreditsItem(['role_category' => $sa->role_category, 'item_id' => $params['itemId']]);

            if ( !empty($catCredits)) {
                if (isset($sales[$k + 1]) && $sales[$k]->role_category == $sales[$k + 1]->role_category) {
                    if ($sales[$k]->last_time >= $sales[$k + 1]->last_time) {
                        unset($sales[$k + 1]);
                    } else {
                        unset($sales[$k]);
                    }
                }

                if ( !empty($scoreTmp[$sa->roleKey])) {
                    $scoreTmp[$sa->roleKey];
                } else if ($catCredits->score > 0) {
                    $scoreTmp[$sa->roleKey] = $catCredits->score * $params['num'];
                } else if ($catCredits->percent > 0) {
                    $scoreTmp[$sa->roleKey] = sprintf("%.2f", $catCredits->percent * $params['payment'] / 100);
                } else {
                    $scoreTmp[$sa->roleKey] = 0;
                }
            }
        }

        foreach ($sales as $v) {
            if (empty($scoreTmp[$v->roleKey]) || $scoreTmp[$v->roleKey] <= 0) {
                return ['code' => 86410, 'data' => [], 'msg' => '未设置HCP分佣'];
            }

            $userFilter = [
                'user.account_id'     => $v->account_id,
                'role.role_jifen_key' => $v->roleKey
            ];

            $user = (new UsersModel())->findUser($userFilter);

            //存在团队先处理团队分佣
            if ( !empty($user->teamId)) {

                $teamSetting = (new TeamSettingModel())->queryTeamReward(['team_id' => $user->teamId, 'reward_type' => 'sellGoods']);

                if (empty($teamSetting) || empty($teamSetting->reward_setting)) {
                    return ['code' => 86412, 'data' => [], 'msg' => '未设置团队佣金分配'];
                }

                $scoreSetting = json_decode($teamSetting->reward_setting, TRUE);
                krsort($scoreSetting);
                $userTeams  = (new UsersService())->getUserTeams($user->teamId);
                $userParent = [];
                (new UsersService())->getUserParent($user->id, $userParent);

                if (count($userParent) < $teamSetting->team_altitude) {
                    $num         = $teamSetting->team_altitude - count($userParent) + 1;
                    $diffSetting = array_slice($scoreSetting, 0, $num);
                    $userSetting = array_sum($diffSetting);
                } else {
                    $userSetting = 0;
                }

                foreach ($userParent as $list) {
                    $userLevel = $userTeams[$list->account_id]->level;

                    if ( !isset($scoreSetting[$userLevel]) || empty($scoreSetting[$userLevel])) {
                        continue;
                    }

                    if ($list->account_id == $v->account_id && $userSetting > 0) {
                        $score = $scoreTmp[$v->roleKey] * $userSetting / 100;
                    } else {
                        $score = $scoreTmp[$v->roleKey] * $scoreSetting[$userLevel] / 100;
                    }

                    $jifenParams = [
                        'orderno'            => $params['orderSn'],
                        'remark'             => !empty($params['remark']) ? $params['remark'] : '',
                        'module'             => 'market',
                        'store_id'           => $v->roleJifenCode,
                        'account_id'         => $list->account_id,
                        'operator'           => $params['oid'],
                        'score'              => $score,
                        'effectiveStartTime' => date("Y-m-d 23:59:00", time() + $v->jifen_effect_days * 86400),
                        'remark'             => '订单分销',
                        'user_id'            => $list->id,
                        'agent_accountId'    => $params['agent_accountId'],
                        'item_id'            => $params['itemId'],
                        'title'              => $params['title'],
                        'consumerid'         => $params['consumerid']
                    ];

                    $this->payReward($jifenParams);
                }

            } else {

                $jifenParams = [
                    'orderno'            => $params['orderSn'],
                    'module'             => 'market',
                    'store_id'           => $v->roleJifenCode,
                    'account_id'         => $v->account_id,
                    'operator'           => $params['oid'],
                    'score'              => $scoreTmp[$v->roleKey],
                    'effectiveStartTime' => date("Y-m-d 23:59:00", time() + $v->jifen_effect_days * 86400),
                    'remark'             => '订单分销',
                    'user_id'            => $v->id,
                    'agent_accountId'    => $params['agent_accountId'],
                    'item_id'            => $params['itemId'],
                    'title'              => $params['title'],
                    'consumerid'         => $params['consumerid']
                ];

                $this->payReward($jifenParams);
            }
        }

        unset($sales);
    }

    /**
     * 佣金发放并且发送企业微信消息
     * @param $jifenParams
     * @param $pushMsg
     */
    private function payReward(array $jifenParams, $pushMsg = TRUE)
    {
        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        $id          = 0;
        $reportsMode = new ReportsModel();

        if ($pushMsg) {

            $data = [
                'user_id'        => $jifenParams['user_id'],
                'hcp_account_id' => $jifenParams['agent_accountId'],
                'order_sn'       => $jifenParams['orderno'],
                'item_id'        => $jifenParams['item_id'],
                'operator'       => $jifenParams['operator'],
                'account_id'     => $jifenParams['account_id'],
                'score'          => $jifenParams['score'],
                'title'          => $jifenParams['title'],
            ];

            $id = $reportsMode->addDataGetId($data);
        }

        $url = config('yly.officetmpapp.host') . '/main/sfe/commission';

        if ($jifenRes['code'] == 200 && $pushMsg) {
            $id && $reportsMode->updateDataKV(['id' => $id], ['reward_res' => 2]);
            $msg = "恭喜，你有1笔新的商品佣金，收益{$jifenParams['score']}元\n";
            $msg .= "商品名称：{$jifenParams['title']}\n";
            $msg .= "备注：更多订单信息请查看<a href=\"{$url}\">佣金明细</a>";
            (new UsersService())->sendQyWechatMsg($jifenParams['account_id'], $msg);
        }
    }

    private function deductReward(array $jifenParams, $pushMsg = TRUE)
    {
        $reportsMode = new ReportsModel();

        $filter = [
            'order_sn'   => $jifenParams['orderno'],
            'operator'   => $jifenParams['operator'],
            'account_id' => $jifenParams['account_id'],
            'reward_res' => 2
        ];

        $item = $reportsMode->first($filter);

        if ( !empty($item)) {

            $deduct          = json_decode(json_encode($item), TRUE);
            $deduct['score'] = -1 * $deduct['score'];
            unset($deduct['id']);
            unset($deduct['create_time']);
            unset($deduct['update_time']);

            $reportsMode->addData($deduct);
        }
    }
}
