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
}