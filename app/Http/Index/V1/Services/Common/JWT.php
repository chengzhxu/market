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


use Lcobucci\JWT\Parser;
use Lcobucci\JWT\Signer\Keychain;
use Lcobucci\JWT\Signer\Rsa\Sha256;


class JWT
{

    /**
     * 获取payload
     *
     * @author   Dylan
     * @datetime 2019/11/4 18:01
     *
     * @param          $jwt
     * @return array|mixed|object
     */
    public static function getPayload($jwt)
    {
        $signer = new Sha256();
        $keychain = new Keychain();

        $parse = (new Parser())->parse($jwt);
        $isVerified = $parse->verify($signer, $keychain->getPublicKey(self::getPublicKey()));

        if (!$isVerified) {
            return [];
        }

        $payload = $parse->getClaims();
        $payload = \GuzzleHttp\json_decode(\GuzzleHttp\json_encode($payload), true);

        return $payload;
    }

    /**
     * 获得公钥
     *
     * @author   Dylan
     * @datetime 2019/11/4 15:27
     * @return string
     */
    private static function getPublicKey()
    {
        return trim("-----BEGIN PUBLIC KEY-----
MFwwDQYJKoZIhvcNAQEBBQADSwAwSAJBANjY8v0ZMRUx8smA0lO/yU6+N+dVprLY
q4RPO3je2y9Q6SOB+oV8HP6tfb00nc5RZpLBay/E4laH5vvavJGG3scCAwEAAQ==
-----END PUBLIC KEY-----");
    }

}
