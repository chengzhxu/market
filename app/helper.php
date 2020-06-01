<?php

//if (!function_exists('curlGet')) {
//    /**
//     * curlGet
//     *
//     * @param  string  $url
//     * @param  array   $query
//     * @param  array   $headers
//     * @param  int     $timeout
//     * @return \Psr\Http\Message\ResponseInterface
//     * @throws \GuzzleHttp\Exception\GuzzleException
//     */
//    function curlGet($url, $query = [], $headers = [], $timeout = 10)
//    {
//        $client = new \GuzzleHttp\Client(['verify' => false, \GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => $timeout]);
//
//        $options[\GuzzleHttp\RequestOptions::QUERY] = $query;
//        $options['header'] = $headers;
//
//        return $client->request('get', $url, $options);
//    }
//}

if (!function_exists('curlPost')) {
    /**
     * curlPost
     *
     * @param  string  $url
     * @param  array   $post
     * @param  array   $headers
     * @param  int     $timeout
     * @return \Psr\Http\Message\ResponseInterface
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    function curlPost($url, $post = [], $headers = [], $timeout = 10)
    {
        $client = new \GuzzleHttp\Client(['verify' => false, \GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => $timeout]);

        $headers['Content-Type'] = 'application/json';

        $options[\GuzzleHttp\RequestOptions::BODY] = \GuzzleHttp\json_encode($post, JSON_UNESCAPED_UNICODE);
        $options['header'] = $headers;

        return $client->request('post', $url, $options);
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

        $url = "https://oapi.dingtalk.com/robot/send?access_token=" . config('app.dingNotify.token');

        return curlPost($url, $data);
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
