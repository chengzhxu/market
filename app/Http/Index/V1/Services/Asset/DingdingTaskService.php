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
        $formComponentValues  = $detailResponse['process_instance']['form_component_values'];
        $record               = [];
        $record['status']     = 1;
        $record['process_id'] = '77c9cdf3-d2c9-4ddc-a4fd-8b2d54007537';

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
                $record[$key] = trim($val['value']);
            }
        }

        $res = (new DingdingModel())->addDataGetId($record);

        return $res;
    }

    public function getProcessItems()
    {
        $items = (new DingdingModel())->search();

        return $items;
    }
}