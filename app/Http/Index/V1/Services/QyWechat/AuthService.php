<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  BaseService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/20 19:26
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\QyWechat;

use Illuminate\Support\Facades\Redis;

final class AuthService
{
    private $corpid;
    private $corpsecret;

    public function __construct($corpid, $corpsecret)
    {
        $this->corpid     = $corpid;
        $this->corpsecret = $corpsecret;
    }

    public function access_token()
    {
        $cacheKey = "market:QyToken:" . md5($this->corpid . $this->corpsecret);

        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }
        
        $url = "https://qyapi.weixin.qq.com/cgi-bin/gettoken?corpid={$this->corpid}&corpsecret={$this->corpsecret}";

        $res = json_decode(httpGet($url, ''), TRUE);

        if (empty($res) || $res['errcode'] != 0) {
            return '';
        }

        Redis::setex($cacheKey, 7000, $res['access_token']);

        return $res['access_token'];
    }


}