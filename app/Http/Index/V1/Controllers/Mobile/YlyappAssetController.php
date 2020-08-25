<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlyAssetController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/5 11:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Mobile;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use Illuminate\Support\Facades\Log;

class YlyappAssetController extends BaseController
{
    private $role = ['consumer' => 3, 'doctor' => 1];

    /**
     * APP获取用户布谷花总数量
     *
     * @param Request $Request
     * @return \App\Http\Base\Controllers\json
     */
    public function getBuguhua(Request $Request)
    {
        $params = $Request->input();

        $params['mobile']    = $Request->ylyAuthUser['phone'];
        $params['user_role'] = $this->role[$Request->ylyAuthUser['identity']];
        Log::info($Request->url(), $params);
        $data = (new BuguhuaService())->getBuguhua($params);

        return $this->response($data['data'], $data['msg'], $data['code']);
    }

    //赠送布谷花
    public function presentBuguhua(Request $Request)
    {
        $params = $Request->json()->all();

        $valida = $this->validateCheck($params, 'recipientsId,num,recipientsRole');

        if ($valida !== TRUE) {
            return $this->response([], $valida, 61003);
        }

        $params['mobile']    = $Request->ylyAuthUser['phone'];
        $params['user_role'] = $this->role[$Request->ylyAuthUser['identity']];
        $params['account_id'] = $Request->ylyAuthUser['accountId'];

        Log::info($Request->url(), $params);
        $res = (new BuguhuaService())->present($params);

        return $this->response((object)[],$res['msg'],$res['code']);
    }

}