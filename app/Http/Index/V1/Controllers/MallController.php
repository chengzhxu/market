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

use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use Illuminate\Http\Request;
use App\Http\Base\Controllers\BaseController;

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
            'type'      => 'required'
        ]);

        $url = 'https://shop43376772.youzan.com/v2/showcase/homepage?alias=MEhVSM4uFL';

        if ($params['type'] == 'shoping') {
            $url = $this->request->root().'/v1/mall/skipshoping';
        }

        $data = ['link' => $url];

        return $this->response($data);
    }

    public function skipShoping()
    {
        $params = $this->request->input();

        if ( !empty($params['account_id']) && !empty($this->wxuser)) {
            $agent = [
                'account_id' => $params['account_id'],
                'agentRole'  => empty($params['agentRole']) ? 'HCP' : $params['agentRole'],
            ];
        }

        $url = 'https://shop43376772.youzan.com/v2/showcase/homepage?alias=MEhVSM4uFL';
        if ( !empty($params['itemId'])) {
            $goods = (new MarketService())->getGoodsDetail($params);
            !empty($goods['detailUrl']) && $url = $goods['detailUrl'];

            if (intval($goods['newCustomerPrice']) > 0 && !empty($goods['couponId'])) {
                $url = config('market_host') . "/v1/mobile/newcustomer/marketsales?itemId=" . $goods['itemId'];
            }
        }

        return redirect($url);
    }


}