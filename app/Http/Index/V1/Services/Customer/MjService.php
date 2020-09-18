<?php
/**
 * 惠氏服务类
 * User: Sean
 * Date: 2020/7/22
 * Time: 10:51
 */

namespace App\Http\Index\V1\Services\Customer;


use App\Http\Index\V1\Models\NewCustomerModel;
use Illuminate\Support\Facades\Log;

class WyethService
{
    public $type = '';

    /**
     * 构建惠氏新客接口的参数
     *
     * @param $mobile
     * @return array
     */
    private function buildWyethParams($mobile)
    {
        $ts    = time();
        $token = config('yly.wyeth.wyeth_token');
        $sig   = md5($token . $ts);

        $mobileTelMD5 = wyethMobileMD5($mobile);

        $jsonParameter = [
            "token"     => $token,
            "ts"        => $ts,
            "sig"       => $sig,
            "mobiletel" => $mobileTelMD5,
        ];

        return [
            "JsonParameter" => json_encode($jsonParameter)
        ];
    }

    /**
     * 接口请求
     * @param $url
     * @param $params
     * @param array $header
     * @param int $timeOut
     * @return array
     */
    private function request($url, $params, $header = [], $timeOut = 5)
    {
        $curlResult = httpPostUrlencoded($url, $params, $header, $timeOut);
        if (isset($curlResult['error']) || empty($curlResult)) {
            Log::error('调用惠氏接口错误', ['url' => $url, 'params' => $params, 'res' => $curlResult]);
            return [
                'code' => 3000131,
                'msg'  => '调用惠氏接口错误'
            ];
        }

        $curlResult = xml2Json($curlResult);
        Log::debug('调试', $curlResult);
        if (!isset($curlResult['Flag']) || !$curlResult['Flag']) {
            Log::error('惠氏新客接口解析失败', ['url' => $url, 'params' => $params, 'res' => $curlResult]);
            return [
                'code' => 3000132,
                'msg'  => '惠氏新客接口解析失败'
            ];
        }

        return [
            'code' => 200,
            'data' => $curlResult
        ];
    }

    /**
     * 根据会员手机号获取惠氏新客
     *
     * @param $mobile
     * @return array isNew 1:新客，2:老客
     *
     */
    public function getIsNewCustomer($mobile)
    {
        $newCustomerUrl    = config('yly.wyeth.url_get_member_info_by_mobile_md5');
        $newCustomerParams = $this->buildWyethParams($mobile);

        $result = $this->request($newCustomerUrl, $newCustomerParams);
        if ($result['code'] != 200) {
            $result['data'] = ['isNew' => 2];
        } else {
            $result['data'] = ['isNew' => isset($result['data']['isgaoman']) && $result['data']['isgaoman'] == 0 ? 1 : 2];
        }

        // 插入日志
        $data = [
            'mobile'       => $mobile,
            'type'         => 'wyeth',
            'new_customer' => $result['data']['isNew'] == 1 ? 1 : 2
        ];

        (new NewCustomerModel())->addYlyHaMobileList($data);
        return $result;
    }
}
