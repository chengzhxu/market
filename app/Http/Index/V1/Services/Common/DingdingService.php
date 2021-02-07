<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/5 13:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Common;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class DingdingService
{
    private $config;

    public function __construct($config = [])
    {
        $this->config = !empty($config) ? $config : config('yly.DingdingConfig');
    }


    /**
     * 请求钉钉平台接口
     * @params $apiurl
     * @params $params
     * @params string $apiVersion
     * @return array|bool|string
     */
    private function request($apiurl, $params, $requestType = 'post', $diyHeaer = [])
    {
        if (strpos($apiurl, 'http') === FALSE) {
            $apiurl = 'https://oapi.dingtalk.com' . $apiurl;
        }

        if ($requestType == 'get') {
            if ( !empty($params) && is_array($params)) {
                $params = http_build_query($params);
            }

            if ( !empty($params)) {
                $apiurl .= "?" . $params;
            }

            return httpCurl($apiurl, '', $diyHeaer);
        }

        return httpPostJson($apiurl, $params, $diyHeaer);
    }

    public function gettoken()
    {
        $cacheKey = 'market:DingdingToken:' . $this->config['appkey'];
        if (Redis::exists($cacheKey)) {
            return Redis::get($cacheKey);
        }

        $params = [
            'appkey'    => $this->config['appkey'],
            'appsecret' => $this->config['appsecret']
        ];

        $result = $this->request('/gettoken', $params, 'get');
        $result = json_decode($result, TRUE);
        if ( !empty($result) && $result['errcode'] == 0) {
            Redis::setex($cacheKey, 3600, $result['access_token']);
        }

        return $result;
    }

    /**
     * 获取审批实例ID列表
     * @param $params
     * @return array|bool|mixed|string
     */
    public function getProcessinstancelist($params)
    {
        $data = [
            'process_code' => $params['process_code'],
            'start_time'   => $params['start_time'],
            'cursor'       => $params['cursor']
        ];

        $url    = "/topapi/processinstance/listids?access_token=" . $this->gettoken();
        $result = $this->request($url, $data);
        $result = '{"errcode":0,"errmsg":"ok","result":{"list":["77c9cdf3-d2c9-4ddc-a4fd-8b2d54007537","53de5db8-5900-466a-9f2c-acc2807f5b7c"]},"request_id":"4zlu3y040yxp"}';
        $result = json_decode($result, TRUE);
        if (empty($result) || $result['errcode'] != 0) {
            return [];
        }

        return $result['result'];
    }

    /**
     * 获取审批实例详情
     * @param $params
     * @return array|bool|mixed|string
     */
    public function getProcessinstanceItem($process_code)
    {
        $data = ['process_instance_id' => $process_code];

        $url    = "/topapi/processinstance/get?access_token=" . $this->gettoken();
        $result = $this->request($url, $data);
        $result = '{"errcode":0,"errmsg":"ok","process_instance":{"attached_process_instance_ids":[],"biz_action":"NONE","business_id":"202102031158000178454","cc_userids":["manager6746"],"create_time":"2021-02-03 11:58:18","finish_time":"2021-02-03 11:58:23","form_component_values":[{"component_type":"DDSelectField","ext_value":"{\"label\":\"专属用户咨询\",\"key\":\"option_0\"}","id":"DDSelectField_1I6HJWC00RTS0","name":"补学分类型","value":"专属用户咨询"},{"component_type":"DDDateField","id":"DDDateField_1QCELCMTKZR40","name":"补录学分日期","value":"2021-02-03"},{"component_type":"TextField","id":"TextField_IEN34VRFQKO0","name":"医生手机号","value":"13956234527"},{"component_type":"TextField","id":"TextField_1ZOEEJ60RZMO0","name":"医生姓名","value":"程小东"},{"component_type":"TextField","id":"TextField_ZYNGK33V5TS0","name":"订单号","value":"null"},{"component_type":"TextField","id":"TextField_1G0WWZYPWFI80","name":"消费者手机号","value":"null"},{"component_type":"DDAttachment","id":"DDAttachment_KNLFAENVM800","name":"附件","value":"null"},{"component_type":"TextareaField","id":"TextareaField_HI67YAMM5L40","name":"备注","value":"null"}],"operation_records":[{"date":"2021-02-03 11:58:17","operation_result":"NONE","operation_type":"START_PROCESS_INSTANCE","userid":"manager6746"},{"date":"2021-02-03 11:58:22","operation_result":"AGREE","operation_type":"EXECUTE_TASK_NORMAL","userid":"manager6746"},{"date":"2021-02-03 11:58:22","operation_result":"NONE","operation_type":"PROCESS_CC","remark":"","userid":"manager6746"}],"originator_dept_id":"-1","originator_dept_name":"翎医技术部测试","originator_userid":"manager6746","result":"agree","status":"COMPLETED","tasks":[{"activity_id":"1918_5cd3","create_time":"2021-02-03 11:58:18","finish_time":"2021-02-03 11:58:23","task_result":"AGREE","task_status":"COMPLETED","taskid":"67369599408","url":"aflow.dingtalk.com?procInsId=77c9cdf3-d2c9-4ddc-a4fd-8b2d54007537&taskId=67369599408&businessId=202102031158000178454","userid":"manager6746"}],"title":"程洪涛提交的补学分流程"},"request_id":"lptkya4ubxb0"}';
        $result = json_decode($result, TRUE);
        if (empty($result) || $result['errcode'] != 0) {
            return [];
        }

        return $result;
    }

    /**
     * 拆解钉钉审批流程数据入库
     * @param $detailResponse
     */
    public function addProcessinstanceData($detailResponse)
    {
        $formComponentValues    = $detailResponse['process_instance']['form_component_values'];
        $record                 = [];
        $record['status']       = 1;
        $record['ding_flow_id'] = '111';

        $keyValues = [
            'operation_type'  => '补学分类型',
            'operation_date'  => '补录学分日期',
            'owner_mobile'    => '医生手机号',
            'owner_name'      => '医生姓名',
            'order_sn'        => '订单号',
            'consumer_mobile' => '消费者手机号'
        ];

        foreach ($formComponentValues as $val) {
            if ($val['value'] === 'null') {
                continue;
            }

            if ($key = array_search(trim($val['name']), $keyValues)) {
                $record[$key] = trim($val['value']);
            }
        }

        print_r($record);
        exit;
    }
}