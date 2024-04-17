<?php

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Models\Asset\ContractModel;
use App\Http\Index\V1\Models\Asset\WithdrawModel;
use App\Http\Index\V1\Services\Asset\GongmaoService;
use App\Http\Index\V1\Services\Asset\YlyWithdrawService;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use function Matrix\trace;

class UserBalanceController extends BaseController
{
    private $request;
    private $withdrawService;
    private $withdrawType;

    public function __construct(Request $Request, GongmaoService $withdrawService)
    {
        $this->withdrawType    = "GM";
        // 工猫新的账户公司
        $this->merchantType    = "DT";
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
            'accountId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $model = new ContractModel();
        $item  = $model->first(['account_id' => $params['accountId'], 'type' => $this->withdrawType, 'merchant_type' => $this->merchantType]);

        if (empty($item) || $item->syncuser_status != 2 || $item->contract_status != 2) {
            return $this->response(['status' => 1]);
        }

        // 临时改 后续优化
//        $fields = ['userName' => $item->user_name, 'identity' => $item->identity];
//
//        $res = $this->withdrawService->queryContractStatus($fields);
//
//        return $this->response($res);
        return $this->response(['status' => 2,'msg' => 'success']);
    }

    /**
     * 用工猫的签约页面成功后的跳转接口
     */
    public function signSuccess()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'accountId,mobile,userName'
        );
        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }
        $model = new ContractModel();
        $item  = $model->first(['account_id' => $params['accountId'], 'type' => $this->withdrawType, 'merchant_type' => $this->merchantType]);
        $data = [
            'account_id'      => $params['accountId'],
            'user_name'       => $params['userName'],
            'mobile'          => $params['mobile'],
            'type'            => $this->withdrawType,
            'merchant_type' => $this->merchantType,
            'syncuser_status' => 2,
            'contract_status' => 2
        ];
        if (empty($item)) {
            $model->addData($data);
        } else {
            $model->updateDataKV(['id' => $item->id], $data);
        }

        return $this->response(['status' => 2,'msg' => 'success']);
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

        $model = new ContractModel();
        $item  = $model->first(['account_id' => $params['accountId'], 'type' => $this->withdrawType]);

        $data = [
            'account_id'      => $params['accountId'],
            'user_name'       => $params['userName'],
            'mobile'          => $params['mobile'],
            'identity'        => $params['identity'],
            'idfront_img'     => $params['idFrontImg'],
            'idside_img'      => $params['idSideImg'],
            'type'            => $this->withdrawType,
            'syncuser_status' => 2,
            'contract_status' => 2
        ];

        $syncFile = $this->withdrawService->syncIdfile($params);
        if ($syncFile['code'] != 200) {
            return $this->response($params, $syncFile['msg'], $syncFile['code']);
        }

        $syncUser = $this->withdrawService->syncUser($params);
        if ($syncUser['code'] != 200) {
            return $this->response($params, $syncUser['msg'], $syncUser['code']);
        }

        $res = $this->withdrawService->signContract($params);
        if ($res['code'] != 200) {
            return $this->response($params, $res['msg'], $res['code']);
        }

        if (empty($item)) {
            $model->addData($data);
        } else {
            $model->updateDataKV(['id' => $item->id], $data);
        }

        return $this->response($params, $res['msg'], $res['code']);

    }

    /**
     * 获取余额列表
     */
    public function getBalanceList()
    {
        $params = $this->request->input();
        $user   = $this->request->ylyAuthUser;
        if ( !empty($user)) {
            $params['accountId'] = $user['accountId'];
        }

        $res = (new YlyWithdrawService())->getBalanceList($params);

        return $this->camelResponse($res['data']);
    }


    /**
     * 获取学分列表
     */
    public function getCreditsList()
    {
        $params = $this->request->input();
        $user   = $this->request->ylyAuthUser;
        if ( !empty($user)) {
            $params['accountId'] = $user['accountId'];
        }

        $res = (new YlyWithdrawService())->queryCreditsList($params);

        return $this->camelResponse($res['data']);
    }


    /**
     * 获取账户详情
     */
    public function getCreditsInfo()
    {
        $params = $this->request->input();
        $user   = $this->request->ylyAuthUser;
        if ( !empty($user)) {
            $params['accountId'] = $user['accountId'];
        }

        $data = (new YlyWithdrawService())->getUserCreditsInfo($params);

        return $this->camelResponse($data);
    }

    /**
     * 开始提现
     */
    public function beginWithdraw()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'withdrawMoney,actualMoney,tax'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 400);
        }

        $user = $this->request->ylyAuthUser;
        if ( !empty($user)) {
            $params['accountId'] = $user['accountId'];
        }

        $res = (new YlyWithdrawService())->beginWithdraw($params);

        return $this->response([], $res['msg'], $res['code']);
    }

    /**
     * 提现审核
     */
    public function withDrawAudit()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'aduitStatus,id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 400);
        }

        if (empty($params['auditComment']) && $params['aduitStatus'] == 2) {
            return $this->response([], '驳回提现请填写审核意见', 400);
        }

        $params['auditComment'] = !empty($params['auditComment']) ? $params['auditComment'] : '';
        $res                    = (new YlyWithdrawService())->audit($params, $this->withdrawService);

        return $this->response([], $res['msg'], $res['code']);
    }

    /**
     * 批量审核
     */
    public function withdrawBatchAudit()
    {
        $params = $this->request->json()->all();
        if (empty($params) || empty($params['ids'])) {
            return $this->response([], '请选择审核数据', 400);
        }

        $success = 0;
        $total   = count($params['ids']);

        foreach ($params['ids'] as $v) {
            $filter = [
                "aduitStatus"  => 1,
                "auditComment" => "审核通过",
                "id"           => $v
            ];

            $res = (new YlyWithdrawService())->audit($filter, $this->withdrawService);

            if ($res['code'] == 200) {
                $success++;
            }
        }

        return $this->response([], "总计审核{$total}条数据，成功{$success}条");
    }


    /**
     * 提现订单列表
     */
    public function withdrawOrders()
    {
        $params = $this->request->input();

        $list = (new YlyWithdrawService())->queryWithdrawList($params);

        return $this->camelResponse($list);
    }

    /**
     * 提现回调
     */
    public function withdrawNotice()
    {
        $params = $this->request->post();
        Log::info('withdrawNotice', $params);

        $res = (new YlyWithdrawService())->withdrawNotice($params, $this->withdrawService);
        Log::info('withdrawNotice-Res', [$res]);
        if ($res) {
            return json_encode(['success' => TRUE]);
        }

        return NULL;
    }
}
