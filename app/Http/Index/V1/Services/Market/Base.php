<?php

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Redis;

class Base
{
    /**
     * 查询用户角色
     *
     * @param bigint $accountId
     * @return void
     */
    public function getAgentRole($accountId, $unionid = '')
    {
        if (empty($accountId) && empty($unionid)) {
            return "";
        }

        $key = !empty($accountId) ? $accountId : $unionid;
        $cacheKey = 'market:urole:' . $key;
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        //查询hcp角色
        $doctorWhere = [
            'verify_status' => 1,
            'is_delete' => 0
        ];

        if (!empty($accountId)) {
            $doctorWhere['account_id'] = $accountId;
        } else {
            $doctorWhere['unionid'] = $unionid;
        }

        $doctor = (new \App\Http\Index\V1\Models\DoctorModel())->findDoctor($doctorWhere);
        if (!empty($doctor) && !empty($doctor->account_id)) {
            $role = 'HCP:'. $doctor->account_id;
            Redis::set($cacheKey, $role, 86400);
            return $role;
        }

        //小B
        $doctorXiaoB = [
            'is_delete' => 0
        ];

        if (!empty($accountId)) {
            $doctorXiaoB['account_id'] = $accountId;
        } else {
            $doctorXiaoB['unionid'] = $unionid;
        }

        $hcpbUser = (new \App\Http\Index\V1\Models\UsercenterModel())->findUser($doctorXiaoB, ['id', 'account_id']);

        if (!empty($hcpbUser) && !empty($hcpbUser->account_id)) {
            $hcpb = (new \App\Http\Index\V1\Models\NhcpbModel())->findUser([
                'is_delete' => 0,
                'verify_status' => 3,
                'user_id' => $hcpbUser->id
            ], ['id']);

            if (!empty($hcpb)) {
                $role = 'XiaoB:'. $hcpbUser->account_id;
                Redis::set($cacheKey, $role, 86400);
                return $role;
            }
        }

        $role = '';
        Redis::set($cacheKey, $role, 300);
        return $role;
    }
}