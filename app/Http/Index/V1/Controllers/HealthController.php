<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  HealthController.module
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/4 13:30
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use Illuminate\Support\Facades\Log;
use App\Http\Base\Controllers\BaseController;

class HealthController extends BaseController
{
    /**
     * K8s 健康检测接口勿删
     * @return \App\Http\Base\Controllers\json
     */
    public function healthCheck()
    {
        Log::info($_GET);
        $mysqlConnect = mysqli_connect(env('MARKET_DB_READ'), env('MARKET_DB_USERNAME'), env('MARKET_DB_PASSWORD'));
        if ( !$mysqlConnect) {
            return $this->response([], 'mysqli connect error', 500);
        }
        $redisConnect = (new \Redis())->connect(env('REDIS_HOST'), env('REDIS_PORT'));
        if ( !$redisConnect) {
            return $this->response([], 'redis connect error', 500);
        }

        return $this->response([], 200);
    }

    public function buguXueyuan(){
        return redirect("https://mp.weixin.qq.com/mp/homepage?__biz=MzU5ODU5NzMxMg==&hid=2&sn=ec4485c991e282212246a5e628b85f2c&scene=18");
    }

}