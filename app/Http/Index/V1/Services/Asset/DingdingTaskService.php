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

class DingdingTaskService
{

    /**
     * 拆解钉钉审批流程数据入库
     * @params $detailResponse
     */
    public function addProcessinstanceData($detailResponse)
    {
        $operation_type = [
            'createOrder'   => '商城下单',
            'appConsulting' => '专属用户咨询',
            'appRecruit'    => '邀请用户注册',
            'others'        => '其他'
        ];

        $record               = [];
        $record['status']     = 1;
        $record['process_id'] = $detailResponse['process_instance']['business_id'];
        $formComponentValues  = $detailResponse['process_instance']['form_component_values'];

        $keyValues = [
            'operation_type'  => '补学分类型',
            'operation_date'  => '补录学分日期',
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

    public function getProcessItems($params)
    {
        $filter = [];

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


    public function takeCredits_createOrder()
    {

    }

    public function takeCredits_appConsulting()
    {

    }

    public function takeCredits_appRecruit()
    {

    }

    public function takeCredits_others()
    {

    }
}