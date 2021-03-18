<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingTaskService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/8 11:53
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCouponReceiveLogModel;
use App\Http\Index\V1\Models\Asset\DingdingModel;
use App\Http\Index\V1\Models\DoctorModel;
use App\Http\Index\V1\Models\NhcpbModel;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Common\DingdingService;
use App\Http\Index\V1\Models\RenRenModel;

class DingdingTaskService
{

    /**
     * 拆解钉钉审批流程数据入库
     * @params $detailResponse
     */
    public function addProcessinstanceData($detailResponse, $process_code)
    {
        $record                      = [];
        $record['status']            = 1;
        $record['process_id']        = $detailResponse['process_instance']['business_id'];
        $record['originator_userid'] = $detailResponse['process_instance']['originator_userid'];
        $record['process_code']      = $process_code;
        $formComponentValues         = $detailResponse['process_instance']['form_component_values'];

        !empty($detailResponse['operation_type']) && $record['operation_type'] = $detailResponse['operation_type'];

        $item = (new DingdingModel())->first(['process_id' => $detailResponse['process_instance']['business_id']]);
        if ( !empty($item) || $detailResponse['process_instance']['status'] != 'COMPLETED' || $detailResponse['process_instance']['result'] != 'agree') {
            return "";
        }

        $createUser = (new DingdingService())->getUserItem($record['originator_userid']);
        !empty($createUser) && $record['originator_name'] = $createUser['name'];

        $operation_type = [
            'createOrder'   => '商城下单',
            'appConsulting' => '专属用户咨询',
            'appRecruit'    => '邀请布谷用户注册',
            'others'        => '其他'
        ];

        $keyValues = [
            'operation_type'  => '补学分类型',
            'operation_date'  => '补录学分日期',
            'operation_num'   => '壹学分',
            'owner_mobile'    => '医生手机号',
            'owner_name'      => '医生姓名',
            'order_sn'        => '订单号',
            'consumer_mobile' => '消费者手机号',
            'remark'          => '备注'
        ];

        foreach ($formComponentValues as $val) {
            if ($val['value'] === 'null') {
                continue;
            }

            if ($key = array_search(trim($val['name']), $keyValues)) {
                if ($key == 'operation_type') {
                    $record[$key] = array_search($val['value'], $operation_type);
                } else {
                    $record[$key] = trim($val['value']);
                }
            }
        }

        $res = (new DingdingModel())->addDataGetId($record);

        return $res;
    }

    public function processItem($filter)
    {
        $item = (new DingdingModel())->first($filter);

        return $item ? object2array($item) : [];
    }

    public function info($params)
    {
        $item = (new DingdingModel())->first(['id' => $params['id']]);

        $item->effectiveStartTime = $this->getXufeneffectiveStartTime($item->operation_type);

        return $item;
    }

    public function saveData($filter, $data)
    {
        (new DingdingModel())->updateDataKV($filter, $data);
    }

    public function processItems($params)
    {
        $filter = [];

        !empty($params['status']) && $filter['status'] = $params['status'];
        !empty($params['operationType']) && $filter['operation_type'] = $params['operationType'];
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new DingdingModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 补发订单学分
     *
     * @params $params
     * @return array
     */
    public function createOrder($params)
    {
        if (empty($params) || empty($params['order_sn']) || empty($params['owner_mobile'])) {
            return ['data' => [], 'msg' => '参数错误', 'code' => 62001];
        }

        if (empty($owner = $this->getOwnerByMobile($params))) {
            return ['data' => [], 'msg' => '未找到学分归属人', 'code' => 62002];
        }

        $orderData = json_decode((new YouZanService())->youzanOrderInfo($params['order_sn']), TRUE);
        if ($orderData['code'] != 200) {
            return ['data' => [], 'msg' => '获取有赞订单失败', 'code' => 62003];
        }

        if ($orderData['data']['full_order_info']['order_info']['refund_state'] != 0) {
            return ['data' => [], 'msg' => '已退款订单不允许加学分', 'code' => 62003];
        }

        $xuefenParams = [
            'account_id' => $owner['account_id'],
            'module'     => 'app',
            'remark'     => "钉钉流程补发学分",
            'orderno'    => $params['order_sn']
        ];

        $success = 0;
        foreach ($orderData['data']['full_order_info']['orders'] as $key => $value) {

            $filter = [
                'orderno'  => $params['order_sn'],
                'operator' => $value['oid'],
            ];

            $jifenLog = (new RenRenModel())->getScoreLog($filter);

            if ( !empty($jifenLog)) {
                if ($jifenLog->account_id == $owner['account_id']) {
                    continue;
                }

                if ($jifenLog->num > 0) {

                    $minusParams = [
                        'account_id' => $jifenLog->account_id,
                        'store_id'   => $jifenLog->store_id,
                        'module'     => $jifenLog->module,
                        'remark'     => "钉钉流程补发学分因学分已发放则先回收",
                        'orderno'    => $params['order_sn'],
                        'operator'   => $jifenLog->operator,
                        'score'      => $jifenLog->num
                    ];

                    $res = (new YlyxuefenService())->addXuefen($minusParams, 0);

                    if ($res['code'] == 200) {
                        $addParams = [
                            'account_id' => $owner['account_id'],
                            'store_id'   => $jifenLog->store_id,
                            'module'     => $jifenLog->module,
                            'remark'     => "钉钉流程补发学分",
                            'orderno'    => $params['order_sn'],
                            'operator'   => $jifenLog->operator,
                            'score'      => abs($jifenLog->num)
                        ];

                        $res = (new YlyxuefenService())->addXuefen($addParams);

                        if ($res['code'] == 200) {
                            $success++;
                        }
                    }

                } else {

                    $addParams = [
                        'account_id' => $owner['account_id'],
                        'store_id'   => $jifenLog->store_id,
                        'module'     => $jifenLog->module,
                        'remark'     => "钉钉流程补发学分",
                        'orderno'    => $params['order_sn'],
                        'operator'   => $jifenLog->operator,
                        'score'      => abs($jifenLog->num)
                    ];

                    $res = (new YlyxuefenService())->addXuefen($addParams);

                    if ($res['code'] == 200) {
                        $success++;
                    }

                }

            } else {
                $goods = (new MiddleService)->getMarketSalesGoodsItem($value['item_id']);
                Log::info('getGoodsDetail:', $goods);
                if ($goods) {
                    if ($owner['mchid'] == 'hcp') {
                        $xuefenParams['score']    = $goods['hcpScore'];
                        $xuefenParams['store_id'] = 33;
                    } else {
                        $xuefenParams['score']    = $goods['xiaobScore'];
                        $xuefenParams['store_id'] = 48;
                    }

                    if ($xuefenParams['score'] == 0) {
                        continue;
                    }

                    $xuefenParams['operator'] = $value['oid'];

                    $res = (new YlyxuefenService())->addXuefen($xuefenParams);

                    if ($res['code'] == 200) {
                        $success++;
                    }
                }
            }

        }

        if ($success == 0) {
            return ['data' => [], 'msg' => '学分添加失败,', 'code' => 62004];
        }

        return ['data' => [], 'msg' => 'success,', 'code' => 200];
    }

    /**
     * 补发专属用户咨询学分
     * @params $params
     * @return array
     */
    public function appConsulting($params)
    {
        if (empty($params) || empty($params['operation_date']) || empty($params['owner_mobile']) || empty($params['consumer_mobile'])) {
            return ['data' => [], 'msg' => '参数错误', 'code' => 62001];
        }

        if (empty($owner = $this->getOwnerByMobile($params))) {
            return ['data' => [], 'msg' => '未找到学分归属人', 'code' => 62002];
        }

        $consumer = json_decode((new MiddleService())->getMiddleUserByMobile($params['consumer_mobile']), TRUE);

        if (empty($consumer['code']) || empty($consumer['data']['id'])) {
            return ['data' => [], 'msg' => '用户不存在', 'code' => 62003];
        }

        $jifenCode = 61;
        $date      = date('Ymd', strtotime($params['operation_date']));
        $check     = [
            'code'           => $jifenCode,
            'doc_account_id' => $owner['account_id'],
            'consumerid'     => $consumer['data']['id'],
            'date'           => $params['operation_date']
        ];

        if ((new MiddleService())->checkTakeCredits($check)) {
            return ['data' => [], 'msg' => '不符合发放学分条件', 'code' => 62003];
        };

        $xuefenParams = [
            'account_id' => $owner['account_id'],
            'module'     => 'app',
            'remark'     => "钉钉流程补发学分",
            'store_id'   => $jifenCode,
            'consumerid' => $consumer['data']['id'],
            'uniqueId'   => $owner['account_id'] . '-' . $consumer['data']['id'] . '-' . $jifenCode . '-' . $date,
        ];

        $jifenType             = (new RenRenModel())->getScoretype(['code' => $jifenCode]);
        $xuefenParams['score'] = $jifenType->jifen_value;

        $res = (new YlyxuefenService())->addXuefen($xuefenParams);

        if ($res['code'] != 200) {
            return ['data' => [], 'msg' => $res['msg'], 'code' => 62004];
        }

        (new MiddleService())->sendTakeCreditsLog($check);

        return ['data' => [], 'msg' => 'success', 'code' => 200];
    }


    /**
     * 补发邀请用户注册学分
     * @params $params
     * @return array
     */
    public function appRecruit($params)
    {
        if (empty($params) || empty($params['operation_date']) || empty($params['owner_mobile']) || empty($params['consumer_mobile'])) {
            return ['data' => [], 'msg' => '参数错误', 'code' => 62005];
        }

        if (empty($owner = $this->getOwnerByMobile($params))) {
            return ['data' => [], 'msg' => '未找到学分归属人', 'code' => 62006];
        }

        $consumer = json_decode((new MiddleService())->getMiddleUserByMobile($params['consumer_mobile']), TRUE);

        if (empty($consumer['code']) || empty($consumer['data']['id'])) {
            return ['data' => [], 'msg' => '用户不存在', 'code' => 62007];
        }

        $date      = date('Ymd', strtotime($params['operation_date']));
        $jifenCode = 65;

        $check = [
            'code'           => $jifenCode,
            'doc_account_id' => $owner['account_id'],
            'consumerid'     => $consumer['data']['id'],
            'date'           => $params['operation_date'],
        ];

        if ((new MiddleService())->checkTakeCredits($check)) {
            return ['data' => [], 'msg' => '不符合发放学分条件', 'code' => 62007];
        };

        $xuefenParams = [
            'account_id' => $owner['account_id'],
            'module'     => 'app',
            'remark'     => "钉钉流程补发学分",
            'store_id'   => $jifenCode,
            'consumerid' => $consumer['data']['id'],
            'uniqueId'   => $owner['account_id'] . '-' . $consumer['data']['id'] . '-' . $jifenCode . '-' . $date,
        ];

        $jifenType             = (new RenRenModel())->getScoretype(['code' => $jifenCode]);
        $xuefenParams['score'] = $jifenType->jifen_value;

        $res = (new YlyxuefenService())->addXuefen($xuefenParams);

        if ($res['code'] != 200) {
            return ['data' => [], 'msg' => $res['msg'], 'code' => 62004];
        }

        (new MiddleService())->sendTakeCreditsLog($check);

        return ['data' => [], 'msg' => 'success', 'code' => 200];

    }

    /**
     * 补发其他类型学分
     * @params $params
     * @return array
     */
    public function others($params)
    {
        if (empty($params) || empty($params['operation_num']) || empty($params['owner_mobile'])) {
            return ['data' => [], 'msg' => '参数错误', 'code' => 62009];
        }

        if (empty($owner = $this->getOwnerByMobile($params))) {
            return ['data' => [], 'msg' => '未找到学分归属人', 'code' => 62010];
        }

        $jifenCode    = 27;
        $xuefenParams = [
            'account_id' => $owner['account_id'],
            'module'     => 'app',
            'remark'     => "钉钉流程补发学分",
            'store_id'   => $jifenCode,
            'uniqueId'   => $params['process_id'],
            'score'      => abs($params['operation_num']),
        ];

        !empty($params['diytime']) && $xuefenParams['effectiveStartTime'] = $params['diytime'];
        $res = (new YlyxuefenService())->addXuefen($xuefenParams);

        if ($res['code'] != 200) {
            return ['data' => [], 'msg' => $res['msg'], 'code' => 62004];
        }

        return ['data' => [], 'msg' => 'success', 'code' => 200];
    }

    /**
     * 扣除用户学分
     * @params $params
     * @return array
     */
    public function deductCredits($params)
    {
        if (empty($params) || empty($params['operation_num']) || empty($params['owner_mobile'])) {
            return ['data' => [], 'msg' => '参数错误', 'code' => 62009];
        }

        if (empty($owner = $this->getOwnerByMobile($params))) {
            return ['data' => [], 'msg' => '未找到学分归属人', 'code' => 62010];
        }

        $jifenCode    = 27;
        $xuefenParams = [
            'account_id' => $owner['account_id'],
            'module'     => 'app',
            'remark'     => "钉钉流程扣除学分",
            'store_id'   => $jifenCode,
            'uniqueId'   => $params['process_id'],
            'score'      => abs($params['operation_num']),
        ];

        !empty($params['diytime']) && $xuefenParams['effectiveStartTime'] = $params['diytime'];

        $res = (new YlyxuefenService())->addXuefen($xuefenParams, 0);

        if ($res['code'] != 200) {
            return ['data' => [], 'msg' => $res['msg'], 'code' => 62004];
        }

        return ['data' => [], 'msg' => 'success', 'code' => 200];
    }

    /**
     * 查询学分归属人信息
     * @param $params
     * @return array
     */
    private function getOwnerByMobile($params)
    {
        $owner = (new DoctorModel())->findDoctor(['mobile' => $params['owner_mobile']], ['account_id']);

        if ( !empty($owner)) {
            return ['mchid' => 'hcp', 'account_id' => $owner->account_id];
        }

        $owner = (new NhcpbModel())->queryProfessionalInfo(['xbinfo.mobile' => $params['owner_mobile']]);
        if ( !empty($owner)) {
            return ['mchid' => 'hcpb', 'account_id' => $owner->account_id];
        }

        return [];
    }

    private function getXufeneffectiveStartTime($type)
    {
        switch ($type) {
            case 'deductCredits':
                return date("Y-m-15 00:00:00", strtotime("+1 month", strtotime("first day of")));
            default:
                return date("Y-m-15 00:00:00", strtotime("+1 month", strtotime("first day of")));
        }
    }

}