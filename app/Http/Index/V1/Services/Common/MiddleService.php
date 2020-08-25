<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  Activity.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 10:16
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Common;

use Illuminate\Support\Facades\Log;

class MiddleService
{
    private $mpconfig;

    public function __construct($config = [])
    {
        $this->mpconfig['appId']     = !empty($config['appId']) ? $config['appId'] : config('yly.wxconfig.consumer.appId');
        $this->mpconfig['mpAuthUrl'] = !empty($config['mpAuthUrl']) ? $config['mpAuthUrl'] : config('app.pushMsg.host');
    }

    /**
     * 请求中台接口
     * @params $apiurl
     * @params $params
     * @params string $apiVersion
     * @return array|bool|string
     */
    private function request($apiurl, $params, $requestType = 'post')
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = config('app.pushMsg.host') . $apiurl;
        }

        $header = [
            'Authorization: ' . config('app.pushMsg.auth')
        ];

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $apiurl .= "?" . $params;
            }

            return httpCurl($apiurl, '', $header);
        }

        return httpPostJson($apiurl, $params, $header);
    }

    public function getMiddleUser($accountId)
    {
        return $this->request('/yly-user/v1/users/queryUserByAccountId', ['accountId' => $accountId], 'get');
    }

    /**
     * @param array $params {"flowerAccount": 0,"fromAccount": "","toAccount": ""}
     * @return array|bool|string
     */
    public function sendFlower(array $params)
    {
        $result = $this->request('/yly-im/imSending/sendFlower', json_encode($params));

        Log::info('sendFlower', ['params' => $params, 'result' => $result]);
    }
}
