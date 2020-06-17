<?php

namespace App\Http\Index\V1\Services;


use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\NewCustomerModel;
use App\Http\Index\V1\Models\Market\WyethUsersModel;
use App\Utils\ToolsUtil;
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
        $ylyNewCustomer = (new WyethUsersModel())->getNewCustomer($mobile);

        $result = $this->getWyethIsNewCustomer($mobile);
        if ($result['code'] != 200) { // 获取惠氏接口失败 => 老客
            $isWyethNewCustomer = 0;
        } else {
            $isWyethNewCustomer = $result['data']['is_new_customer'];
        }

        if ( !empty($ylyNewCustomer) ) {
            $isNewCustomer = $ylyNewCustomer->new_customer == 1 ? 1 : 0;
            if ($ylyNewCustomer->have_bought == 1) {
                return $this->response(['is_new_customer' => $isNewCustomer]);
            }

            if ($isWyethNewCustomer == $isNewCustomer) {
                return $this->response(['is_new_customer' => $isNewCustomer]);
            }

        } else {
            $isNewCustomer = $isWyethNewCustomer;
            $newCustomer = [
                'mobile' => $mobile,
                'new_customer' => $isNewCustomer ? 1 : 2,
                'have_bought' => 0,
                'is_notify' => 2,
                'remark' => '新客查询获取'
            ];

            (new WyethUsersModel())->addNewCustomer($newCustomer);
        }

        $this->syncNewCustomerToYouZan($mobile, $isNewCustomer);
        $this->syncNewCustomerToRenRen($mobile, $isNewCustomer);

        return $this->response(['is_new_customer' => $isNewCustomer]);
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

        $curlResult = ToolsUtil::curlPostForm($newCustomerUrl, $newCustomerParams);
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

            return ['code' => 3005500, 'msg' => '操作失败'];
        }

        $curlResult = xml2Json($curlResult);
        if (!$curlResult['Flag']) { // 如果请求成功 Flag标志为false
            Log::error('url='.$newCustomerUrl.', params='.\GuzzleHttp\json_encode($newCustomerParams).', return='.$curlResult);

            return ['code' => 3005501, 'msg' => '惠氏新客接口查询失败'];
        }

        $isNewCustomer = $curlResult['isgaoman'] == 0 ? 1 : 0;

        (new NewCustomerModel())->addYlyHaMobileList($mobile, $isNewCustomer);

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

        $response = ToolsUtil::curlPost($url, $yzParams);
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

        $response = ToolsUtil::curlPost($url, $rrParams);
        Log::info('yly-renren-res: url=' . $url . ', yzParams=' . \GuzzleHttp\json_encode($rrParams, JSON_UNESCAPED_UNICODE) . ', result=' . $response);
    }
}
