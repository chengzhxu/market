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
     * @param array $params
     * @param int $hcpAccountId
     *
     * @return array
     */
    public function bindDistribution($params = [], $hcpAccountId = 0)
    {
        if ( !isset($params['userId']) || !$hcpAccountId) return ['code' => 310120, 'msg' => '参数传入失败'];

        try {
            $userId = $params['userId'];
            $date   = isset($params['date']) ? $params['date'] : '';

            if ($date != date('Y-m-d')) return ['code' => 310127, 'msg' => '二维码已过期'];

            $user = (new UsersModel())->findUser([['user.id', '=', $userId]]);
            if ( !$user) return ['code' => 310121, 'msg' => '未找到对应的用户信息'];
            if ($user->is_lock) return ['code' => 310121, 'msg' => '用户为锁定状态，请联系管理员'];
            if ($user->is_enable != 1) return ['code' => 310121, 'msg' => '用户未启用，请联系管理员'];

            $roleName = $user->roleName;
            $roleId   = $user->roleId;
            if ($roleName == 'DP' || $roleName == 'dp') {     //DP 招募
                $disDays = intval(config('app.sfeDistributionDPDays')) ?? 30;   //有效期
            } else if ($roleName == 'PC' || $roleName == 'pc') {   //PC 招募
                $disDays = intval(config('app.sfeDistributionPCDays')) ?? 45;   //有效期
            } else {
                return ['code' => 310122, 'msg' => '用户角色不在招募范围内'];
            }

            //判断 hcp 是否重复绑定相同角色
            $roleWhere = [
                ['d.hcp_accountid', '=', $hcpAccountId],
                ['u.role_id', '=', $roleId],
                ['d.user_id', '!=', $userId],
                ['d.is_effective', '=', 1]
            ];
            if ($this->model->fetchUserRow($roleWhere)) return ['code' => 310123, 'msg' => '扫码失败，您已与其他【' . $roleName . '】绑定了关系'];

            $nextTime = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));

            $where = [
                'hcp_accountid' => $hcpAccountId,
                'user_id'       => $userId
            ];

            $row = $this->model->fetchRow($where);
            if ( !$row) {     // 建立联系
                $data = [
                    'hcp_accountid'  => $hcpAccountId,
                    'user_id'        => $userId,
                    'user_accountid' => $user->accountId,
                    'is_effective'   => 1,
                    'last_time'      => $nextTime
                ];

                $res = $this->model->saveDistribution($data);
            } else {     //刷新联系 - 延长有效期
                $set = ['last_time' => $nextTime, 'is_effective' => 1];
                $res = $this->model->updateDistribution($set, $where);
            }

            if ( !$res) return ['code' => 310122, 'msg' => '操作失败'];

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


    /**
     * 获取销售人员的 HCP
     * @param int $accountId
     * @param array $params
     *
     * @return array
     */
    public function getHcpListByAccount($accountId = 0, $params = [])
    {
        if ( !$accountId) return [];

        $where = [
            ['d.user_accountid', '=', $accountId],
            ['d.is_effective', '=', 1]
        ];

        $orderBy = (isset($params['orderBy']) && !empty($params['orderBy'])) ?? 0;

        if (isset($params['month']) && !empty($params['month'])) {
            $monthStart = date('Y-m-d H:i:s', strtotime($params['month']));
            $monthEnd   = date('Y-m-d 23:59:59', strtotime($params['month'] . " +1 month -1 day"));

            $where[] = ['d.create_time', '>=', $monthStart];
            $where[] = ['d.create_time', '<=', $monthEnd];
        }

        return $this->model->getHcpList($where, $orderBy);
    }


    /**
     * 获取销售拜访记录
     * @param array $params
     *
     * @return array
     */
    public function getUserVisitingList($params = [])
    {
        $where = [];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        if (isset($params['realName']) && !empty($params['realName'])) $where[] = ['u.real_name', 'like', '%' . $params['realName'] . '%'];
        if (isset($params['mobile']) && !empty($params['mobile'])) $where[] = ['u.mobile', 'like', '%' . $params['mobile'] . '%'];

        [$result, $counts] = (new VisitingLogModel())->getVisitingList($where, $page, $pageSize);

        foreach ($result as $row) {
            $row->accountId    = strval($row->accountId);
            $row->hcpAccountId = strval($row->hcpAccountId);
        }

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
    }
}