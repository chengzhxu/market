<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  BuguhuaService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/5 17:19
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Asset\BuguhuaModel;
use App\Http\Index\V1\Services\Common\MiddleService;

class BuguhuaService
{
    private $buguhuaModel;

    public function __construct()
    {
        $this->buguhuaModel = new BuguhuaModel();
    }

    public function addBuguhua($params)
    {
        if (
            empty($params['mobile']) ||
            empty($params['origin']) ||
            empty($params['scenario']) ||
            empty($params['num']) ||
            empty($params['uniqueId'])
        ) {
            $msg = '添加布谷花参数不全';

            return ['code' => 62001, 'msg' => $msg];
        }

        $data = [
            'mobile'    => $params['mobile'],
            'origin'    => $params['origin'],
            'scenario'  => $params['scenario'],
            'num'       => $params['num'],
            'unique_id' => $params['uniqueId'],
            'user_role' => $params['user_role']
        ];
        !empty($params['remark']) && $data['remark'] = $params['remark'];

        if ( !$this->buguhuaModel->updateBuguhua($data)) {
            return ['code' => 62002, 'msg' => ''];
        };

        $event = [
            'accountType' => 'mobile',
            'accountId'   => (string)$params['mobile'],
            'flowerCount' => (string)$params['num'],
            'finishTime'  => date('Y-m-d H:i:s'),
        ];

        (new MiddleService())->pushEvent($event, 'ASSET', 'ADD_FLOWER');

        return ['code' => 200, 'msg' => 'success'];
    }


    public function minusBuguhua($params)
    {
        if (
            (empty($params['mobile']) ||
                empty($params['origin']) ||
                empty($params['scenario']) ||
                empty($params['num']) ||
                empty($params['uniqueId'])) || ($params['scenario'] == 4 && empty($params['received_mobile']))
        ) {
            $msg = '消费布谷花参数不全';

            return ['code' => 62001, 'msg' => $msg];
        }

        $data = [
            'mobile'    => $params['mobile'],
            'origin'    => $params['origin'],
            'scenario'  => $params['scenario'],
            'num'       => abs($params['num']) * -1,
            'unique_id' => $params['uniqueId'],
            'user_role' => $params['user_role']
        ];

        !empty($params['remark']) && $data['remark'] = $params['remark'];
        !empty($params['received_mobile']) && $data['received_mobile'] = $params['received_mobile'];

        if ( !$this->buguhuaModel->updateBuguhua($data)) {
            return ['code' => 62003, 'msg' => ''];
        };

        $event = [
            'accountType' => 'mobile',
            'accountId'   => (string)$params['mobile'],
            'flowerCount' => (string)$params['num'],
            'finishTime'  => date('Y-m-d H:i:s'),
        ];

        (new MiddleService())->pushEvent($event, 'ASSET', 'USE_FLOWER');

        return ['code' => 200, 'msg' => 'success'];
    }

    public function getBuguhua($params)
    {
        if ( !isset($params['mobile'])) {
            $msg = '布谷花参数不全';

            return ['code' => 62004, 'msg' => $msg, 'data' => ['totalNum' => 0, 'receiveNum' => 0]];
        }

        $item = $this->buguhuaModel->getUserBuguhua(['mobile' => $params['mobile'], 'user_role' => $params['user_role']]);

        if ( !$item) {
            return ['code' => 200, 'msg' => '用户暂未获得布谷花', 'data' => ['totalNum' => 0, 'receiveNum' => 0]];
        }

        $item = object2array($item);
        transformToCameKeys($item);

        return ['code' => 200, 'msg' => 'success', 'data' => $item];
    }

    //赠送他人布谷花
    public function present($params)
    {
        if (empty($params['mobile'] || empty($params['user_role']) || empty($params['recipientsId']) ||
            empty($params['num']) || empty($params['recipientsRole'])
        )) {
            $msg = '赠送布谷花参数不全';

            return ['code' => 62001, 'msg' => $msg];
        }

        $middleService = new MiddleService();
        $middleUser    = $middleService->getMiddleUser($params['recipientsId']);
        $middleUser    = json_decode($middleUser, TRUE);
        if (empty($middleUser) || $middleUser['code'] != 200) {
            return ['code' => 62001, 'msg' => '被赠送人不存在'];
        }

        $item = $this->buguhuaModel->getUserBuguhua(['mobile' => $params['mobile'], 'user_role' => $params['user_role']]);

        if ( !$item || $item->total_num < $params['num']) {
            return ['code' => 62001, 'msg' => '用户布谷花不足'];
        }

        $presenter = [
            'mobile'          => $params['mobile'],
            'origin'          => 2,
            'scenario'        => 5,
            'num'             => abs($params['num']) * -1,
            'unique_id'       => randomKeys() . time(),
            'user_role'       => $params['user_role'],
            'received_mobile' => $middleUser['data']['phone']
        ];

        $recipient = [
            'mobile'    => $middleUser['data']['phone'],
            'origin'    => 2,
            'scenario'  => 4,
            'num'       => abs($params['num']),
            'unique_id' => randomKeys() . time(),
            'user_role' => $params['recipientsRole']
        ];

        $result = $this->buguhuaModel->presentBuguhua($presenter, $recipient);

        if ( !$result) {
            return ['code' => 62005, 'msg' => '赠送布谷花失败'];
        }

        (new MiddleService())->pushEvent([
            'accountType' => 'mobile',
            'accountId'   => (string)$params['mobile'],
            'flowerCount' => (string)$params['num'],
            'finishTime'  => date('Y-m-d H:i:s'),
        ], 'ASSET', 'USE_FLOWER');

        $sendFlower = [
            'flowerAccount' => $params['num'],
            'fromAccount'   => $params['account_id'] . '_consumer',
            'toAccount'     => $params['recipientsId'] . '_doctor'
        ];

        $middleService->sendFlower($sendFlower);

        return ['code' => 200, 'msg' => 'success'];
    }

}