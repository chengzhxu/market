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