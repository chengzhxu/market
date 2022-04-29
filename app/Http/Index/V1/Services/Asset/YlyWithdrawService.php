<?php

namespace App\Http\Index\V1\Services\Asset;

use App\Http\Index\V1\Models\Asset\ContractModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Asset\WithdrawModel;
use function PHPSTORM_META\elementType;

class YlyWithdrawService
{
    private $config = [];

    public function __construct()
    {
        $this->config = [
            'startDate'       => 1,
            'maxWithDrawlNum' => 2,
            'taxRate'         => 0.065,
            'withdrawType'    => 'GM',
            'maxApplyMoney'   => 50000,
            'minApplyMoney'   => 50
        ];
    }


    /**
     * 发起提现
     * @param array $params
     * @param $provider //发起提现的Service
     * @return array|mixed|string
     * @throws \Exception
     */
    public function beginWithdraw(array $params)
    {
        $fields = ['accountId', 'withdrawMoney', 'actualMoney', 'tax'];
        foreach ($fields as $v) {
            if (empty($params[$v])) {
                return ['code' => 400, 'msg' => "{$v}不能为空"];
            }
        }

        if (date("d") < $this->config['startDate']) {
            return ['code' => 400, 'msg' => '该日期不能提现'];
        }

        if ($params['withdrawMoney'] > $this->config['maxApplyMoney']
            || $params['withdrawMoney'] < $this->config['minApplyMoney']) {
            return ['code' => 400, 'msg' => '提现金额超过限额'];
        }

        $taxMoney    = $params['withdrawMoney'] * $this->config['taxRate'];
        $taxMoney    = ceil(strval($taxMoney * 10000 / 100)) / 100;
        $actualMoney = $params['withdrawMoney'] - $taxMoney;

        if ($params['actualMoney'] != strval($actualMoney) || $params['tax'] != strval($taxMoney)) {
            return ['code' => 400, 'msg' => '税费和实际计算金额不正确'];
        }

        $mode = new WithdrawModel();

        if ($mode->aggWithdrawNum($params['accountId'], $this->config['withdrawType']) >= $this->config['maxWithDrawlNum']) {
            return ['code' => 400, 'msg' => '本月提现次数超过限制次数'];
        }

        $docInfo = (new MiddleService())->getMiddleDocInfo($params['accountId']);

        if (empty($docInfo) || $docInfo['appVerifyStatus'] != 3) {
            return ['code' => 400, 'msg' => '您还未审核认证，暂不能提现'];
        }

        if (empty($docInfo['openId'])) {
            return ['code' => 400, 'msg' => '提现需要绑定微信'];
        }

        $contractLog = (new ContractModel())->first(
            ['account_id' => $params['accountId'], 'type' => $this->config['withdrawType']]
        );

        if (empty($contractLog) || $contractLog->contract_status != 2) {
            return ['code' => 400, 'msg' => '您未进行签约，暂不能提现'];
        }

        $checkBlack = $this->blackCheck($docInfo['phone']);

        if ($checkBlack['code'] != 200) {
            return $checkBlack;
        }

        $jifenService = new YlyxuefenService();
        $userBalance  = $jifenService->getUserBalance($params['accountId']);

        if ($userBalance['code'] != 200 || $userBalance['data']['balance'] < $params['withdrawMoney']) {
            return ['code' => 400, 'msg' => '账户余额不足，提现申请失败'];
        }

        $orderSn = $mode->createWithOrderSn($params['accountId'], $this->config['withdrawType']);

        $apply = $jifenService->applyWithdraw(
            [
                'orderSn'       => $orderSn,
                'mchid'         => 'hcp',
                'accountId'     => $params['accountId'],
                'withdrawMoney' => $params['withdrawMoney']
            ]
        );

        if ($apply['code'] != 200) {
            return ['code' => 400, 'msg' => $apply['msg']];
        }

        $mode->addData([
            'order_no'       => $orderSn,
            'mobile'         => $docInfo['phone'],
            'real_name'      => $docInfo['realName'],
            'openid'         => $docInfo['openId'],
            'account_id'     => $params['accountId'],
            'withdraw_money' => $params['withdrawMoney'],
            'actual_money'   => $actualMoney,
            'tax_money'      => $taxMoney,
            'tax_rate'       => $this->config['taxRate'] * 100,
            'type'           => $this->config['withdrawType'],
            'status'         => 0,
        ]);

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 提现审核
     * 1.通过 2.拒绝
     */
    public function audit(array $params, $provider)
    {
        if (empty($params['aduitStatus']) || empty($params['id'])) {
            return ['code' => 400, 'msg' => '参数错误'];
        }

        $model = new WithdrawModel();
        $item  = $model->first(['id' => $params['id']]);

        if (empty($item) || $item->status != 0) {
            return ['code' => 400, 'msg' => '未找到待审核数据'];
        }

        $xuefenService = new YlyxuefenService();

        if ($params['aduitStatus'] == 2) {

            $back = $xuefenService->backWithdrawal([
                'is_remit'  => 0,
                'mchid'     => 'hcp',
                'accountId' => $item->account_id,
                'orderSn'   => $item->order_no
            ]);

            if ($back['code'] != 200) {
                return ['code' => 400, 'msg' => '回滚用户余额失败,稍后再试'];
            }

            $model->updateDataKV(['id' => $item->id], ['status' => 2, 'audit_comment' => $params['auditComment']]);

            return ['code' => 200, 'msg' => 'success'];
        }

        $contract = (new ContractModel())->first(
            ['account_id' => $item->account_id, 'contract_status' => 2, 'type' => $provider->getType()]
        );

        if (empty($contract)) {
            return ['code' => 400, 'msg' => '未找到签约记录'];
        }

        $withDraw = [
            'orderSn'     => $item->order_no,
            'mobile'      => $item->mobile,
            'realName'    => $item->real_name,
            'actualMoney' => $item->actual_money,
            'identity'    => $contract->identity,
            'openId'      => $item->openid
        ];

        $withdrawRes = $provider->withdraw($withDraw);

        if ($withdrawRes['code'] != 200) {
            return ['code' => 400, 'msg' => $withdrawRes['msg']];
        }

        $model->updateDataKV(['id' => $item->id], ['status' => 1, 'audit_comment' => $params['auditComment']]);

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 获取用户余额
     */
    public function getBalanceList(array $params)
    {
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;

        if (empty($params['accountId'])) {
            return ['data' => ['list' => [], 'page' => $page, 'pageSize' => $pageSize]];
        }

        $params['mchid']    = 'hcp';
        $params['page']     = $page;
        $params['pageSize'] = $pageSize;
        !empty($params['tabType']) && $params['balanceType'] = $params['tabType'];

        $detail = (new YlyxuefenService())->userBalanceDetail($params);

        if (empty($detail) || $detail['code'] != 200) {
            return ['data' => ['list' => [], 'page' => $page, 'pageSize' => $pageSize]];
        }

        $list = [];

        if ( !empty($detail['data']['list'])) {
            foreach ($detail['data']['list'] as $k => $v) {
                $list[$k]['changeAmount']     = $v['money'];
                $list[$k]['operateType']      = $v['type'];
                $list[$k]['operateTypeDesc']  = $v['typeName'];
                $list[$k]['updateTime']       = $v['createTime'];
                $list[$k]['changeStatusDesc'] = $v['statusName'];
                $list[$k]['changeStatus']     = $v['isOut'];
            }
            $detail['data']['list'] = $list;
        }

        $detail['data']['count'] = $detail['data']['totalCount'];

        return $detail;
    }

    /**
     * 获取学分明细
     * @param array $params
     * @return array|mixed
     *
     */
    public function queryCreditsList(array $params)
    {
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;

        if (empty($params['accountId'])) {
            return ['data' => ['list' => [], 'page' => $page, 'pageSize' => $pageSize]];
        }

        $filter['mchid']     = 'hcp';
        $filter['page']      = $page;
        $filter['pageSize']  = $pageSize;
        $filter['accountId'] = $params['accountId'];

        $list = (new YlyxuefenService())->queryXuefenList($filter);

        $list['data']['count']    = $list['data']['total'];
        $list['data']['pageSize'] = $list['data']['size'];

        return $list;
    }

    /**
     * 获取用户账户详情
     * @param array $params
     * @return array
     */
    public function getUserCreditsInfo(array $params)
    {

        $xfParams = [
            'account_id' => $params['accountId'],
            'mchid'      => 'hcp',
        ];

        $jifenService = new YlyxuefenService();
        $credits      = $jifenService->queryTotalXuefen($xfParams);

        $data = [
            "totalScore"       => 0,
            "availableScore"   => 0,
            "ineffectiveScore" => 0,
            "isLock"           => 0,
            "balance"          => 0
        ];

        if ($credits['code'] == 200) {
            $data = array_merge($data, $credits['data']);
        }

        $userBalance = $jifenService->getUserBalance($params['accountId']);

        if ($userBalance['code'] == 200) {
            $data['balance'] = $userBalance['data']['balance'];
        }

        return $data;
    }


    /**
     * 获取提现记录
     */
    public function queryWithdrawList(array $params)
    {
        $filter   = [];
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;

        !empty($params['mobile']) && $filter[] = ['mobile', '=', $params['mobile']];
        !empty($params['orderNo']) && $filter[] = ['order_no', '=', $params['orderNo']];
        !empty($params['realName']) && $filter[] = ['real_name', '=', $params['realName']];
        !empty($params['timeStart']) && $filter[] = ['create_time', '>=', $params['timeStart']];
        !empty($params['timeEnd']) && $filter[] = ['create_time', '<=', $params['timeEnd']];
        !empty($params['startMoney']) && $filter[] = ['withdraw_money', '>=', $params['startMoney']];
        !empty($params['endMoney']) && $filter[] = ['withdraw_money', '<=', $params['endMoney']];
        isset($params['status']) && $filter[] = ['status', '=', $params['status']];

        $mode = new WithdrawModel();

        $res = $mode->queryOrders($filter, ['*'], $page, $pageSize);

        if ( !empty($res['list'])) {
            foreach ($res['list'] as &$v) {
                $v->account_id = $v->account_id . '';
            }
        }

        $res['page']     = $page;
        $res['pageSize'] = $pageSize;

        return $res;
    }

    /**
     * 提现回调通知
     * @param array $params
     */
    public function withdrawNotice(array $params, $provider)
    {
        if (empty($params) || empty($params['requestId']) || empty($params['status'])) {
            return FALSE;
        }
        $model = new WithdrawModel();
        $model->saveNoticeLog(
            [
                'request_id'   => $params['requestId'],
                'status'       => $params['status'],
                'request_body' => json_encode($params, 256)
            ]
        );

        $sign = $provider->getSign($params);

        if ($sign != $params['sign']) {
//            return FALSE;
        }

        $item = $model->first(['order_no' => $params['requestId']]);
        if (empty($item) || $item->status != 1) {
            return FALSE;
        }

        if ($params['status'] == 1) {

            $balanceRes = (new YlyxuefenService())->completeWithdraw(
                [
                    'mchid'     => 'hcp',
                    'accountId' => $item->account_id,
                    'orderSn'   => $item->order_no
                ]
            );

            if ($balanceRes['code'] == 200) {
                $model->updateDataKV(['id' => $item->id], ['status' => 3]);

                return TRUE;
            }

        } else {

            $balanceRes = (new YlyxuefenService())->backWithdrawal(
                [
                    'is_remit'  => 1,
                    'mchid'     => 'hcp',
                    'accountId' => $item->account_id,
                    'orderSn'   => $item->order_no
                ]
            );

            if ($balanceRes['code'] == 200) {
                $model->updateDataKV(['id' => $item->id], ['status' => 4]);

                return TRUE;
            }

        }

        return FALSE;

    }


    /**
     * 查询是否是黑白名单用户
     */
    public function blackCheck($mobile)
    {
        $url = config('yly.doctor.web_host') . '/app/doctor/withdrawcheck';

        $res = httpPostJson($url, ['mobile' => $mobile], ['token:' . env('DOCTOR_API_TOKEN')]);
        $res = json_decode($res, TRUE);

        if (empty($res)) {
            return ['code' => 400, 'msg' => '风控校验未通过，暂不能提现'];
        }

        return $res;
    }
}
