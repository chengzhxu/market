<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\MarketCommissionLogModel;
use App\Http\Index\V1\Models\MarketCommissionsModel;

use Illuminate\Support\Facades\Log;

class FenXiao implements MarketInterface
{
    //$param = ['method' => 'register', 'data' => []]
    public function handle($param)
    {
        if (empty($param['method']) || !in_array($param['method'], ['saveFenXiao'])) {
            Log::error(['param' => $param, 'msg' => 'method error']);
            return -1;
        }

        return $this->{$param['method']}($param['data']);
    }

    public function saveFenXiao($data)
    {
        if (
            empty($data['fromAccountId']) ||
            (empty($data['accountId']) && empty($data['unionid'])) ||
            empty($data['commissionTime']) ||
            empty($data['commissionType'])
        ) {
            Log::error(['data' => $data, 'msg' => 'param not enough']);
            return -2;
        }

        $data = [
            'account_id' => isset($data['accountId']) ? $data['accountId'] : '',
            'unionid' => isset($data['unionid']) ? $data['unionid'] : '',
            'from_account_id' => $data['fromAccountId'],
            'agent_role' => isset($data['agentRole']) ? $data['agentRole'] : '',
            'source_code' => isset($data['sourceCode']) ? $data['sourceCode'] : '',
            'commission_type' => $data['commissionType'],
            'commission_id' => isset($data['commissionId']) ? $data['commissionId'] : '',
            'commission_time' => $data['commissionTime'],
            'remark' => isset($data['remark']) ? $data['remark'] : ''
        ];

        //保存日志表
        $id = (new MarketCommissionLogModel())->addDataGetId($data);
        $data['log_id'] = $id;

        //更新关联表
        $marketCommissionsModel = new MarketCommissionsModel();
        $where = [
            'from_account_id' => $data['fromAccountId'],
            'commission_type' => $data['commissionType'],
        ];

        if (!empty($data['accountId'])) {
            $where['account_id'] = $data['accountId'];
        }

        if (!empty($data['unionid'])) {
            $where['unionid'] = $data['unionid'];
        }

        if (!empty($data['commissionId'])) {
            $where['commission_id'] = $data['commissionId'];
        }

        $res = $marketCommissionsModel->findCommission($where);
        if (empty($res)) {
            $marketCommissionsModel->addDataGetId($data);
        } else {
            $res = $marketCommissionsModel->updateData($where, $userData);
        }

        return 1;
    }
}
