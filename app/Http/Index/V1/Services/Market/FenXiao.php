<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCommissionLogModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;
use Illuminate\Support\Facades\Redis;

use Illuminate\Support\Facades\Log;

class FenXiao
{
    public function save($data)
    {
        if (
            empty($data['fromAccountId']) ||
            (empty($data['accountId']) && empty($data['unionid'])) ||
            empty($data['commissionTime']) ||
            empty($data['commissionType']) ||
            ($data['commissionType'] != 1 && (empty($data['commissionId']) || empty($data['commissionShop'])))
        ) {
            $msg = '分销关系参数不全';
            Log::error(['data' => $data, 'msg' => $msg]);
            return [
                'code' => 3000301,
                'msg' => $msg
            ];
        }

        if ($data['commissionType'] == 1) {
            $data['commissionShop'] = '';
            $data['commissionId'] = '';
        }

        $agentRole = isset($data['agentRole']) ? $data['agentRole'] : $this->getAgentRole($data['fromAccountId']);
        $dataFenXiao = [
            'account_id' => isset($data['accountId']) ? $data['accountId'] : '',
            'unionid' => isset($data['unionid']) ? $data['unionid'] : '',
            'from_account_id' => $data['fromAccountId'],
            'agent_role' => $agentRole,
            'source_code' => isset($data['sourceCode']) ? $data['sourceCode'] : '',
            'commission_type' => $data['commissionType'],
            'commission_shop' => isset($data['commissionShop']) ? $data['commissionShop'] : '',
            'commission_id' => isset($data['commissionId']) ? $data['commissionId'] : '',
            'commission_time' => $data['commissionTime'],
            'remark' => isset($data['remark']) ? $data['remark'] : ''
        ];

        //保存日志表
        $id = (new MarketCommissionLogModel())->addDataGetId($dataFenXiao);
        $dataFenXiao['log_id'] = $id;

        //更新关联表
        $marketCommissionsModel = new MarketCommissionsModel();
        $where = [
            ['from_account_id', '=', $data['fromAccountId']],
            ['commission_type', '=', $data['commissionType']],
        ];

        $whereUser = [];
        if (!empty($data['accountId'])) {
            $whereUser['account_id'] = $data['accountId'];
        }

        if (!empty($data['unionid'])) {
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
        //是否处理分销人角色
        if (empty($commission)) {
            $marketCommissionsModel->addDataGetId($dataFenXiao);
        } else {
            try {
                $marketCommissionsModel->updateDataKV(['id' => $commission->id], $dataFenXiao);
            } catch(\Exception $e) {
                $msg = '更新分销关系失败';
                Log::error(['data' => $data, 'msg' => $e->getMessage(), 'notice' => $msg]);
                return [
                    'code' => 3000302,
                    'msg' => $msg
                ];
            }
        }

        return [
            'code' => 200,
            'data' => []
        ];
    }

    public function getAgentRole($accountId)
    {
        $cacheKey = 'market:urole:' . $accountId;
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        //查询角色
        $doctor = (new \App\Http\Index\V1\Models\DoctorModel())->findDoctor([
            'verify_status' => 1,
            'is_delete' => 0,
            'account_id' => $accountId
        ]);

        if (!empty($doctor)) {
            $role = 'HCP';
            Redis::set($cacheKey, $role, 3600);
            return $role;
        }

        $hcpbUser = (new \App\Http\Index\V1\Models\UsercenterModel())->findUser([
            'is_delete' => 0,
            'account_id' => $accountId
        ], ['id']);

        if (!empty($hcpbUser)) {
            $hcpb = (new \App\Http\Index\V1\Models\NhcpbModel())->findUser([
                'is_delete' => 0,
                'verify_status' => 3,
                'user_id' => $hcpbUser->id
            ], ['id']);

            if (!empty($hcpb)) {
                $role = 'XiaoB';
                Redis::set($cacheKey, $role, 3600);
                return $role;
            }
        }


        $role = '';
        Redis::set($cacheKey, $role, 3600);
        return $role;
    }
}
