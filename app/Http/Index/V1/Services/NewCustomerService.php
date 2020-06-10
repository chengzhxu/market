<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\NewCustomerModel;
use App\Http\Index\V1\Models\YlyShopUsersModel;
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
        $ylyNewCustomer = (new YlyShopUsersModel())->getNewCustomer($mobile);

        if (!empty($ylyNewCustomer) && $ylyNewCustomer->is_lock == 1) {
            $isNewCustomer = $ylyNewCustomer->new_customer == 1 ? 1 : 0;
        } else {
            $result = $this->getWyethIsNewCustomer($mobile);
            if ($result['code'] != 200) return $this->response();

            $isNewCustomer = $result['data']['is_new_customer'];

            // 如果状态不同， 则同步新客
            if (is_null($ylyNewCustomer) || ($isNewCustomer == 1 && $ylyNewCustomer->new_customer == 2) || ($isNewCustomer == 0 && $ylyNewCustomer->new_customer == 1)) {
                $this->syncNewCustomerToYouZan($mobile, $isNewCustomer);
                $this->syncNewCustomerToRenRen($mobile, $isNewCustomer);
            }
        }

        return $this->response(['code' => 200, 'is_new_customer' => $isNewCustomer]);

    }

    /**
     * 获取惠氏新客
     *
     * @param $mobile
     * @return array
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function getWyethIsNewCustomer($mobile)
    {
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

            return ['code' => 500, 'msg' => '操作失败'];
        }

        $curlResult = xml2Json($curlResult);
        if (!$curlResult['Flag']) { // 如果请求成功 Flag标志为false
            Log::error('url='.$newCustomerUrl.', params='.\GuzzleHttp\json_encode($newCustomerParams).', return='.$curlResult);

            return ['code' => 500, 'msg' => '惠氏新客接口查询失败'];
        }

        $isGaoMan = $curlResult['isgaoman'] == 0;
        $isNewCustomer = $isGaoMan ? 1 : 0;

        (new NewCustomerModel())->addYlyHaMobileList($mobile, $isNewCustomer);

        // 同步新客标签到有赞商城，人人商城

        return ['code' => 200, 'data' => ['is_new_customer' => $isNewCustomer]];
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

    /**
     * 同步新客到有赞
     *
     * @param $mobile
     * @param $isNewCustomer
     */
    public function syncNewCustomerToYouZan($mobile, $isNewCustomer)
    {
        $tagName = config('yly.youzan.new_customer_tag');

        $url = config('yly.youzan.api_url');

        $apiName =  $isNewCustomer ? 'youzan.scrm.tag.relation.add' : 'youzan.scrm.tag.relation.delete';

        $yzParams = [
            'apiName' => $apiName,
            'apiVersion' => '4.0.0',
            'kdtId' => config('yly.youzan.kdtId'),
            'params' => [
                'account_type' => 'Mobile',
                'account_id' => strval($mobile),
                'tags' => [
                    ['tag_name' => $tagName]
                ]
            ]
        ];

        $response = curlPost($url, $yzParams);
        Log::info('yly-youzan-res: url=' . $url . ', yzParams=' . \GuzzleHttp\json_encode($yzParams, JSON_UNESCAPED_UNICODE) . ', result=' . $response);
    }

    /**
     * 同步新客到人人商城
     *
     * @param $mobile
     * @param $isNewCustomer
     */
    public function syncNewCustomerToRenRen($mobile, $isNewCustomer)
    {
        $url = config('yly.renren.api_new_customer_url');

        $rrParams = [
            'mobile' => $mobile,
            'is_new_customer' => $isNewCustomer
        ];

        $response = curlPost($url, $rrParams);
        Log::info('yly-renren-res: url=' . $url . ', yzParams=' . \GuzzleHttp\json_encode($rrParams, JSON_UNESCAPED_UNICODE) . ', result=' . $response);
    }
}
