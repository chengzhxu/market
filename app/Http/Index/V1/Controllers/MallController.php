<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MallController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/5/12 13:05
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Index\V1\Models\NewCustomerModel;
use Illuminate\Http\Request;
use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Market\FenXiao;
use App\Http\Index\V1\Services\YouZanService;

class MallController extends BaseController
{

    private $request;

    public function __construct(Request $Request)
    {
        $this->request = $Request;
    }


    public function getShareMaterial()
    {
        $params = $this->validate($this->request, [
            'itemId'    => 'int|required',
            'accountId' => 'int|required',
            'type'      => 'required',
            'targetUrl' => 'string'
        ]);

        if ( !method_exists($this, $params['type'])) {
            return $this->response([], 'type类型暂不支持', 40016);
        }

        $data = $this->{$params['type']}($params);

        return $this->response($data);
    }

    public function skipShoping()
    {
        $params = $this->request->input();
        $user   = $this->request->ylyAuthUser;

        if ( !empty($params['accountId']) && ( !empty($user['accountId']) || !empty($user['unionid']))) {

            $commissionData = [
                'unionid'        => !empty($user['unionid']) ? $user['unionid'] : '',
                'accountId'      => !empty($user['accountId']) ? $user['accountId'] : '',
                'fromAccountId'  => $params['accountId'],
                'remark'         => 'skipShoping',
                'agentRole'      => 'HCP',
                'commissionType' => 1,
                'commissionTime' => date("Y-m-d H:i:s")
            ];

            (new FenXiao())->save($commissionData);

            if ( !empty($params['itemId'])) {

                $commissionData['commissionType'] = 4;
                $commissionData['commissionId']   = $params['itemId'];

                (new FenXiao())->save($commissionData);
            }

            if ( !empty($params['targetUrl'])) {
                $pathArr = parse_url($params['targetUrl']);
                parse_str($pathArr['query'], $querrArray);

                if ( !empty($querrArray['alias'])) {
                    $goods = (new YouZanService())->getGoodsDetailAlias(trim($querrArray['alias']));

                    if ( !empty($goods)) {
                        $commissionData['commissionType'] = 4;
                        $commissionData['commissionId']   = $goods['data']['goods']['id'];

                        (new FenXiao())->save($commissionData);
                    }
                }
            }
        }

        $url = 'https://shop43376772.youzan.com/v2/showcase/homepage?alias=MEhVSM4uFL';

        if ( !empty($params['itemId'])) {
            $goods = (new MiddleService)->getMarketSalesGoodsItem($params['itemId']);
            !empty($goods['detailUrl']) && $url = $goods['detailUrl'];

        } else if ( !empty($params['targetUrl'])) {
            $url = $params['targetUrl'];
        }

        return redirect($url);
    }

    public function shoping($params)
    {
        $imLink = $url = env('APP_URL') . '/v1/mall/skipshoping?' . http_build_query($params);

        if ( !empty($params['targetUrl'])) {

            $pathArr = parse_url($params['targetUrl']);

            if ((strpos($pathArr['path'], '/wscgoods/detail/') !== FALSE || strpos($pathArr['path'], '/showcase/detail/'))
                && isset($pathArr['query']) && strpos($pathArr['query'], 'alias=') === FALSE) {
                parse_str($pathArr['query'], $querrArray);
                $querrArray = array_merge($querrArray,
                    ['alias' => str_replace(['/wscgoods/detail/', '/showcase/detail/'], ['', ''], $pathArr['path'])]
                );

                $params['targetUrl'] = $pathArr['scheme'] . '://' . $pathArr['host'] . $pathArr['path'] . '?' . http_build_query($querrArray);
            }

            $imLink = $params['targetUrl'];
        }

        $data = [
            'link'   => $url,
            'imLink' => $imLink,
        ];

        return $data;
    }

    public function checkOrders()
    {
        $params = $this->request->input();

        $filter = [
            'start_created' => $params['startTime'] ?? '2021-08-17 10:00:00',
            'end_created'   => $params['endTime'] ?? '2021-08-18 23:00:00',
            'page_size'     => 200
        ];

        $data = (new YouZanService())->searchOrders($filter);

        if ( !empty($data['full_order_info_list'])) {
            foreach ($data['full_order_info_list'] as $v) {
                if ($v['full_order_info']['order_info']['pay_type'] > 0) {
                    $data['orders'][] = $v['full_order_info']['order_info']['tid'];
                }
            }
        }

        return $this->response($data);
    }

    public function visitNotice()
    {
        $params = $this->validate($this->request, [
            'name'        => 'required|max:200',
            'mobile'      => 'string|max:20',
            'email'       => 'string|max:50',
            'theme'       => 'string|max:100',
            'description' => 'max:200'
        ]);

        if (empty($params['mobile']) && empty($params['email'])) {
            return $this->response([], '请填写一种联系方式', 400);
        }

        if (empty($params['theme']) && empty($params['description'])) {
            return $this->response([], '请填写主题或内容', 400);
        }

        $data = [
            'user_name'   => $params['name'],
            'mobile'      => $params['mobile'] ?? '',
            'email'       => $params['email'] ?? '',
            'theme'       => $params['theme'] ?? '',
            'description' => $params['description'] ?? '',
            'ip'          => $this->request->ip()
        ];

        (new NewCustomerModel())->saveTemVisitLog($data);

        $content = "运营通知： \n有访客留言请及时处理,访客信息如下\n姓名：{$data['user_name']}\n电话：{$data['mobile']}\n";
        $content .= "邮箱：{$data['email']}\n主题：{$data['theme']}\n内容：{$data['description']}";

        dingNotify($content, config('app.dingNotify.yunying_robot_token'));

        return $this->response();
    }

}