<?php

use Illuminate\Support\Facades\Log;

/**
 * curl get
 *
 * @param  string  $url
 * @param  array   $query
 * @param  array   $headers
 * @param  int     $timeout
 * @return mixed
 */
function curlGet($url, $query, $headers = [], $timeout = 5)
{
    return curlRequest('GET', $url, $query, $headers, $timeout);
}

/**
 * curl post
 *
 * @param  string  $url
 * @param  array   $post
 * @param  array   $headers
 * @param  int     $timeout
 * @return mixed
 */
function curlPost($url, $post, $headers = [], $timeout = 5)
{
    // 默认header头json传参数
    isset($headers['Content-Type']) || $headers['Content-Type'] = 'application/json';

    return curlRequest('POST', $url, $post, $headers, $timeout);
}

/**
 * curl request 目前只兼容get post
 *
 * @param  string               $method
 * @param  string               $url
 * @param  string|array|object  $requestData
 * @param  array                $headers
 * @param  int                  $timeout
 * @return mixed
 */
function curlRequest($method, $url, $requestData, $headers = [], $timeout = 5)
{
    $client = new \GuzzleHttp\Client([
        'verify' => false,
        \GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => $timeout ?: 5
    ]);

    $method = strtoupper($method);
    if ($method === 'GET') {
        $options[\GuzzleHttp\RequestOptions::QUERY] = $requestData;
    }

    if ($method === 'POST') {
        is_array($requestData) && $requestData = \GuzzleHttp\json_encode($requestData, JSON_UNESCAPED_UNICODE);
        $options[\GuzzleHttp\RequestOptions::BODY] = $requestData;
    }

    $options['headers'] = $headers;

    $logMessage =  'curlGuzzle, method='.$method.', url='.$url.', options='.\GuzzleHttp\json_encode($options, JSON_UNESCAPED_UNICODE);

    try {
        $response = $client->request($method, $url, $options);
        $statusCode = $response->getStatusCode();
        $content = $response->getBody()->getContents();
        Log::info($logMessage.', statusCode=' . $statusCode .', content='. $content);

        return $content;
    } catch (\Exception $e) {
        // TODO 钉钉警报
        if ($jsonBody = $e->getResponse()) {
            $content = $jsonBody->getBody()->getContents();
        } else {
            $content = $e->getMessage();
        }

        Log::error($logMessage.', error='.$content);

        return false;
    }
}

if (!function_exists('curlPostJson')) {
    /**
     * curlPostJson
     *
     * @param  string  $url
     * @param  array   $post
     * @param  array   $headers
     * @param  int     $timeout
     * @return mixed
     */
    function curlPostJson($url, $post, $headers = [], $timeout = 5)
    {
        $headers['Content-Type'] = 'application/json';

        return curlRequest('POST', $url, $post, $headers, $timeout);
    }
}

if (!function_exists('curlPostForm')) {
    /**
     * curlPost
     *
     * @param  string  $url
     * @param  array   $form
     * @param  array   $headers
     * @param  int     $timeout
     * @return string|array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    function curlPostForm($url, $form, $headers = [], $timeout = 10)
    {
        $client = new \GuzzleHttp\Client(['verify' => false, \GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => $timeout]);

        $headers['Content-Type'] = 'application/x-www-form-urlencoded';
        $options[\GuzzleHttp\RequestOptions::FORM_PARAMS] = $form;
        $options[\GuzzleHttp\RequestOptions::HEADERS] = $headers;

        try {
            $response = $client->request('post', $url, $options);

            return $response->getBody()->getContents();
        } catch (\Exception $e) {
            Log::error('url='.$url . ', form='.\GuzzleHttp\json_encode($form) . ', error=' . $e->getMessage());

            return ['error' => $e->getMessage()];
        }
    }
}

if (!function_exists('jsonEncode')) {
    /**
     * json_encode
     *
     * @param  array|object  $value
     * @param  int  $options
     * @param  int  $depth
     * @return string
     */
    function jsonEncode($value, $options = JSON_UNESCAPED_UNICODE, $depth = 512) {
        return \GuzzleHttp\json_encode($value, $options, $depth);
    }
}

if (!function_exists('jsonDecode')) {
    /**
     * json_decode
     *
     * @param        $json
     * @param  bool  $assoc
     * @param  int   $depth
     * @param  int   $options
     * @return mixed
     */
    function jsonDecode($json, $assoc = true, $depth = 512, $options = 0) {
        return \GuzzleHttp\json_decode($json, $assoc , $depth, $options);
    }
}

if (!function_exists('xml2Json')) {
    /**
     * xml 转json
     *
     * @param $xml
     * @return mixed
     */
    function xml2Json($xml)
    {
        $temp = jsonDecode(jsonEncode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA)), true);

        return jsonDecode($temp[0], true);
    }
}

if (!function_exists('transformToCameKeys')) {

    function transformToCameKeys(&$array)
    {
        foreach (array_keys($array) as $key) {
            # Working with references here to avoid copying the value,
            # since you said your data is quite large.
            $value = &$array[$key];
            unset($array[$key]);
            # This is what you actually want to do with your keys:
            #  - remove exclamation marks at the front
            #  - snake_case to camelCase

            $transformedKey = ucwords(str_replace(['-', '_'], ' ', $key));
            $transformedKey = lcfirst(str_replace(' ', '', $transformedKey));

            # Work recursively
            if (is_array($value)) {
                transformToCameKeys($value);
            }

            # Store with new key
            $array[$transformedKey] = $value;
            # Do not forget to unset references!
            unset($value);
        }
    }
}

if (!function_exists('wyethMobileMD5')) {

    // 惠氏手机号加密
    function wyethMobileMD5($mobile)
    {
        $str = mb_convert_encoding($mobile, 'UCS-2le','utf8');

        return substr(md5($str), 8, 16);
    }
}

if (!function_exists('dingNotify')) {
    /**
     * 方法描述
     *
     * @param  string  $content
     * @return \Psr\Http\Message\ResponseInterface|string
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    function dingNotify($content = '')
    {
        if (empty($content)) {
            return '';
        }

        $data = [
            'msgtype' => 'text',
            'text'    => [
                'content' => $content,
            ],
        ];

        $url = "https://oapi.dingtalk.com/robot/send?access_token=" . config('yly.dingNotify.token');

        return curlPostJson($url, $data);
    }
}

if (!function_exists('lumenExit')) {
    function lumenExit()
    {
        exit;
    }
}

if (!function_exists('getClientIp')) {

    function getClientIp()
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $_SERVER['HTTP_X_FORWARDED_FOR'] && strtolower($_SERVER['HTTP_X_FORWARDED_FOR']) !== 'unknown') {//浏览当前页面的用户计算机的网关
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
            if (strpos($ip, '::ffff:') !== false) {
                $ip = str_replace('::ffff:', '', $ip);
            }
            $arr = explode(',', $ip);
            $pos = array_search('unknown', $arr);
            if (false !== $pos) {
                unset($arr[$pos]);
            }
            $ip = trim($arr[0]);
        } elseif (isset($_SERVER['HTTP_X_REAL_IP']) && $_SERVER['HTTP_X_REAL_IP'] && strtolower($_SERVER['HTTP_X_REAL_IP']) !== 'unknown') {//nginx 代理模式下，获取客户端真实IP
            $ip = strtolower($_SERVER['HTTP_X_REAL_IP']);
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];//浏览当前页面的用户计算机的ip地址
        } else {
            $ip = '';
        }

        return $ip;
    }

}

/*移动端判断*/
if (!function_exists('isMobile')) {
    function isMobile()
    {
        // 如果有HTTP_X_WAP_PROFILE则一定是移动设备
        if (isset($_SERVER['HTTP_X_WAP_PROFILE'])) {
            return true;
        }

        // 如果via信息含有wap则一定是移动设备,部分服务商会屏蔽该信息
        if (isset($_SERVER['HTTP_VIA'])) {
            // 找不到为flase,否则为true
            return stristr($_SERVER['HTTP_VIA'], "wap") ? true : false;
        }

        // 脑残法，判断手机发送的客户端标志,兼容性有待提高
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $clientkeywords = ['nokia', 'sony', 'ericsson', 'mot', 'samsung', 'htc', 'sgh', 'lg', 'sharp', 'sie-', 'philips', 'panasonic', 'alcatel', 'lenovo', 'iphone', 'ipod', 'blackberry', 'meizu', 'android', 'netfront', 'symbian', 'ucweb', 'windowsce', 'palm', 'operamini', 'operamobi', 'openwave', 'nexusone', 'cldc', 'midp', 'wap', 'mobile'];

            // 从HTTP_USER_AGENT中查找手机浏览器的关键字
            if (preg_match("/(" . implode('|', $clientkeywords) . ")/i", strtolower($_SERVER['HTTP_USER_AGENT']))) {
                return true;
            }
        }

        // 协议法，因为有可能不准确，放到最后判断
        if (isset($_SERVER['HTTP_ACCEPT'])) {
            // 如果只支持wml并且不支持html那一定是移动设备
            // 如果支持wml和html但是wml在html之前则是移动设备
            if ((strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') !== false) && (strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === false || (strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') < strpos($_SERVER['HTTP_ACCEPT'], 'text/html')))) {
                return true;
            }
        }

        return false;
    }
}
