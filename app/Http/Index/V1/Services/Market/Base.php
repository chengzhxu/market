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
            return '';
        }

        $key      = !empty($accountId) ? $accountId : $unionid;
        $cacheKey = 'market:usrole:' . $key;
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        //查询hcp角色
        $doctorWhere = [
            'verify_status' => 1,
            'is_delete'     => 0
        ];

        if ( !empty($accountId)) {
            $doctorWhere['account_id'] = $accountId;
        } else {
            $doctorWhere['unionid'] = $unionid;
        }

        $doctor = (new \App\Http\Index\V1\Models\DoctorModel())->findDoctor($doctorWhere);
        if ( !empty($doctor) && !empty($doctor->account_id)) {
            $role = 'HCP:' . $doctor->account_id;
            Redis::setex($cacheKey, 86400, $role);

            return $role;
        }

        Redis::setex($cacheKey, 300, '');

        return '';
    }
}