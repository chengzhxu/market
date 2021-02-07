<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/5 13:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */


namespace App\Http\Index\V1\Services\Common;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class DingdingService
{
    private $config;

    public function __construct($config = [])
    {
        $this->config = !empty($config) ? $config : config('yly.DingdingConfig');
    }


    /**
     * 请求钉钉平台接口
     * @params $apiurl
     * @params $params
     * @params string $apiVersion
     * @return array|bool|string
     */
    private function request($apiurl, $params, $requestType = 'post', $diyHeaer = [])
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = 'https://oapi.dingtalk.com' . $apiurl;
        }

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $apiurl .= "?" . $params;
            }

            return httpCurl($apiurl, '', $diyHeaer);
        }

        return httpPostJson($apiurl, $params, $diyHeaer);
    }

    public function gettoken()
    {
        $params = [
            'appkey'    => $this->config['appkey'],
            'appsecret' => $this->config['appsecret']
        ];

        $result = $this->request('/gettoken', $params,'get');

        return $result;
    }


    public function getProcessinstancelist($params){

        $data = [
            'process_code' => $params['process_code'],
            'start_time'   => $params['start_time'],
            'cursor'       => $params['cursor']
        ];

        $url = "/topapi/processinstance/listids?access_token=".$this->gettoken();
        $result = $this->request($url, $data);

        if (empty($result)) return $result;

        return json_decode($result, true);
    }


    public function getProcessinstanceItem($params){

        $data = [
            'process_code' => $params['process_code'],
            'start_time'   => $params['start_time'],
            'cursor'       => $params['cursor']
        ];

        $url = "/topapi/processinstance/listids?access_token=".$this->gettoken();
        $result = $this->request($url, $data);

        if (empty($result)) return $result;

        return json_decode($result, true);
    }
}