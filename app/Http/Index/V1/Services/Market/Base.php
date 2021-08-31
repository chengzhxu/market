<?php

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Services\Common\MiddleService;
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
        if (empty($accountId)) {
            return '';
        }

        $cacheKey = 'market:getAgentRole:' . $accountId;
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        $doctor = (new MiddleService())->getMiddleDocInfo($accountId);

        if ( !empty($doctor) && $doctor['appVerifyStatus'] == 3) {
            $role = 'HCP:' . $doctor['accountId'];
            Redis::setex($cacheKey, 43200, $role);

            return $role;
        }

        Redis::setex($cacheKey, 300, '');

        return '';
    }
}