<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Models\Asset\ContractModel;
use App\Http\Index\V1\Services\Asset\GongmaoService;
use Illuminate\Http\Request;

class UserBalanceController extends BaseController
{
    private $request;
    private $withdrawService;
    private $withdrawType;

    public function __construct(Request $Request, GongmaoService $withdrawService)
    {
        $this->withdrawType    = "Gongmao";
        $this->request         = $Request;
        $this->withdrawService = $withdrawService;
    }

    /**
     * 查询是否完成用户签约
     * 1:未签约，2:已签约
     * @return \App\Http\Base\Controllers\json
     */
    public function contractStatus()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'accountId,mobile,userName,identity,idFrontImg,idSideImg'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $model = new ContractModel();
        $item  = $model->first(['account_id' => $params['accountId'], 'type' => $this->withdrawType]);

        if (empty($item)) {
            $this->withdrawService->syncIdfile($params);
        }
        
        var_dump($item);
        exit;

        $res = $this->withdrawService->queryContractStatus($params);

        return $this->response($res);
    }

    /**
     * 签约
     * @return \App\Http\Base\Controllers\json
     */
    public function signContract()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'accountId,mobile,userName,identity,idFrontImg,idSideImg'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $res = $this->withdrawService->signContract($params);

        return $this->response($res);

    }

    /**
     * 获取用户余额
     */
    public function getUserBalance()
    {

    }

    /**
     * 获取余额列表
     */
    public function getBalanceList()
    {

    }

    /**
     * 开始提现
     */
    public function beginWithdraw()
    {

    }

    /**
     * 提现成功
     */
    public function withdrawSuccess()
    {

    }
}