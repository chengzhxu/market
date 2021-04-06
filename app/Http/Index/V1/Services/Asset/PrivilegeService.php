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
use App\Http\Index\V1\Models\Asset\PrivilegeModel;

class PrivilegeService
{
    private $privilegeModel;

    public function __construct()
    {
        $this->privilegeModel = new PrivilegeModel();
    }

    /**
     * 添加权益卡
     * @param $params
     * @return array
     */
    public function addPrivilege($params)
    {
        if (
            empty($params['account_id']) ||
            empty($params['origin']) ||
            empty($params['scenario']) ||
            empty($params['num']) ||
            empty($params['uniqueId'])
        ) {
            return ['code' => 62001, 'msg' => 'params error'];
        }

        $data = [
            'account_id' => $params['account_id'],
            'origin'     => $params['origin'],
            'scenario'   => $params['scenario'],
            'num'        => $params['num'],
            'unique_id'  => $params['uniqueId'],
        ];

        !empty($params['remark']) && $data['remark'] = $params['remark'];

        if ( !$this->privilegeModel->updatePrivilege($data)) {
            return ['code' => 62002, 'msg' => ''];
        };

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 扣除权益卡
     * @param $params
     * @return array
     */
    public function minusPrivilege($params)
    {
        if ((empty($params['account_id']) ||
            empty($params['origin']) ||
            empty($params['scenario']) ||
            empty($params['num']) ||
            empty($params['uniqueId']))
        ) {
            $msg = '消费权益卡参数不全';

            return ['code' => 62001, 'msg' => $msg];
        }

        $data = [
            'account_id' => $params['account_id'],
            'origin'     => $params['origin'],
            'scenario'   => $params['scenario'],
            'num'        => abs($params['num']) * -1,
            'unique_id'  => $params['uniqueId']
        ];

        !empty($params['remark']) && $data['remark'] = $params['remark'];

        if ( !$this->privilegeModel->updatePrivilege($data)) {
            return ['code' => 62003, 'msg' => ''];
        };

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 查询用户权益卡
     * @param $params
     * @return array
     */
    public function getPrivilege($params)
    {
        if ( !isset($params['account_id'])) {

            return ['code' => 62004, 'msg' => 'params error', 'data' => ['totalNum' => 0]];
        }

        $item = $this->privilegeModel->getUserPrivilege(['account_id' => $params['account_id']]);

        if ( !$item) {
            return ['code' => 200, 'msg' => '用户暂未获得权益卡', 'data' => ['totalNum' => 0]];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['totalNum' => $item->total_num]];
    }

}