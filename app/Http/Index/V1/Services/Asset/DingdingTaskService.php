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

use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCouponReceiveLogModel;
use App\Http\Index\V1\Models\Asset\DingdingModel;
use App\Http\Index\V1\Models\DoctorModel;
use App\Http\Index\V1\Models\NhcpbModel;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Common\DingdingService;
use App\Http\Index\V1\Models\RenRenModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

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
            'createOrder'     => '商城下单',
            'appConsulting'   => '专属用户咨询',
            'appRecruit'      => '邀请布谷用户注册',
            'others'          => '其他',
            'batchAddCredits' => '批量添加学分'
        ];

        $keyValues = [
            'operation_type'  => '补学分类型',
            'operation_date'  => '补录学分日期',
            'operation_num'   => '壹学分',
            'owner_mobile'    => '医生手机号',
            'owner_name'      => '医生姓名',
            'order_sn'        => '订单号',
            'consumer_mobile' => '消费者手机号',
            'credits_json'    => '附件',
            'remark'          => '备注'
        ];

        $file_result = [];   // 批量导入使用
        foreach ($formComponentValues as $val) {
            if ($val['value'] === 'null') {
                continue;
            }

            if ($key = array_search(trim($val['name']), $keyValues)) {
                if ($key == 'operation_type') {
                    $record[$key] = array_search($val['value'], $operation_type);
                } else if ($key == 'credits_json') {     // 解析学分附件
                    $fileArr     = json_decode($val['value']);
                    $fileVal     = (is_array($fileArr) && count($fileArr) > 0) ? $fileArr[0] : [];
                    $fileType    = $fileVal ? $fileVal->fileType : '';    // 文件类型
                    $fileName    = ($fileVal && $fileVal->fileName) ? $fileVal->fileName : time() . '.' . $fileType;    // 文件名称
                    $fileId      = $fileVal ? $fileVal->fileId : 0;       // 附件ID - 钉盘
                    $file_result = (new DingdingService())->getFile($process_code, $fileId);

                    if (isset($file_result['download_uri']) && !empty($file_result['download_uri']) && $fileName) {
                        $file_result = $this->getCreditsFileContent($file_result['download_uri'], $fileName);
//                        if ($file_result) {
//                            $record[$key]            = json_encode($file_result);
//                            $record['owner_mobile']  = isset($file_result[0]['mobile']) ? $file_result[0]['mobile'] : '';
//                            $record['operation_num'] = isset($file_result[0]['num']) ? $file_result[0]['num'] : '';
//                            $record['owner_name']    = isset($file_result[0]['name']) ? $file_result[0]['name'] : '';
//                        }
                    }
                } else {
                    $record[$key] = trim($val['value']);
                }
            }
        }

        if ($file_result) {       //批量操作
            $record_arr = [];
            foreach ($file_result as $_v) {
                $arr                  = $record;
                $arr['owner_mobile']  = isset($_v['mobile']) ? $_v['mobile'] : '';
                $arr['operation_num'] = isset($_v['num']) ? $_v['num'] : 0;
                $arr['owner_name']    = isset($_v['name']) ? $_v['name'] : '';
//                $arr['operation_type'] = 'others';

                $record_arr[] = $arr;
            }

            return (new DingdingModel())->addData($record_arr);
        } else {   //单条操作
            return (new DingdingModel())->addDataGetId($record);
        }
//
//        $res = (new DingdingModel())->addDataGetId($record);
//
//        return $res;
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
     * 批量补学分
     * @params $params
     * @return array
     */
    public function batchAddCredits($params)
    {

        return $this->others($params);
//        DB::beginTransaction();
//        try {
//            $credits_arr = isset($params['credits_json']) ? json_decode($params['credits_json'], TRUE) : [];
//            if ( !is_array($credits_arr) || count($credits_arr) == 0 || !isset($params['id'])) {
//                return ['data' => [], 'msg' => '参数错误', 'code' => 62009];
//            }
//
//            if ($params['status'] == 2) {     //已处理的数据
//                return ['data' => [], 'msg' => '已处理的数据，请勿重复提交', 'code' => 62013];
//            }
//
//            //因批量处理时间较长，防止同一补学分请求重复提交 - HARD做法
//            $s_key = 'batch_add_credits_' . $params['id'];
//            if ($this->checkBatchAddCredits($s_key)) {
//                return ['data' => [], 'msg' => '正在处理，请勿重复请求！', 'code' => 62011];
//            }
//            session_write_close();    //防止下次请求被挂起
//
//            DB::table('market_dingding_processinstance')->where(['id' => $params['id']])->lockForUpdate()->first();   //阻塞
//
//            $jifenCode      = 27;
//            $xuefenParams   = [
//                'module'   => 'app',
//                'remark'   => '钉钉流程批量补发学分',
//                'store_id' => $jifenCode,
//            ];
//            $err_mobile_arr = [];   //无效手机号
//            $err_arr        = [];          //更新失败手机号
//            $err_msg        = '';          //错误信息
//            $fail_arr       = [];      //失败数据
//            foreach ($credits_arr as $key => $val) {
//                $mobile         = isset($val['mobile']) ? $val['mobile'] : '';   //医生手机号
//                $num            = isset($val['num']) ? $val['num'] : '';            //操作积分
//                $effective_time = isset($val['effectiveStartTime']) ? $val['effectiveStartTime'] : '';            //生效时间
//                if ( !$mobile || !$num || !is_numeric($num)) {
//                    $fail_arr[] = $val;
//                    continue;
//                }
//                if (empty($owner = $this->getOwnerByMobile($params))) {
//                    $fail_arr[]       = $val;
//                    $err_mobile_arr[] = $mobile;
//                    continue;
//                }
//                $xuefenParams['account_id'] = $owner['account_id'];
//                $xuefenParams['score']      = abs($num);
//                $xuefenParams['uniqueId']   = $params['process_id'] . $key;
//
//                $effective_time && $xuefenParams['effectiveStartTime'] = $effective_time;
//                $res = (new YlyxuefenService())->addXuefen($xuefenParams);
//                if ($res['code'] != 200) {
//                    $fail_arr[] = $val;
//                    $err_arr[]  = $mobile . ":" . $res['msg'];
//                }
//            }
//            if ($err_mobile_arr) {
//                $err_msg .= '【' . implode(',', $err_mobile_arr) . '】未找到学分归属人，请检查附件！';
//            }
//            if ($err_arr) {
//                $err_msg .= '【' . implode(';', $err_arr) . '】补学分失败，请联系管理员！';
//            }
//            if ( !isset($_SESSION)) {
//                session_start();
//            }
//            unset($_SESSION[$s_key]);    //清除补学分请求记录
//
//            if ($err_msg) {
//                $this->saveData(['id' => $params['id']], ['credits_result_json' => json_encode(['fail_info' => $fail_arr])]);
//
//                return ['data' => [], 'msg' => $err_msg, 'code' => 62010];
//            }
//            DB::commit();
//        } catch (\Exception $e) {
//            Log::error($e->getMessage());
//            DB::rollBack();
//
//            return ['data' => [], 'msg' => $e->getMessage(), 'code' => 62012];
//        }
//
//        return ['data' => [], 'msg' => 'success', 'code' => 200];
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


    /**
     * 解析补学分申请附件 - 钉盘url下载
     * @params $url
     * @params $file_name
     * @returns array
     */
    private function getCreditsFileContent($url = '', $file_name = '')
    {
        $result = [];

        if ($url && $file_name) {
            // 存储文件路径
            $file_path  = storage_path() . '/ding_file/';
            $file_local = $file_path . time() . '_' . $file_name;
            if ( !file_exists($file_path)) {
                mkdir($file_path, 0777);
                @chmod($file_path, 0777);
            }

            $fileContents = file_get_contents($url);
            file_put_contents($file_local, $fileContents);

            $objPHPExcel = IOFactory::load($file_local);

            //获取sheet表格数目
            $sheetCount = $objPHPExcel->getSheetCount();

            //默认选中sheet0表
            $objPHPExcel->setActiveSheetIndex(0);

            //获取表格行数
            $rowCount = $objPHPExcel->getActiveSheet()->getHighestRow();

            //获取表格列数
            $columnCount = $objPHPExcel->getActiveSheet()->getHighestColumn();

            // 文件格式
            $colValues = [
                'A' => 'mobile',
                'B' => 'name',
                'C' => 'num',
                'D' => 'effectiveStartTime'
            ];

            /* 循环读取每个单元格的数据 */
            for ($row = 1; $row <= $rowCount; $row++) {
                $dataArr = [];
                for ($column = 'A'; $column <= $columnCount; $column++) {
                    $colVal = $objPHPExcel->getActiveSheet()->getCell($column . $row)->getValue();
                    if ($row == 1 && $column == 'A' && !is_numeric($colVal)) {
                        break;
                    }
                    if (isset($colValues[$column]) && $colValues[$column] == 'effectiveStartTime') {         //生效时间
                        $toTimestamp = Date::excelToTimestamp($colVal);
                        $colVal      = date('Y-m-d H:i:s', $toTimestamp - (8 * 3600));    //excel 为格林威治时间，与本地时间差8小时
                    }
                    $key           = $colValues[$column];
                    $dataArr[$key] = is_numeric($colVal) ? intval($colVal) : $colVal;
                }

                if ($dataArr) {
                    $result[] = $dataArr;
                }
            }
        }

        return $result;
    }

    /**
     * 判断批量补学分重复请求 - session记录处理 - HARD
     * @params $session_key
     * @return bool
     */
    private function checkBatchAddCredits($session_key = '')
    {
        if ( !$session_key) {
            return FALSE;
        }
        if ( !isset($_SESSION)) {
            session_start();
        }
        $expire_time = time() + 60;     //过期时间 - 1分钟
        if (empty($_SESSION[$session_key])) {
            $_SESSION[$session_key] = $expire_time;

            return FALSE;
        }
        if ($_SESSION[$session_key] < time()) {      //过期
            $_SESSION[$session_key] = $expire_time;

            return FALSE;
        }

        return TRUE;
    }

}
