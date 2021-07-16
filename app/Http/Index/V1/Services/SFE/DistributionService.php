<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DistributionService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 17:39
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\SFE;

use App\Http\Index\V1\Models\SFE\DistributionModel;
use App\Http\Index\V1\Models\SFE\VisitingLogModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;

class DistributionService
{
    private $model;

    public function __construct(DistributionModel $disModel)
    {
        $this->model = $disModel;
    }


    /**
     * 绑定销售和HCP的关系
     * @param int $userId
     * @param int $hcpAccountId
     *
     * @return array
     */
    public function bindDistribution($userId = 0, $hcpAccountId = 0)
    {
        if ( !$userId || !$hcpAccountId) {
            return ['code' => 310120, 'msg' => '参数传入失败'];
        }

        try {
            $disDays = config('app.sfeDistributionDays');   //有效期
            if ( !$disDays || intval($disDays) <= 0) $disDays = 30;

            $nextTime = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));

            $where = [
                'hcp_accountid' => $hcpAccountId,
                'user_id'       => $userId
            ];

            $row = $this->model->fetchRow($where);
            if ( !$row) {     // 建立联系
                $user = (new UsersModel())->findUserById($userId);
                if ( !$user) {
                    return ['code' => 310121, 'msg' => '未找到对应的用户信息'];
                }
                $data = [
                    'hcp_accountid'  => $hcpAccountId,
                    'user_id'        => $userId,
                    'user_accountid' => $user->account_id,
                    'is_effective'   => 1,
                    'last_time'      => $nextTime
                ];

                $res = $this->model->saveDistribution($data);
            } else {     //刷新联系 - 延长有效期
                $set = ['last_time' => $nextTime, 'is_effective' => 1];
                $res = $this->model->updateDistribution($set, $where);
            }

            if ( !$res) {
                return ['code' => 310122, 'msg' => '操作失败'];
            }

            $log = [
                'hcp_accountid' => $hcpAccountId,
                'users_id'      => $userId,
                'is_effective'  => 1,
                'users_ip'      => $_SERVER['REMOTE_ADDR']
            ];
            (new VisitingLogModel())->addLog($log);
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 检查绑定关系
     */
    public function checkDistribution()
    {
        $set   = ['is_effective' => 0];
        $where = [
            ['last_time', '<', date('Y-m-d H:i:s')]
        ];

        $this->model->updateDistribution($set, $where);
    }
}