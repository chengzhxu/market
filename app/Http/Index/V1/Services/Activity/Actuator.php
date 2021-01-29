<?php
/**
 * 活动处理器入口
 * User: Sean
 * Date: 2020/8/10
 * Time: 13:54
 */

namespace App\Http\Index\V1\Services\Activity;


use App\Http\Index\V1\Models\Activity\MarketSourceModel;
use Illuminate\Support\Facades\Log;

class Actuator
{
    /**
     * 签到通用处理器
     * @param $requestParams
     * @param array $authUser
     * @return mixed
     * @throws \Exception
     */
    public function handle($requestParams, $authUser = [])
    {
        $params      = $this->checkParam($requestParams);
        $sourceModel = new MarketSourceModel();
        $sourceData  = $sourceModel->first([
            'status' => $sourceModel::STATUS_NORMAL,
            'name'   => $params['source'],
        ]);
        if (!$sourceData) {
            throw new \Exception('请求来源不存在 ', 404);
        }

        $actuator   = $sourceData->actuator;
        $method     = $params['method'];
        $sourceCode = $sourceData->code;

        if (empty($actuator) || empty($sourceCode)) {
            throw new \Exception('处理器初始参数错误', 500);
        }

        if (!class_exists($actuator)) {
            throw new \Exception('campaign processor class [' . $actuator . '] not exist', 404);
        }

        $class = new $actuator;
        if (!method_exists($class, $method)) {
            throw new \Exception('campaign processor class method [' . $actuator . '::' . $method . '] not exist', 404);
        }
        $params['data']['actuatorAuthUser']   = $authUser;
        $params['data']['actuatorSourceCode'] = $sourceCode;
        $params['data']['actuatorSource']     = $params['source'];
//        Log::debug('test signIn >>>>>>>>', $params);
        return $class->{$method}($params['data']);
    }

    /**
     * @param $params
     * @return array
     * @throws \Exception
     */
    private function checkParam($params)
    {
        $checkFields = ['method', 'data', 'source'];
        if (!is_array($params) || !empty(array_diff($checkFields, array_keys($params)))) {
            throw new \Exception('非法请求', 400);
        }
        $result = [];
        foreach ($checkFields as $key) {
            $result[$key] = $params[$key];
            if ($key == 'data') {
                if (empty($params[$key])) {
                    $result[$key] = [];
                }
                continue;
            }
            if (empty($params[$key])) {
                throw new \Exception('参数 [' . $key . '] 不能为空', 400);
            }
        }
        return $result;
    }
}
