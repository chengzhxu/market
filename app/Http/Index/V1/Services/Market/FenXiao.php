<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\MarketCommissionLogModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;
use App\Http\Index\V1\Models\DoctorModel;
use App\Http\Index\V1\Services\Market\Base;

use Illuminate\Support\Facades\Log;

class FenXiao extends Base
{
    /**
     * 保存分销关系
     *
     * @param array $data
     * @return void
     */
    public function save($data)
    {
        if (empty($data['fromAccountId']) ||
            (empty($data['accountId']) && empty($data['unionid'])) ||
            empty($data['commissionTime']) ||
            empty($data['commissionType']) ||
            (($data['commissionType'] == 2 || $data['commissionType'] == 3) && (empty($data['commissionId']) || empty($data['commissionShop'])))
        ) {
            return [
                'code' => 3000301,
                'msg'  => '分销关系参数不全'
            ];
        }

        if ($this->getAttentionWhiteList($data['fromAccountId'])) {

            return [
                'code' => 200,
                'data' => [],
                'msg'  => '白名单分销人'
            ];
        }

        !isset($data['commissionShop']) && $data['commissionShop'] = '';
        !isset($data['commissionId']) && $data['commissionId'] = '';

        if ($data['commissionType'] == 1) {
            $data['commissionShop'] = '';
            $data['commissionId']   = '';
        }

        if ( !empty($data['agentRole'])) {
            $agentRole = $data['agentRole'];
        } else {
            $consumerRoles = $this->getAgentRole($data['fromAccountId']);
            if (empty($consumerRoles)) {
                $msg = '分销人未认证';
                Log::error(['data' => $data, 'msg' => $msg]);

                return [
                    'code' => 3000303,
                    'msg'  => $msg
                ];
            }

            $agentRole = explode(":", $consumerRoles)[0];
        }

        $sourceCode = isset($data['sourceCode']) ? intval($data['sourceCode']) : 8;

        $dataFenXiao = [
            'account_id'       => isset($data['accountId']) ? $data['accountId'] : '',
            'unionid'          => isset($data['unionid']) ? $data['unionid'] : '',
            'from_account_id'  => $data['fromAccountId'],
            'agent_role'       => $agentRole,
            'source_code'      => $sourceCode,
            'commission_type'  => $data['commissionType'],
            'commission_shop'  => $data['commissionShop'],
            'commission_id'    => $data['commissionId'],
            'commission_time'  => $data['commissionTime'],
            'last_effect_time' => $this->getLastEffectTime($sourceCode),
            'remark'           => isset($data['remark']) ? $data['remark'] : ''
        ];

        //保存日志表
        $id                    = (new MarketCommissionLogModel())->addDataGetId($dataFenXiao);
        $dataFenXiao['log_id'] = $id;

        //更新关联表
        $marketCommissionsModel = new MarketCommissionsModel();

        $where = [
            ['commission_type', '=', $data['commissionType']],
        ];

        $whereUser = [];
        if ( !empty($data['accountId'])) {
            $whereUser['account_id'] = $data['accountId'];
        }

        if ( !empty($data['unionid'])) {
            $whereUser['unionid'] = $data['unionid'];
        }

        if ($data['commissionType'] != 1) {
            $where[] = ['commission_shop', '=', $data['commissionShop']];
            $where[] = ['commission_id', '=', $data['commissionId']];
        } else {
            $where[] = ['commission_shop', '=', ''];
            $where[] = ['commission_id', '=', ''];
        }

        $commission = $marketCommissionsModel->findCommission($where, $whereUser);

        if (empty($commission)) {
            $marketCommissionsModel->addData($dataFenXiao);
        } else {
            try {
                $marketCommissionsModel->updateDataKV(['id' => $commission->id], $dataFenXiao);
            } catch (\Exception $e) {
                $msg = '更新分销关系失败';
                Log::error(['data' => $data, 'msg' => $e->getMessage(), 'notice' => $msg]);

                return [
                    'code' => 3000302,
                    'msg'  => $msg
                ];
            }
        }

        return [
            'code' => 200,
            'data' => []
        ];
    }

    /**
     * 中台用户注册触发分销事件
     * @param array $params
     * @return array|void
     */
    public function userCreate(array $params)
    {
        if (empty($params['fromAccountId']) || empty($params['accountId'])) {
            return ['data' => [], 'code' => 310049, 'msg' => '分销关系参数不全'];
        }

        $data = [
            'fromAccountId'  => $params['fromAccountId'],
            'accountId'      => $params['accountId'],
            'commissionTime' => date("Y-m-d H:i:s"),
            'commissionType' => 1,
            'sourceCode'     => 6,
        ];

        return $this->save($data);
    }

    public function getAttentionWhiteList($accountId)
    {
        $redisKey = 'market:fenxiaowhite:id:' . $accountId;
        if (Redis::exists($redisKey)) {
            return Redis::get($redisKey);
        }

        $res = (new DoctorModel())->checkAttentionWhiteList(['account_id' => $accountId, 'is_delete' => 0]);
        $val = !empty($res) ? 1 : 0;

        Redis::setex($redisKey, 3600, $val);

        return $val;
    }

    /**
     * 获取积分最后生效时间
     * 数据来源1:101业务系统互动,2:人人商城,3:跨境,4:有赞,5:微信带货,6:app注册, 7:app带货
     * 8:未传来源默认值
     */
    public function getLastEffectTime($sourceCode)
    {
        $config = [
            1 => 12,
            2 => 12,
            3 => 12,
            4 => 12,
            5 => 12,
            6 => 0.1,
            7 => 12,
            8 => 12,
        ];

        if (isset($config[$sourceCode])) {
            return date("Y-m-d H:i:s", time() + $config[$sourceCode] * 3600);
        }

        return date("Y-m-d H:i:s", time() + $config[$sourceCode] * 3600);
    }

}
