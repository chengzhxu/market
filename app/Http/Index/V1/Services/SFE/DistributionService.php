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
use Illuminate\Support\Facades\DB;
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
     * 获取销售和HCP的绑定关系列表
     * @param array $params
     *
     * @return array
     */
    public function getDistributionList($params = [])
    {
        $where = [];

        !empty($params['mobile']) && $where[] = ['u.mobile', 'like', '%' . $params['mobile'] . '%'];
        !empty($params['realName']) && $where[] = ['u.real_name', 'like', '%' . $params['realName'] . '%'];
        !empty($params['hcpAccountId']) && $where[] = ['com.hcp_accountid', 'like', '%' . $params['hcpAccountId'] . '%'];
        !empty($params['accountId']) && $where[] = ['u.account_id', 'like', '%' . $params['accountId'] . '%'];
        !empty($params['isEffective']) && $where[] = ['com.is_effective', '=', $params['isEffective']];
        !empty($params['type']) && $where[] = ['com.type', '=', $params['type']];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        [$result, $counts] = $this->model->getDistributionList($where, $page, $pageSize);

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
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

            $res = $this->validateDistribution($userId, $hcpAccountId);
            if ($res['code'] != 200) return $res;

            $user     = $res['user'];
//            $roleName = $user->roleName;

//            $disDays = 30;
//            if ($roleName == 'DP' || $roleName == 'dp') {     //DP 招募
//                $disDays = intval(config('app.sfeDistributionDPDays')) ?? 30;   //有效期
//            } else if ($roleName == 'PC' || $roleName == 'pc') {   //PC 招募
//                $disDays = intval(config('app.sfeDistributionPCDays')) ?? 45;   //有效期
//            } else {
//                return ['code' => 310122, 'msg' => '用户角色不在招募范围内'];
//            }

            $disDays = $user->hcpEffectDays ?? 30;    //维护有效期
            $nextTime = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));

            $where = [
                'hcp_accountid' => $hcpAccountId,
                'user_id'       => $userId,
                'type'          => 1
            ];

            $row = $this->model->fetchRow($where);
            if ( !$row) {     // 建立联系
                $data = [
                    'hcp_accountid'  => $hcpAccountId,
                    'user_id'        => $userId,
                    'user_accountid' => $user->accountId,
                    'is_effective'   => 1,
                    'type'           => 1,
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
     * 更新销售与HCP的绑定关系
     * @param array $params
     *
     * @return array
     */
    public function updateDistribution($params = [])
    {
        DB::beginTransaction();
        try {
            if ( !isset($params['id'])) return ['code' => 310300, 'msg' => '参数传入失败'];

            $distribution = $this->model->first(['id' => $params['id']]);
            if ( !$distribution) return ['code' => 310301, 'msg' => '关系获取失败'];

            $res = $this->validateDistribution($params['userId'], $params['hcpAccountId'], $distribution->id, $distribution->type);
            if ($res['code'] != 200) return $res;

            $user = $res['user'];

            $set = [
                'hcp_accountid'  => $params['hcpAccountId'],
                'user_id'        => $params['userId'],
                'user_accountid' => $user->accountId,
                'is_effective'   => isset($params['isEffective']) ? intval($params['isEffective']) : $distribution->is_effective,
                'last_time'      => isset($params['lastTime']) ? $params['lastTime'] : $distribution->last_time
            ];

            if ( !$this->model->updateDistribution($set, ['id' => $distribution->id])) ['code' => 310302, 'msg' => '关系重新绑定失败'];
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
        DB::commit();

        return ['code' => 200, 'msg' => ''];
    }


    private function validateDistribution($userId = 0, $hcpAccountId = 0, $distributionId = 0, $type = 1)
    {
        //判断用户是否正常
        $user = (new UsersModel())->findUser([['user.id', '=', $userId]]);
        if ( !$user) return ['code' => 310121, 'msg' => '未找到对应的用户信息'];
        if ($user->isEnable != 1) return ['code' => 310121, 'msg' => '用户未启用，请联系管理员'];

        //判断 hcp 是否重复绑定相同角色
        $where = [
            ['d.hcp_accountid', '=', $hcpAccountId],
            ['u.role_id', '=', $user->roleId],
            ['d.user_id', '!=', $userId],
            ['d.is_effective', '=', 1],
            ['d.type', '=', $type],
            ['d.id', '!=', $distributionId]
        ];
        if ($this->model->fetchUserRow($where)) return ['code' => 310123, 'msg' => '扫码失败，您已与其他【' . $user->roleName . '】绑定了关系'];

        return ['code' => 200, 'user' => $user];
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
     * 获取指定销售活跃HCP个数
     * @param int $accountId
     *
     * @return int
     */
    public function getHcpCountsByAccount($accountId = 0)
    {
        if ( !$accountId) return 0;

        return $this->model->getHcpCounts(['user_accountid' => $accountId]);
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

        $orderCol  = 'update_time';
        $direction = (isset($params['orderBy']) && intval($params['orderBy']) == 2) ? 'asc' : 'desc';;
        $type = isset($params['type']) ? intval($params['type']) : 1;    //类型  1：维护； 2：招募

        $where = [
            ['user_accountid', '=', $accountId],
            ['is_effective', '=', 1],
            ['type', '=', $type]
        ];

        switch ($type) {
            case 1:
                $orderCol = 'update_time';
                $where[]  = ['last_time', '>=', date('Y-m-d H:i:s')];
                break;
            case 2:
                $orderCol = 'create_time';
                break;
        }

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 30;

        if (isset($params['month']) && !empty($params['month'])) {
            $monthStart = date('Y-m-d H:i:s', strtotime($params['month']));
            $monthEnd   = date('Y-m-d 23:59:59', strtotime($params['month'] . " +1 month -1 day"));

            $where[] = ['update_time', '>=', $monthStart];
            $where[] = ['update_time', '<=', $monthEnd];
        }

        // TODO 根据 hcpAccountId 到中台获取对应的 HCP 信息
        [$result, $counts] = $this->model->getHcpList($where, $page, $pageSize, $orderCol, $direction);

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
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