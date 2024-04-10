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

class MiddleMpAuthService
{
    private $mpconfig;

    public function __construct($config = [])
    {
        $this->mpconfig['appId']     = !empty($config['appId']) ? $config['appId'] : config('yly.wxconfig.consumer.appId');
        $env = env('EVENT_ENVIRONMENT');
        // 测试环境只有一个用户公众号，所以暂时将此处的测试公众号绑定在测试用户公众号下
        $this->mpconfig['doc_appId'] = $env == 'pro' ? config('app.wxAppId.doctor') : config('app.wxAppId.consumer');
        $this->mpconfig['mpAuthUrl'] = !empty($config['mpAuthUrl']) ? $config['mpAuthUrl'] : config('app.pushMsg.outernet_host');
    }

    /**
     * 跳转中台授权
     * @param $targetUrl
     */
    public function auth($targetUrl, $isDoctor = false, $isBase = false)
    {
        $url    = $this->mpconfig['mpAuthUrl'] . '/yly-front/v1/auth/wxgetcode';
        $params = [
            'appId'     => $isDoctor ? $this->mpconfig['doc_appId'] : $this->mpconfig['appId'],
            'targeturl' => $targetUrl,
            'isBase' => $isBase
        ];
        $redirect_url = $url. '?' . http_build_query($params);

        header("Location: $redirect_url");
        exit;
    }

    /**
     * 判断当前jwt中的信息是不是和当前环境一致
     */
    public function isSameEnv($jwt, $isDoctor = false)
    {
        if (!empty($jwt['appid'])) {
            return $jwt['appid'] == ($isDoctor ? $this->mpconfig['doc_appId'] : $this->mpconfig['appId']);
        }
        return true;
    }


}
