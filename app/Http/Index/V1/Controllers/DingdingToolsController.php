<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingToolsController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/5 14:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Common\DingdingService;
use App\Http\Index\V1\Services\Asset\DingdingTaskService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class DingdingToolsController extends BaseController
{
    private $request;
    private $dingdingTaskService;

    public function __construct(Request $Request, DingdingTaskService $dingdingTaskService)
    {
        $this->request             = $Request;
        $this->dingdingTaskService = $dingdingTaskService;
    }

    /**
     * 获取钉钉后台审批实例列表入库
     */
    public function getProcessinstance()
    {
        $lockKey = 'market:Dingding:getProcessinstance';

        if ( !Redis::setnx($lockKey, 1)) {
            return $this->camelResponse([], '正在审批，请稍后重试', '510001');
        } else {
            Redis::expire($lockKey, 50);
        }

        $service = new DingdingService();

        $params = [
            'process_code' => config('yly.DingdingConfig.process_code_takecredits'),
            'start_time'   => strtotime("-1 week") * 1000,
            'cursor'       => 1
        ];

        $data = $service->getProcessinstancelist($params);

        if ( !empty($data)) {
            foreach ($data['list'] as $code) {
                if ($this->dingdingTaskService->processItem(['process_code' => $code])) {
                    continue;
                }
                $item = $service->getProcessinstanceItem($code);
                $this->dingdingTaskService->addProcessinstanceData($item, $code);
            }
        }

        $this->getDeductProcessItems();

        Redis::del($lockKey);

        return $this->camelResponse($data);
    }

    /**
     * 获取待补发学分列表数据
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProcessItems()
    {
        $params = $this->request->input();
        $data   = $this->dingdingTaskService->processItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 获取审批实例详情
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProcessItem()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 40014);
        }

        $data = $this->dingdingTaskService->info($params);

        return $this->camelResponse($data);
    }


    /**
     * 后台发放学分接口
     */
    public function sendCredits()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['id' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 40014);
        }

        $item = $this->dingdingTaskService->processItem(['id' => $params['id']]);
        if (empty($item)) {
            return $this->camelResponse([], '数据不存在', 40015);
        }

        if ( !method_exists($this->dingdingTaskService, $item['operation_type'])) {
            return $this->camelResponse([], $item['operation_type'] . '方法不存在', 40016);
        }

        !empty($params['diytime']) && $item['diytime'] = $params['diytime'];
        $res = $this->dingdingTaskService->{$item['operation_type']}($item);

        if ( !empty($res) && $res['code'] == 200) {
            $this->dingdingTaskService->saveData(['id' => $params['id']], ['status' => 2]);
        }

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }


    /**
     * 获取待扣除学分列表数据
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDeductProcessItems()
    {
        $service = new DingdingService();

        $params = [
            'process_code' => config('yly.DingdingConfig.process_code_deductcredits'),
            'start_time'   => strtotime("-1 week") * 1000,
            'cursor'       => 1
        ];

        $data = $service->getProcessinstancelist($params);

        if ( !empty($data)) {
            foreach ($data['list'] as $code) {
                if ($this->dingdingTaskService->processItem(['process_code' => $code])) {
                    continue;
                }
                $item                   = $service->getProcessinstanceItem($code);
                $item['operation_type'] = 'deductCredits';
                $this->dingdingTaskService->addProcessinstanceData($item, $code);
            }
        }

    }

}
