<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  InsiderService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/20 20:03
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\QyWechat;

class InsiderService
{
    const QYWECHAT_API_HOST = 'https://qyapi.weixin.qq.com';
    private $access_token;
    private $corpid;

    public function __construct(array $config)
    {
        $this->corpid       = $config['corpid'];
        $Auth               = new AuthService($config['corpid'], $config['corpsecret']);
        $this->access_token = $Auth->access_token();
    }

    public function mobileAuth($targetUrl)
    {
        $url = env('APP_URL') . '/api/qywechat/oauth/callback';
        $url .= '?' . "callbackUrl={$targetUrl}&corpid={$this->corpid}";

        $redirect_url = $this->getOAuth2Url($url);

        header("Location: $redirect_url");
        exit;
    }

    /**
     * 发送应用消息
     * @param $toUser
     * @param $content
     * @param string $agentid
     * @return array|mixed
     */
    public function pushTextMsg($toUser, $content, $agentid = '1000002')
    {
        $params = [
            'touser'  => $toUser,
            'msgtype' => 'text',
            'agentid' => $agentid,
            'text'    => [
                'content' => $content
            ]
        ];

        $api = "/cgi-bin/message/send?access_token={$this->access_token}";
        $res = json_decode($this->request($api, $params, 'post'), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return [];
        }

        return $res;
    }

    /**
     * 用户详情
     * @param $userid
     * @return array|mixed
     */
    public function userInfo($userid)
    {
        $params = [
            'access_token' => $this->access_token,
            'userid'       => $userid
        ];

        $res = json_decode($this->request("/cgi-bin/user/get", $params), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return [];
        }

        return $res;
    }

    /**
     * 获取网页授权地址
     * @param $redirect_uri
     * @return string
     */
    public function getOAuth2Url($redirect_uri)
    {
        $params = [
            'appid'         => $this->corpid,
            'redirect_uri'  => urlencode($redirect_uri),
            'response_type' => 'code',
            'scope'         => 'snsapi_base',
            'state'         => randomKeys(6)
        ];

        $url = 'https://open.weixin.qq.com/connect/oauth2/authorize';
        $url .= '?' . http_build_query($params) . '#wechat_redirect';

        return $url;
    }

    /**
     * 通过授权Code 获取用户信息
     * @param $code
     * @return array|mixed
     */
    public function getuserinfo($code)
    {
        $params = [
            'access_token' => $this->access_token,
            'code'         => $code
        ];

        $res = json_decode($this->request("/cgi-bin/user/getuserinfo", $params), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return [];
        }

        return $res;
    }


    /**
     * 获取部门
     * @return mixed|string
     */
    public function department()
    {
        $api = "/cgi-bin/department/list?access_token={$this->access_token}";

        $res = json_decode($this->request($api, NULL), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return [];
        }

        return $res['department'];
    }

    /**
     * 获取部门成员
     * @return mixed|string
     */
    public function simplelist($department_id)
    {
        $params = [
            'access_token'  => $this->access_token,
            'department_id' => $department_id
        ];

        $res = json_decode($this->request("/cgi-bin/user/simplelist", $params), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return [];
        }

        return $res['userlist'];
    }


    private function request($api, $params, $requestType = 'get')
    {
        if (strpos($api, 'http') === FALSE) {
            $api = self::QYWECHAT_API_HOST . $api;
        }

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $api .= "?" . $params;
            }

            return httpCurl($api, '');
        }

        return httpPostJson($api, $params);
    }
}