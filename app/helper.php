<?php

use Illuminate\Support\Facades\Log;
use App\Utils\ConstantsUtil;

if ( !function_exists('Q')) {
    function Q(...$args)
    {
        $count = count($args);
        if ($count > 1) {
            $obj = NULL;
            if (isset($args[0]->{$args[1]})) {
                $obj = $args[0]->{$args[1]};
            } else if (isset($args[0][$args[1]])) {
                $obj = $args[0][$args[1]];
            }
            if ($count > 2) {
                for ($i = 2; $i < $count; $i++) {
                    if ( !isset($obj->{$args[$i]})) {
                        if (isset($obj[$args[$i]])) {
                            $obj = $obj[$args[$i]];
                        } else {
                            return NULL;
                        }
                    } else {
                        $obj = $obj->{$args[$i]};
                    }
                }
            }

            return $obj;
        }

        return $args[0] ?? NULL;
    }
}

if ( !function_exists('httpCurl')) {
    function httpCurl($url, $param, $header = [], $timeOut = 20, $requestType = 'get')
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeOut);

        if ($requestType == 'post') {
            curl_setopt($ch, CURLOPT_POST, 1);
            if ( !empty($param)) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $param);
            }
        }

        if (strpos($url, 'https') !== FALSE) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        }

        if ( !empty($header)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        }

        $data  = curl_exec($ch);
        $error = curl_errno($ch);
        if ($error) {
            \Log::error(['url' => $url, 'header' => $header, 'param' => $param, 'error' => curl_error($ch)]);

            return "";
        }

        curl_close($ch);

        return $data;
    }
}

if ( !function_exists('httpGet')) {
    function httpGet($url, $param, $header = [], $timeOut = 20)
    {
        if ( !empty($param) && is_array($param)) {
            $param = http_build_query($param);
        }

        if ( !empty($param)) {
            $url .= "?" . $param;
        }

        return httpCurl($url, '', $header, $timeOut);
    }
}

if ( !function_exists('httpPost')) {
    function httpPost($url, array $param, $header = [], $timeOut = 20)
    {
        return httpCurl($url, $param, $header, $timeOut, 'post');
    }
}

if ( !function_exists('httpPostJson')) {
    function httpPostJson($url, $data, $header = [], $timeOut = 20)
    {
        if (is_array($data)) {
            $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        }

        $header = array_merge($header, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data),
        ]);

        return httpCurl($url, $data, $header, $timeOut, 'post');
    }
}

if ( !function_exists('httpGetJson')) {
    function httpGetJson($url, array $param, $header = [], $timeOut = 20)
    {
        $data   = json_encode($param, JSON_UNESCAPED_UNICODE);
        $header = array_merge($header, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data),
        ]);

        return httpCurl($url, $data, $header, $timeOut, 'get');
    }
}

if ( !function_exists('httpPostJsonStrParam')) {
    function httpPostJsonStrParam($url, string $data, $header = [], $timeOut = 20)
    {
        $header = array_merge($header, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($data),
        ]);

        return httpCurl($url, $data, $header, $timeOut, 'post');
    }
}

if ( !function_exists('httpPostUrlencoded')) {
    function httpPostUrlencoded($url, $param, $header = [], $timeOut = 20)
    {
        $param  = http_build_query($param);
        $header = array_merge($header, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);

        return httpCurl($url, $param, $header, $timeOut, 'post');
    }
}

function curlMultiOneUrl($url, $param, $header = [], $timeOut = 20, $requestType = 'get')
{
    $chList    = [];
    $curlMulti = curl_multi_init();
    $curl      = $url;
    foreach ($param as $k => $v) {
        $chList[$k] = curl_init();

        if ($requestType == 'get') {
            $curl = $url . '?' . http_build_query($v);
        }

        curl_setopt($chList[$k], CURLOPT_URL, $curl);
        curl_setopt($chList[$k], CURLOPT_RETURNTRANSFER, TRUE);
        curl_setopt($chList[$k], CURLOPT_TIMEOUT, $timeOut);

        if ($requestType == 'post') {
            curl_setopt($chList[$k], CURLOPT_POST, 1);
            if ( !empty($v)) {
                curl_setopt($chList[$k], CURLOPT_POSTFIELDS, $v);
            }
        }

        if ( !empty($header)) {
            curl_setopt($chList[$k], CURLOPT_HTTPHEADER, $header);
        }

        curl_multi_add_handle($curlMulti, $chList[$k]);
    }

    $active = NULL;

    do {
        $mrc = curl_multi_exec($curlMulti, $active);
    } while ($mrc == CURLM_CALL_MULTI_PERFORM);

    while ($active && $mrc == CURLM_OK) {
        //阻塞直到cURL批处理连接中有活动连接
        if (curl_multi_select($curlMulti) != -1) {
            do {
                $mrc = curl_multi_exec($curlMulti, $active);
            } while ($mrc == CURLM_CALL_MULTI_PERFORM);
        }
    }

    $data = [];
    foreach ($chList as $k => $ch) {
        $res = curl_multi_getcontent($ch);
        curl_multi_remove_handle($curlMulti, $ch);
        curl_close($ch);
        $data[$k] = $res;
    }

    curl_multi_close($curlMulti);

    return $data;
}

function curlMultiOneUrlJson($url, array $param, $header = [], $timeOut = 20, $requestType = 'post')
{
    if ( !empty($param)) {
        foreach ($param as $k => $v) {
            $param[$k] = json_encode($v, JSON_UNESCAPED_UNICODE);
        }
    }

    return curlMultiOneUrl($url, $param, $header, $timeOut, $requestType);
}

if ( !function_exists('xml2Json')) {
    /**
     * xml 转json
     *
     * @param $xml
     * @return mixed
     */
    function xml2Json($xml)
    {
        $temp = json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA), JSON_UNESCAPED_UNICODE), TRUE);

        return json_decode($temp[0], TRUE);
    }
}

if ( !function_exists('transformToCameKeys')) {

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

if ( !function_exists('wyethMobileMD5')) {

    // 惠氏手机号加密
    function wyethMobileMD5($mobile)
    {
        $str = mb_convert_encoding($mobile, 'UCS-2le', 'utf8');

        return substr(md5($str), 8, 16);
    }
}

if ( !function_exists('dingNotify')) {
    /**
     * 方法描述
     *
     * @param string $content
     * @return \Psr\Http\Message\ResponseInterface|string
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    function dingNotify($content = '', $access_token = NULL)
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

        if ($access_token) {
            $url = "https://oapi.dingtalk.com/robot/send?access_token=" . $access_token;
        } else {
            $url = "https://oapi.dingtalk.com/robot/send?access_token=" . config('app.dingNotify.token');
        }

        return httpPostJson($url, $data);
    }
}

if ( !function_exists('lumenExit')) {
    function lumenExit()
    {
        exit;
    }
}

if ( !function_exists('getClientIp')) {

    function getClientIp()
    {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $_SERVER['HTTP_X_FORWARDED_FOR'] && strtolower($_SERVER['HTTP_X_FORWARDED_FOR']) !== 'unknown') {//浏览当前页面的用户计算机的网关
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
            if (strpos($ip, '::ffff:') !== FALSE) {
                $ip = str_replace('::ffff:', '', $ip);
            }
            $arr = explode(',', $ip);
            $pos = array_search('unknown', $arr);
            if (FALSE !== $pos) {
                unset($arr[$pos]);
            }
            $ip = trim($arr[0]);
        } else if (isset($_SERVER['HTTP_X_REAL_IP']) && $_SERVER['HTTP_X_REAL_IP'] && strtolower($_SERVER['HTTP_X_REAL_IP']) !== 'unknown') {//nginx 代理模式下，获取客户端真实IP
            $ip = strtolower($_SERVER['HTTP_X_REAL_IP']);
        } else if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];//浏览当前页面的用户计算机的ip地址
        } else {
            $ip = '';
        }

        return $ip;
    }

}

/*移动端判断*/
if ( !function_exists('isMobile')) {
    function isMobile()
    {
        // 如果有HTTP_X_WAP_PROFILE则一定是移动设备
        if (isset($_SERVER['HTTP_X_WAP_PROFILE'])) {
            return TRUE;
        }

        // 如果via信息含有wap则一定是移动设备,部分服务商会屏蔽该信息
        if (isset($_SERVER['HTTP_VIA'])) {
            // 找不到为flase,否则为true
            return stristr($_SERVER['HTTP_VIA'], "wap") ? TRUE : FALSE;
        }

        // 脑残法，判断手机发送的客户端标志,兼容性有待提高
        if (isset($_SERVER['HTTP_USER_AGENT'])) {
            $clientkeywords = ['nokia', 'sony', 'ericsson', 'mot', 'samsung', 'htc', 'sgh', 'lg', 'sharp', 'sie-', 'philips', 'panasonic', 'alcatel', 'lenovo', 'iphone', 'ipod', 'blackberry', 'meizu', 'android', 'netfront', 'symbian', 'ucweb', 'windowsce', 'palm', 'operamini', 'operamobi', 'openwave', 'nexusone', 'cldc', 'midp', 'wap', 'mobile'];

            // 从HTTP_USER_AGENT中查找手机浏览器的关键字
            if (preg_match("/(" . implode('|', $clientkeywords) . ")/i", strtolower($_SERVER['HTTP_USER_AGENT']))) {
                return TRUE;
            }
        }

        // 协议法，因为有可能不准确，放到最后判断
        if (isset($_SERVER['HTTP_ACCEPT'])) {
            // 如果只支持wml并且不支持html那一定是移动设备
            // 如果支持wml和html但是wml在html之前则是移动设备
            if ((strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') !== FALSE) && (strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === FALSE || (strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') < strpos($_SERVER['HTTP_ACCEPT'], 'text/html')))) {
                return TRUE;
            }
        }

        return FALSE;
    }

}

if ( !function_exists('randomKeys')) {
    function randomKeys($length = 20, $number = FALSE)
    {
        $pattern = $number ? '1234567890' : '23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $key     = '';
        for ($i = 0; $i < $length; $i++) {
            $key .= $pattern{
            mt_rand(0, strlen($pattern) - 1)};
        }

        return $key;
    }
}

if ( !function_exists('getImg')) {
    function getImg($url, $filename = '')
    {
        $hander = curl_init();
        $fp     = fopen($filename, 'wb');
        curl_setopt($hander, CURLOPT_URL, $url);
        curl_setopt($hander, CURLOPT_FILE, $fp);
        curl_setopt($hander, CURLOPT_HEADER, 0);
        curl_setopt($hander, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($hander, CURLOPT_TIMEOUT, 60);
        curl_exec($hander);
        curl_close($hander);
        fclose($fp);

        return $filename;
    }
}

if ( !function_exists('curlFile')) {
    function curlFile($url, $data, $file, $header = [], $timeOut = 20)
    {
        $data = array_merge($data, ['file' => new CURLFILE($file)]);
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_ENCODING       => "",
            CURLOPT_MAXREDIRS      => 10,
            CURLOPT_TIMEOUT        => $timeOut,
            CURLOPT_FOLLOWLOCATION => TRUE,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST  => "POST",
            CURLOPT_POSTFIELDS     => $data,
            CURLOPT_HTTPHEADER     => $header
        ]);

        $data  = curl_exec($curl);
        $error = curl_errno($curl);
        if ($error) {
            \Log::error(['url' => $url, 'header' => $header, 'param' => $data, 'error' => curl_error($curl)]);

            return "";
        }

        curl_close($curl);

        return $data;
    }
}

if ( !function_exists('object2array')) {
    function object2array(&$object)
    {
        $object = json_decode(json_encode($object), TRUE);

        return $object;
    }
}

if ( !function_exists('confusedNickname')) {

    function confusedNickname($name, $str = '*')
    {
        $strLen = mb_strlen($name, 'UTF-8');

        if ($strLen >= 3) {
            $name = mb_substr($name, 0, 1, 'utf-8') . str_repeat($str, 2) . mb_substr($name, 3, 10, 'utf-8');;
        } else if ($strLen == 2) {
            $name = mb_substr($name, 0, 1, 'utf-8') . $str;
        }

        return $name;
    }
}

if ( !function_exists('getHost')) {
    function getHost()
    {
        if ( !empty($_SERVER['REQUEST_SCHEME'])) {
            $http = $_SERVER['REQUEST_SCHEME'];
        } else if ($_SERVER['SERVER_PORT']) {
            $http = isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443' ? 'https://' : 'http://';
        } else {
            $http = 'https';
        }

        if ( !empty($_SERVER['HTTP_HOST'])) {
            $host = $http . '://' . $_SERVER['HTTP_HOST'];
        } else {
            $host = $http . '://' . $_SERVER['SERVER_NAME'];
        }

        return $host;
    }
}

if ( !function_exists('getMicrotime')) {
    function getMicrotime()
    {
        [$s1, $s2] = explode(' ', microtime());

        return (float)sprintf('%.0f', (floatval($s1) + floatval($s2)) * 1000);
    }
}

/**
 * 计算2个日期相差多少天
 *
 * @param $startDate
 * @param $endDate
 * @return mixed
 * @author   Dylan
 * @datetime 2020/4/16 20:02
 *
 */
if ( !function_exists('diffDays')) {
    function diffDays($startDate, $endDate = NULL)
    {
        empty($endDate) && $endDate = date('Y-m-d');

        $startDate = date_create($startDate);
        $endDate   = date_create($endDate);

        return date_diff($endDate, $startDate)->days;
    }
}

/*
 * AES-128-ECB 加密
 * @parem data              数据
 * @parem $key              密钥
 *
 * @return string
 */
if ( !function_exists('aesEncrypt')) {
    function aesEncrypt($data, $key = '')
    {
        if ( !$data || !$key) return NULL;

        if (is_array($data)) $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        $data = openssl_encrypt($data, 'AES-128-ECB', $key, OPENSSL_RAW_DATA);

        return base64_encode($data);
    }
}

/*
 * AES-128-ECB 解密
 * @parem data              加密数据
 * @parem $key              密钥
 *
 * @return string
 */
if ( !function_exists('aesDecrypt')) {
    function aesDecrypt($data, $key = '')
    {
        if ( !$data || !$key) return NULL;

        $encrypted = base64_decode($data);

        return openssl_decrypt($encrypted, 'AES-128-ECB', $key, OPENSSL_RAW_DATA);
    }
}

/*
 * 检查手机号
 * @parem mobile              手机号
 *
 * @return bool
 */
if ( !function_exists('checkMobile')) {
    function checkMobile($mobile = '')
    {
        if ( !$mobile) return FALSE;

        if (preg_match(ConstantsUtil::CHECK_MOBILE, $mobile)) {
            return TRUE;
        } else {
            return FALSE;
        }
    }
}

/**
 * 数字转中文
 */
if ( !function_exists('number2Chinese')) {
    function number2Chinese($num)
    {
        $chiNum = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九'];
        $chiUni = ['', '十', '百', '千', '万', '亿', '十', '百', '千'];

        $chiStr = '';

        $num_str = (string)$num;

        $count     = strlen($num_str);
        $last_flag = TRUE; //上一个 是否为0
        $zero_flag = TRUE; //是否第一个
        $temp_num  = NULL; //临时数字

        $chiStr = '';//拼接结果
        if ($count == 2) {//两位数
            $temp_num = $num_str[0];
            $chiStr   = $temp_num == 1 ? $chiUni[1] : $chiNum[$temp_num] . $chiUni[1];
            $temp_num = $num_str[1];
            $chiStr   .= $temp_num == 0 ? '' : $chiNum[$temp_num];
        } else if ($count > 2) {
            $index = 0;
            for ($i = $count - 1; $i >= 0; $i--) {
                $temp_num = $num_str[$i];
                if ($temp_num == 0) {
                    if ( !$zero_flag && !$last_flag) {
                        $chiStr    = $chiNum[$temp_num] . $chiStr;
                        $last_flag = TRUE;
                    }
                } else {
                    $chiStr    = $chiNum[$temp_num] . $chiUni[$index % 9] . $chiStr;
                    $zero_flag = FALSE;
                    $last_flag = FALSE;
                }
                $index++;
            }
        } else {
            $chiStr = $chiNum[$num_str[0]];
        }

        return $chiStr;
    }
}

