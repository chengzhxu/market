<?php

namespace App\Utils;


use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Validator;

class ToolsUtil
{
    /**
     * curl get
     *
     * @param  string  $url
     * @param  array   $query
     * @param  array   $headers
     * @param  int     $timeout
     * @return mixed
     */
    static function curlGet($url, $query, $headers = [], $timeout = 5)
    {
        return static::curlRequest('GET', $url, $query, $headers, $timeout);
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
    static function curlPost($url, $post, $headers = [], $timeout = 5)
    {
        // 默认header头json传参数
        isset($headers['Content-Type']) || $headers['Content-Type'] = 'application/json';

        return static::curlRequest('POST', $url, $post, $headers, $timeout);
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
    static function curlRequest($method, $url, $requestData, $headers = [], $timeout = 5)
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
            if ($jsonBody = $e->getResponse()) {
                $content = $jsonBody->getBody()->getContents();
            } else {
                $content = $e->getMessage();
            }

            Log::error($logMessage.', error='.$content);
            return ['error' => $content];
        }
    }

    /**
     * curlPostJson
     *
     * @param  string  $url
     * @param  array   $post
     * @param  array   $headers
     * @param  int     $timeout
     * @return mixed
     */
    static function curlPostJson($url, $post, $headers = [], $timeout = 5)
    {
        $headers['Content-Type'] = 'application/json';

        return static::curlRequest('POST', $url, $post, $headers, $timeout);
    }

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
    static function curlPostForm($url, $form, $headers = [], $timeout = 10)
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

    /**
     * json_encode
     *
     * @param  array|object  $value
     * @param  int  $options
     * @param  int  $depth
     * @return string
     */
    static function jsonEncode($value, $options = JSON_UNESCAPED_UNICODE, $depth = 512)
    {
        return \GuzzleHttp\json_encode($value, $options, $depth);
    }

    /**
     * json_decode
     *
     * @param        $json
     * @param  bool  $assoc
     * @param  int   $depth
     * @param  int   $options
     * @return mixed
     */
    static function jsonDecode($json, $assoc = true, $depth = 512, $options = 0)
    {
        return \GuzzleHttp\json_decode($json, $assoc , $depth, $options);
    }

    /**
     * 生成32位的唯一字符串
     * @return string
     */
    static function getUniqueId()
    {
        return md5(uniqid(mt_rand(), true));
    }

    /**
     * @param int $code
     * @param string $msg
     * @param array $data
     * @return array
     */
    static function result($code = 200, $msg = '', $data = [])
    {
        return [
            'code' => $code,
            'msg'  => $msg ?: 'success',
            'data' => $data,
        ];
    }

    /**
     * @param array $params
     * @param $rule
     * @return bool
     * @throws \Exception
     */
    static function validateParams(array $params, array $rule)
    {
        $validate = Validator::make($params, $rule);
        if ($validate->fails()) {
            throw new \Exception($validate->errors()->first(), 400);
        }
        return true;
    }

    /**
     * 驼峰命名转下划线命名
     * @param $params
     * @param string $separator
     * @return mixed
     */
    static function unCamelize($params, $separator = '_')
    {
        $result = [];
        foreach ($params as $key => $val) {
            $newKey                  = strtolower(preg_replace('/([a-z])([A-Z])/', "$1" . $separator . "$2", $key));
            $result[$newKey] = $val;
        }
        return $result;
    }

    /**
     * 加锁
     * @param $lockKey
     * @param int $expire
     * @return bool
     */
    public static function redisLock($lockKey, $expire = 60)
    {
        $value = time() + $expire; // 根据业务执行时间
        $redis = Redis::connection();
        $lock  = $redis->setNx($lockKey, $value);
        if (!$lock) {
            $value = $redis->get($lockKey);
            if ($value > time()) {
                return false;
            }
        }
        return true;
    }

    /**
     * 删除锁
     * @param $lockKey
     */
    public static function redisUnLock($lockKey)
    {
        $redis = Redis::connection();
        $redis->del($lockKey);
    }

    /**
     * 返回对应字段的数据集合
     * @param $fields
     * @param $params
     * @return array
     */
    public static function getData($fields, $params)
    {
        $data = [];
        foreach ($fields as $key) {
            if (isset($params[$key])) {
                $data[$key] = $params[$key];
            }
        }
        return $data;
    }
}


