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
        if (
            empty($data['fromAccountId']) ||
            (empty($data['accountId']) && empty($data['unionid'])) ||
            empty($data['commissionTime']) ||
            empty($data['commissionType']) ||
            (($data['commissionType'] == 2 || $data['commissionType'] == 3) && (empty($data['commissionId']) || empty($data['commissionShop'])))
        ) {
            $msg = '分销关系参数不全';
            Log::error(['data' => $data, 'msg' => $msg]);

            return [
                'code' => 3000301,
                'msg'  => $msg
            ];
        }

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

        //黑名单不建立分销关系
        if ($this->getAttentionWhiteList($data['fromAccountId'])) {
            $msg = '白名单分销人';
            Log::info(['data' => $data, 'msg' => $msg]);

            return [
                'code' => 200,
                'data' => [],
                'msg'  => $msg
            ];
        }

        $dataFenXiao = [
            'account_id'      => isset($data['accountId']) ? $data['accountId'] : '',
            'unionid'         => isset($data['unionid']) ? $data['unionid'] : '',
            'from_account_id' => $data['fromAccountId'],
            'agent_role'      => $agentRole,
            'source_code'     => isset($data['sourceCode']) ? $data['sourceCode'] : '',
            'commission_type' => $data['commissionType'],
            'commission_shop' => isset($data['commissionShop']) ? $data['commissionShop'] : '',
            'commission_id'   => isset($data['commissionId']) ? $data['commissionId'] : '',
            'commission_time' => $data['commissionTime'],
            'remark'          => isset($data['remark']) ? $data['remark'] : ''
        ];

        //保存日志表
        $id                    = (new MarketCommissionLogModel())->addDataGetId($dataFenXiao);
        $dataFenXiao['log_id'] = $id;

        //更新关联表
        $marketCommissionsModel = new MarketCommissionsModel();
        $where                  = [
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

    public function getAttentionWhiteList($accountId)
    {
        $val      = 0;
        $redisKey = 'market:fenxiaowhite:id:' . $accountId;
        if (Redis::exists($redisKey)) {
            return Redis::get($redisKey);
        }

        $res = (new DoctorModel())->checkAttentionWhiteList(['account_id' => $accountId, 'is_delete' => 0]);
        $val = !empty($res) ? 1 : 0;

        Redis::setex($redisKey, 3600, $val);

        return $val;
    }
}
