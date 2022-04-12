<?php

/**
 * 工猫提现服务
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;

class GongmaoService
{
    private $config = [];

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
                return ['code' => 400, 'msg' => "{$v}不能为空"];
            }
        }

        $data = [
            'name'                     => $params['userName'],
            'identity'                 => $params['identity'],
            'identityFrontBase64'      => file_get_contents($params['idFrontImg']),
            'identityBackgroundBase64' => file_get_contents($params['idSideImg']),
        ];

        $res = $this->request('/api/attachment/uploadIndentityFile', $data);

        var_dump($res);
        exit;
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

        $res = $this->request('/api/employee/syncInfo', $data);

        var_dump($res);
        exit;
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

        $res = $this->request('/api/employee/signContract', $data);

        var_dump($res);
        exit;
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

        if (empty($res) || !$res['success']) {
            return ['status' => 1, 'msg' => isset($res['errorMsg']) ? $res['errorMsg'] : '查询第三方接口失败'];
        }

        return ['status' => 'status', 'msg' => 'success'];
    }

    /**
     * 提现
     * @param array $params
     * @return array
     */
    public function withdraw(array $params)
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

        $res = $this->request('/api/withdraw/doWithdraw', $data);

        var_dump($res);
        exit;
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
        Log::info('GongMao-request', ['url' => $apiurl, 'params' => $params, 'res' => $result]);

        return $result;
    }


    private function getSign(array $params)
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

}