<?php
/**
 * 美赞臣新客服务
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlySercice.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/14 17:35
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Customer;

use App\Http\Index\V1\Models\NewCustomerModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Market\DTC;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Services\Common\MiddleService;

class MjService
{
    public $type = '';

    private function encryptMj($str)
    {
        $private_key = openssl_get_privatekey(trim(file_get_contents(base_path() . '/config/key/rsa_private_key.pem')));
        openssl_sign(base64_encode($str), $crypted, $private_key, OPENSSL_ALGO_MD5);
        $encrypt = base64_encode($crypted);

        return $encrypt;
    }

    /**
     * 接口请求
     * @param $url
     * @param $params
     * @param array $header
     * @param int $timeOut
     * @return array
     */
    private function request($url, $params, $timeOut = 5)
    {
        $header = [
            'Platform-Token : MediaClick',
            'Charset : UTF8'
        ];

        $curlResult = httpPostJson($url, $params, $header, $timeOut);

        if (empty($curlResult)) {
            Log::error('调用美赞臣接口错误', ['url' => $url, 'params' => $params, 'res' => $curlResult]);

            return ['err_code' => 400, 'err_msg' => '请求美赞臣接口失败'];
        }

        return json_decode($curlResult, TRUE);

    }

    /**
     * 查询是否为美赞臣新客
     *
     * @param $mobile
     * @return array new_customer 1:新客，2:老客
     * @return array is_register 1:已注册，2:未注册
     *
     */
    public function getIsNewCustomer($mobile)
    {
        $newCustomerUrl    = config('yly.mjservice.checkmember');
        $ts                = time();
        $newCustomerParams = [
            "cellphone" => $mobile,
            "timestamp" => $ts,
            "signature" => $this->encryptMj($ts),
        ];

        $result                 = $this->request($newCustomerUrl, $newCustomerParams);
        $result['is_register']  = 2;
        $result['new_customer'] = 1;

        if ($result['err_code'] != 200) {
            $result['new_customer'] = 2;
        }

        if ($result['status'] == 102 || $result['status'] == 103) {
            $result['new_customer'] = 2;
        }

        if ($result['status'] == 101 || $result['status'] == 103) {
            $result['is_register'] = 1;
        }

        if ($result['is_register'] != 1) {
            $params = $this->getBabyInfoByMobile($mobile);
            $params && $this->registerNewCustomer($params);
        }

        // 插入日志
        $data = [
            'mobile'       => $mobile,
            'type'         => 'Mj',
            'new_customer' => $result['new_customer'],
        ];

        (new NewCustomerModel())->addYlyHaMobileList($data);
        $data['is_register']   = $result['is_register'];
        $data['data']['isNew'] = $data['new_customer'];

        return $data;
    }

    /**
     * 美赞臣双向注册
     *
     * @param array $params
     * @param array 是否接受推送信息，1为接受 0为不接受
     * @return array
     */
    public function registerNewCustomer(array $params)
    {
        $registerUrl = config('yly.mjservice.registermember');
        $ts          = time();
        $nickname    = "无";

        if(!empty($params['nickname'])){
            $nickname = $this->__getMjname($params['nickname']);
        }

        $data = [
            "cellphone"        => $params['mobile'],
            "name"             => $nickname ? $nickname : '无',
            "sourcetype"       => '101联合招募',
            "regsubchannel"    => 624,
            "acceptlastedinfo" => '1',
            "isverifycode"     => 1,
            "timestamp"        => $ts,
            "signature"        => $this->encryptMj($ts),
        ];

        !empty($params['babyStatus']) && $data['babyStatus'] = intval($params['babyStatus']);
        !empty($params['babybirth']) && $data['babybirth'] = trim($params['babybirth']);
        !empty($params['secBabyStatus']) && $data['secBabyStatus'] = intval($params['secBabyStatus']);
        !empty($params['secbabybirth']) && $data['secbabybirth'] = trim($params['secbabybirth']);

        $requestRes = $this->request($registerUrl, $data);

        $res = [
            'code' => 200,
            'msg'  => '注册成功',
            'data' => $requestRes
        ];

        if ($requestRes['err_code'] == 200) {
            (new YouZanService())->youzanCustomerCreate(['mobile' => $params['mobile']]);
            $registerParams = ['mobile' => $params['mobile']];
            !empty($params['openid']) && $registerParams['openid'] = trim($params['openid']);
            !empty($params['accountId']) && $registerParams['accountId'] = $params['accountId'];
            (new DTC())->register($registerParams);
        } else {
            $res['code'] = 400;
            $res['msg']  = $requestRes['err_msg'];
        }

        $logData = [
            'account_id'    => !empty($params['accountId']) ? $params['accountId'] : '',
            'mobile'        => $params['mobile'],
            'nickname'      => $nickname,
            'status'        => $res['code'] == 200 ? 1 : 2,
            'request_data'  => json_encode($data),
            'response_data' => json_encode($requestRes)
        ];

        (new NewCustomerModel())->addData($logData,'market_newcustomer_register_log');

        Log::info('mjRegister-res',$res);

        return $res;
    }

    private function __getMjname($str)
    {
        //只保留汉字和英文字符
        preg_match_all('/[a-zA-Z\x{4e00}-\x{9fff}]+/u', $str, $matches_1);
        $str = join('', $matches_1[0]);

        return $str;
    }

    /**
     * 获取宝宝预产期优先使用业务库查询
     * @param $mobile
     * @return array
     */
    public function getBabyInfoByMobile($mobile)
    {
        $consumerBaby = (new NewCustomerModel())->getConsumerInfo(['mobile' => $mobile]);

        $data     = ['mobile' => $mobile];
        $randDays = rand(30, 70);

        if ( !empty($consumerBaby->confinement_date)) {
            $time = strtotime($consumerBaby->confinement_date);

            if (time() - $time > 540 * 3600 * 24 || $time - time() > 280 * 3600 * 24) {
                $data['babyStatus'] = 1;
                $data['babybirth']  = date("Y-m-d", strtotime("+$randDays days"));
            } else {
                $data['babyStatus'] = $time > time() ? 1 : 2;
                $data['babybirth']  = $consumerBaby->confinement_date;
            }

            $data['nickname'] = $consumerBaby->nickname;

            return $data;
        }

        $middleUser = (new MiddleService())->getMiddleUserByMobile($mobile);
        $middleUser = json_decode($middleUser, TRUE);

        if ( !empty($middleUser['code']) && $middleUser['code'] == 200 && !empty($middleUser['data']['id'])) {

            $account_id  = $middleUser['data']['id'];
            $nickName    = $middleUser['data']['nickName'];
            $currentBaby = (new MiddleService())->getUserCurrentBaby($account_id);

            if ( !empty($currentBaby) && !empty($currentBaby['confinementDate'])) {
                $confinementTime = strtotime($currentBaby['confinementDate']);

                if (time() - $confinementTime > 540 * 3600 * 24 || $confinementTime - time() > 280 * 3600 * 24) {
                    $data['babyStatus'] = 1;
                    $data['babybirth']  = date("Y-m-d", strtotime("+$randDays days"));
                } else {
                    $data['babyStatus'] = $confinementTime > time() ? 1 : 2;
                    $data['babybirth']  = $currentBaby['confinementDate'];
                }
                $data['nickname'] = $nickName;

                return $data;
            }
        }

        return [];
    }

}
