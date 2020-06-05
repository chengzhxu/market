<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\NewCustomerModel;
use Illuminate\Support\Facades\Log;

class NewCustomerService extends BaseService
{
    /**
     * 新客接口
     *
     * @param $mobile
     * @return \Illuminate\Http\JsonResponse
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function sync($mobile)
    {
        $mobile = '15155390732';

        $newCustomerUrl =  config('yly.wyeth.url_get_member_info_by_mobile_md5');
        $newCustomerParams = $this->buildWyethParams($mobile);

        $curlResult = curlPostForm($newCustomerUrl, $newCustomerParams);
        if (isset($curlResult['error'])) { // curl报错, 记录历史数据
            $data = [
                'mobile'   => $mobile,
                'if_type'  => 4,
                'requests' => $newCustomerParams,
                'results'  => \GuzzleHttp\json_encode($curlResult['error']),
                'remark'   => $newCustomerUrl
            ];

            // 增加日志
            (new NewCustomerModel())->addWyethIfLog($data);

            return $this->response([], '操作失败', 500);
        }

        $curlResult = xml2Json($curlResult);
        if (!$curlResult['Flag']) { // 如果请求成功 Flag标志为false
            Log::error('url='.$newCustomerUrl.', params='.\GuzzleHttp\json_encode($newCustomerParams).', return='.$curlResult);

            return $this->response([], '惠氏新客接口查询失败', 500);
        }

        $isGaoMan = $curlResult['isgaoman'] == 0;
        $isNewCustomer = $isGaoMan ? 1 : 0;

        (new NewCustomerModel())->addYlyHaMobileList($mobile, 0, $isNewCustomer);

        // 同步新客标签到有赞商城，人人商城

        return $this->response(['is_new_member' => $isGaoMan]);
    }

    /**
     * 构建惠氏新客接口的参数
     *
     * @param $mobile
     * @return array
     */
    private function buildWyethParams($mobile)
    {
        $ts = time();
        $token = config('yly.wyeth.wyeth_token');
        $sig = md5($token . $ts);

        $mobileTelMD5 = wyethMobileMD5($mobile);

        $jsonParameter = [
            "token"     => $token,
            "ts"        => $ts,
            "sig"       => $sig,
            "mobiletel" => $mobileTelMD5,
        ];

        return [
            "JsonParameter" => \GuzzleHttp\json_encode($jsonParameter)
        ];
    }
}
