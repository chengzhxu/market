<?php

/**
 * 工猫提现服务
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;

class GongmaoService
{
    private $config = [];
    private $withdrawType = 'GM';

    public function __construct()
    {
        $this->config = config('yly.GongMao');
    }


    /**
     * 同步身份证信息附件
     */
    public function syncIdfile(array $params)
    {
        $fields = ['userName', 'identity', 'idFrontImg', 'idSideImg'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['code' => 22411, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'name'                     => $params['userName'],
            'identity'                 => $params['identity'],
            'identityFrontBase64'      => $this->img_url_to_base64($params['idFrontImg']),
            'identityBackgroundBase64' => $this->img_url_to_base64($params['idSideImg'])
        ];

        $res = json_decode($this->request('/api/attachment/uploadIndentityFile', $data), TRUE);

        if (empty($res) || $res['success'] != TRUE) {
            return ['code' => 22412, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '第三方接口失败'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 同步用户
     */
    public function syncUser(array $params)
    {
        $fields = ['userName', 'mobile', 'accountId', 'identity'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['code' => 400, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'name'            => $params['userName'],
            'mobile'          => $params['mobile'],
            'workNumber'      => $params['accountId'],
            'certificateType' => 1,
            'identity'        => $params['identity']
        ];

        $res = json_decode($this->request('/api/employee/syncInfo', $data), TRUE);

        if (empty($res) || $res['success'] != TRUE) {
            return ['code' => 22413, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '第三方接口失败'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 电签业务受理
     */
    public function signContract(array $params)
    {
        $fields = ['userName', 'mobile', 'identity'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['code' => 400, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'name'     => $params['userName'],
            'mobile'   => $params['mobile'],
            'identity' => $params['identity']
        ];

        $res = json_decode($this->request('/api/employee/signContract', $data), TRUE);

        if (empty($res) || $res['success'] != TRUE) {
            return ['code' => 22414, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '第三方接口失败'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 查询电签结果
     */
    public function queryContractStatus(array $params)
    {
        $fields = ['userName', 'identity'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['status' => 1, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'name'     => $params['userName'],
            'identity' => $params['identity']
        ];

        $res = json_decode($this->request('/api/employee/getContractStatusV2', $data), TRUE);

        if (empty($res) || $res['success'] != TRUE) {
            return ['status' => 1, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '查询第三方接口失败'];
        }

        return ['status' => $res['data']['status'], 'msg' => 'success'];
    }

    /**
     * 提现
     * 文档地址 https://opendoc.gongmall.com/shi-shi-ti-xian/ti-xian.html
     * @param array $params
     * @return array
     */
    public function withdraw(array $params)
    {
        $fields = ['realName', 'orderSn', 'mobile', 'actualMoney', 'identity', 'openId'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['code' => 400, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'requestId'   => $params['orderSn'],
            'name'        => $params['realName'],
            'mobile'      => $params['mobile'],
            'amount'      => $params['actualMoney'],
            'identity'    => $params['identity'],
            'bankAccount' => $params['openId'],
            'salaryType'  => 4,
            'dateTime'    => date("YmdHis")
        ];

        $res = json_decode($this->request('/api/withdraw/doWithdraw', $data), TRUE);

        if (empty($res) || $res['success'] != TRUE) {
            return ['code' => 400, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '第三方接口失败'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    private function request($apiurl, $params)
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = $this->config['host'] . $apiurl;
        }

        $params['appKey']    = $this->config['appKey'];
        $params['nonce']     = randomKeys(6);
        $params['timestamp'] = time() * 1000;
        $params['sign']      = $this->getSign($params);

        $result = httpPostUrlencoded($apiurl, $params);
        Log::info('GongMao-request', ['url' => $apiurl, 'res' => $result]);

        return $result;
    }


    public function getSign(array $params)
    {
        $secret = $this->config['appSecret'];

        $params = array_filter($params, function ($item) {
            return (is_null($item) || $item === '') ? FALSE : TRUE;
        });

        ksort($params);
        $stringA = '';
        $glue    = '';

        foreach ($params as $k => $v) {
            $stringA .= $glue . $k . '=' . $v;
            $glue    = '&';
        }

        $stringSignTemp = $stringA . '&appSecret=' . $secret;
        $stringSign     = strtoupper(md5($stringSignTemp));

        return $stringSign;
    }

    public function getType()
    {
        return $this->withdrawType;
    }

    /**
     * 图片链接转换为 base64 文件流
     * @param $imgUrl
     * @return string
     */
    public function img_url_to_base64($imgUrl)
    {
        return chunk_split(base64_encode(file_get_contents($imgUrl)));
    }
}