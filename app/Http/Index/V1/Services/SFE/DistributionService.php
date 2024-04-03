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
use App\Http\Index\V1\Models\SFE\DistributionRecruitModel;
use App\Http\Index\V1\Models\SFE\RecruitSnapshotModel;
use App\Http\Index\V1\Models\SFE\VisitingLogModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;

class DistributionService
{
    private $model;

    public function __construct()
    {
        $this->model = new DistributionModel();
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

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $type   = isset($params['type']) ? intval($params['type']) : 1;
        $result = [];
        $counts = 0;

        switch ($type) {
            case 1:         //维护关系
                [$result, $counts] = $this->model->getDistributionList($where, $page, $pageSize);
                break;
            case 2:         //招募关系
                [$result, $counts] = (new DistributionRecruitModel())->getDistributionList($where, $page, $pageSize);
                break;
        }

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
        if ( !isset($params['userId']) || !$hcpAccountId) return ['code' => 310120, 'msg' => '二维码错误'];

        $middleDocInfo = (new MiddleService())->getMiddleDocInfo($hcpAccountId);

//        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
//            return ['data' => [], 'code' => 76003, 'msg' => '您还未审核认证，暂不能参加此活动'];
//        }

        if ( !$middleDocInfo) {
            return ['data' => [], 'code' => 76003, 'msg' => '未找到对应的用户信息'];
        }

        try {
            $userId = $params['userId'];
            $date   = isset($params['date']) ? $params['date'] : '';

            if ($date != date('Y-m-d')) return ['code' => 310127, 'msg' => '二维码已过期'];

            $log      = [
                'hcp_accountid' => $hcpAccountId,
                'hcp_name'      => $middleDocInfo['realName'],
                'hcp_mobile'    => $middleDocInfo['phone'],
                'users_id'      => $userId,
                'is_effective'  => 0,
                'users_ip'      => $_SERVER['REMOTE_ADDR']
            ];
            $logModel = new VisitingLogModel();

            $res = $this->validateDistribution($userId, $hcpAccountId);
            if ($res['code'] != 200) {
                $logModel->addData($log);

                return $res;
            }

            $user     = $res['user'];
            $disDays  = $user->hcpEffectDays ?? 30;    //维护有效期
            $nextTime = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));
            $scanTime = date('Y-m-d H:i:s');

            $where = [
                'hcp_accountid' => $hcpAccountId,
                'user_id'       => $userId
            ];

            $row = $this->model->fetchRow($where);
            if ( !$row) {
                $data = [
                    'hcp_accountid'  => $hcpAccountId,
                    'user_id'        => $userId,
                    'user_accountid' => $user->accountId,
                    'is_effective'   => 1,
                    'last_time'      => $nextTime,
                    'scan_time'      => $scanTime
                ];

                $this->model->saveDistribution($data);
            } else {
                $recruit = (new DistributionRecruitModel())->first(['hcp_accountid' => $hcpAccountId]);

                if (empty($recruit) || date("Y-m-d", strtotime($recruit->create_time)) != date("Y-m-d")) {
                    $set = ['last_time' => $nextTime, 'is_effective' => 1, 'scan_time' => $scanTime];
                    $this->model->updateDistribution($set, ['id' => $row->id]);
                }
            }

            $log['is_effective'] = 1;
            $log['scan_time']    = $scanTime;
            $log['last_time']    = $nextTime;

            $logModel->addData($log);
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => '扫码失败请稍后重试'];
        }

        return ['code' => 200, 'msg' => '扫码成功'];
    }


    /**
     * 创建销售和HCP的维护关系
     */
    public function createDistribution(array $params)
    {
        $middleService = new MiddleService();
        $middleUser    = $middleService->getMiddleUserByMobile($params['hcpMobile']);

        if (empty($middleUser) || empty($middleUser['data']['id'])) {
            return ['code' => 410003, 'msg' => '手机号未注册布谷平台'];
        }

        $hcpAccountId  = $middleUser['data']['id'];
        $middleDocInfo = $middleService->getMiddleDocInfo($hcpAccountId);

        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
            return ['code' => 410004, 'msg' => 'HCP不存在或账号异常'];
        }

        $params['hcpAccountId'] = $hcpAccountId;
        DB::beginTransaction();
        try {
            $message = $this->saveDis($params);

            if ($message) return ['code' => 410001, 'msg' => $message];

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    private function saveDis(array $params)
    {
        if (empty($params['hcpAccountId'])) return 'hcpAccountId 传入失败';
        if (empty($params['userId'])) return 'userId 传入失败';

        $res = $this->validateDistribution($params['userId'], $params['hcpAccountId']);
        if ($res['code'] != 200) return $res['msg'];

        $user = $res['user'];

        $scanTime = !empty($params['scanTime']) ? $params['scanTime'] : '';
        if ( !$scanTime) return '招募时间传入失败';

        $lastTime = !empty($params['lastTime']) ? $params['lastTime'] : '';
        if ( !$lastTime) {
            $lastTime = date('Y-m-d H:i:s', strtotime(30 . " days", strtotime($scanTime)));
        }
        if (strtotime($lastTime) <= strtotime($scanTime)) return '维护截止时间必须大于开始时间';

        $isEffective = !empty($params['isEffective']) ? $params['isEffective'] : 1;

        $where = [
            'hcp_accountid' => $params['hcpAccountId'],
            'user_id'       => $params['userId']
        ];
        if ( !$this->model->fetchRow($where)) {
            $data = [
                'hcp_accountid'  => $params['hcpAccountId'],
                'user_id'        => $params['userId'],
                'user_accountid' => $user->accountId,
                'is_effective'   => $isEffective,
                'last_time'      => $lastTime,
                'scan_time'      => $scanTime,
                'remark'         => isset($params['remark']) ? $params['remark'] : '',
            ];
            if ( !$this->model->saveDistribution($data)) return '维护关系创建失败';
        } else {
            $set = [
                'last_time'    => $lastTime,
                'is_effective' => 1,
                'scan_time'    => $scanTime,
                'remark'       => isset($params['remark']) ? $params['remark'] : '',
            ];
            if ( !$this->model->updateDistribution($set, $where)) return '维护关系更新失败';
        }

        return '';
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

            $model = $this->model;

            if ( !$model) return ['code' => 310301, 'msg' => '关系类型传入失败'];

            $distribution = $model->first(['id' => $params['id']]);
            if ( !$distribution) return ['code' => 310301, 'msg' => '关系获取失败'];

            $res = $this->validateDistribution($params['userId'], $params['hcpAccountId'], $distribution->id);
            if ($res['code'] != 200) return $res;

            $scanTime = isset($params['scanTime']) ? $params['scanTime'] : $distribution->scan_time;
            $lastTime = isset($params['lastTime']) ? $params['lastTime'] : $distribution->last_time;
            if (strtotime($lastTime) <= strtotime($scanTime)) return ['code' => 310002, 'msg' => '维护截止时间必须大于开始时间'];
            if (strtotime($scanTime) < time() && strtotime($lastTime) > time()) {
                $isEffective = 1;
            } else {
                $isEffective = 0;
            }

            $user = $res['user'];

            $set = [
                'user_id'        => $params['userId'],
                'user_accountid' => $user->accountId,
                'is_effective'   => $isEffective,
                'last_time'      => $lastTime,
                'scan_time'      => $scanTime,
                'remark'         => $params['remark']
            ];

            if ( !$model->updateDistribution($set, ['id' => $distribution->id])) {
                return ['code' => 310302, 'msg' => '关系重新绑定失败'];
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
        DB::commit();

        return ['code' => 200, 'msg' => ''];
    }


    public function validateDistribution($userId = 0, $hcpAccountId = 0, $distributionId = 0)
    {
        //判断用户是否正常
        $user = (new UsersModel())->findUser([['user.id', '=', $userId]]);

        if ( !$user || $user->isEnable != 1) {
            return ['code' => 310121, 'msg' => '用户未启用，请联系管理员'];
        }

        $where = [
            ['d.hcp_accountid', '=', $hcpAccountId],
            ['u.role_id', '=', $user->roleId],
            ['d.user_id', '!=', $userId],
            ['d.is_effective', '=', 1],
            ['d.id', '!=', $distributionId]
        ];

        $res = $this->model->fetchUserRow($where);

        if ($res) {
            return ['code' => 310123, 'msg' => '操作失败，您已与其他【' . $user->roleName . '】绑定了关系'];
        }

        return ['code' => 200, 'user' => $user];
    }


    /**
     * 检查绑定关系 - 移除过期维护关系
     */
    public function checkHcpDistribution()
    {
        $date       = date("Y-m-d H:i:s");
        $remindDate = date("Ymd");

        $where = [
            ['com.last_time', '<', date('Y-m-d H:i:s', time() + 3600 * 72)],
            ['com.is_effective', '=', 1],
            ['com.remind_date', '<>', $remindDate]
        ];

        [$result, $counts] = $this->model->getDistributionList($where, 1, 50);

        if ( !empty($result)) {
            foreach ($result as $v) {
                if ($v->lastTime <= $date) {
                    $this->model->updateDataKV(['id' => $v->id], ['is_effective' => 0]);
                } else {
                    $docInfo = (new MiddleService())->getMiddleDocInfo($v->hcpAccountId);
                    if ( !empty($docInfo)) {
                        $dayNum = diffDays(date("Y-m-d"), $v->lastTime);
                        $msg    = "你有1位维护的HCP，将在{$dayNum}天后失效:\nHCP姓名：{$docInfo['realName']}\n";
                        $msg    .= "HCP医院：{$docInfo['hospitalName']}\n维护有效期至：{$v->lastTime}\n";
                        $msg    .= "备注：失效后无法产生新的佣金，记得去找HCP扫维护码！";
                        (new UsersService())->sendQyWechatMsg($v->accountId, $msg);

                        $this->model->updateDataKV(['id' => $v->id], ['remind_date' => $remindDate]);
                    }
                }
            }
        }

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 获取指定销售活跃HCP个数
     * @param int $accountId
     *
     * @return int
     */
    public function getHcpCountsByAccount($accountId = 0, $startTime = NULL, $endTime = NULL)
    {
        if ( !$accountId) return 0;

        $disHcpAccountList = $this->model->getHcpAccountId($accountId, $startTime, $endTime);
        $disHcpAccountList = json_decode(json_encode($disHcpAccountList), TRUE);
        $disHcpAccountIds  = array_column($disHcpAccountList, 'hcpAccountid');

        $disRecruitHcpAccountList = (new DistributionRecruitModel())->getHcpAccountId($accountId, $startTime, $endTime);
        $disRecruitHcpAccountList = json_decode(json_encode($disRecruitHcpAccountList), TRUE);
        $disRecruitHcpAccountIds  = array_column($disRecruitHcpAccountList, 'hcpAccountid');

        $hcpAccountIdArr = array_unique(array_merge($disHcpAccountIds, $disRecruitHcpAccountIds));

        return count($hcpAccountIdArr);
    }


    /**
     * 获取销售人员的 HCP
     * @param int $userId
     * @param array $params
     *
     * @return array
     */
    public function getHcpListByAccount($userId = 0, $params = [])
    {
        if ( !$userId) return [];

        $type   = isset($params['type']) ? intval($params['type']) : 1;    //类型  1：维护； 2：招募
        $status = isset($params['status']) ? intval($params['status']) : 0;    //  0：所有； 1：失效

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $tcWhere  = ['user_id', '=', $userId];   //获取总数量
        $dWhere[] = $tcWhere;
        $rWhere   = [
            ['r.user_id', '=', $userId],
        ];

        if ($status) {              //失效关系
            $dWhere[] = ['is_effective', '=', 0];
            $rWhere[] = ['d.is_effective', '=', 0];
        }

        if ( !empty($params['month'])) {
            $monthStart = date('Y-m-d H:i:s', strtotime($params['month']));
            $monthEnd   = date('Y-m-d 23:59:59', strtotime($params['month'] . " +1 month -1 day"));

            $dWhere[] = ['scan_time', '>=', $monthStart];
            $dWhere[] = ['scan_time', '<=', $monthEnd];

            $rWhere[] = ['r.create_time', '>=', $monthStart];
            $rWhere[] = ['r.create_time', '<=', $monthEnd];
        }

        $result      = [];
        $counts      = 0;
        $totalCounts = 0;

        switch ($type) {
            case 1:         //维护关系
                $orderCol  = 'last_time';
                $direction = (isset($params['orderBy']) && intval($params['orderBy']) == 2) ? 'asc' : 'desc';

                [$result, $counts] = $this->model->getHcpList($dWhere, $page, $pageSize, $orderCol, $direction);
                $totalCounts = $this->model->getHcpCounts([$tcWhere]);
                break;
            case 2:        //招募关系
                $orderCol  = (isset($params['orderCol']) && intval($params['orderCol']) == 2) ? 'd.last_time' : 'r.create_time';
                $direction = (isset($params['orderBy']) && intval($params['orderBy']) == 2) ? 'asc' : 'desc';

                [$result, $counts] = (new DistributionRecruitModel())->getHcpList($rWhere, $userId, $page, $pageSize, $orderCol, $direction);
                $totalCounts = (new DistributionRecruitModel())->getHcpCounts([$tcWhere]);
                break;
        }

        $result = json_decode(json_encode($result), TRUE);

        if ( !empty($result)) {

            $hcpAccountList = array_column($result, 'hcpAccountId');
            $middleDoc      = (new MiddleService())->getMiddleDocList($hcpAccountList);
            $middleDocList  = [];

            if ( !empty($result)) {
                foreach ($middleDoc as $v) {
                    $middleDocList[$v['accountId']] = [
                        'accountId'      => $v['accountId'],
                        'realName'       => $v['realName'],
                        'hospitalName'   => $v['hospitalName'],
                        'departmentName' => $v['departmentName'],
                        'positionName'   => $v['positionName'],
                        'verifyStatus'   => $v['verifyStatus'],
                        'createTime'     => $v['createTime'],
                        'avatar'         => $v['avatar'],
                    ];
                }
            }

            foreach ($result as $k => &$v) {
                $diffDays     = 0;
                $effectiveTip = '已失效';

                if ($v['isEffective'] == 1) {
                    $diffDays     = diffDays(date('Y-m-d'), $v['lastTime']);
                    $effectiveTip = '还剩' . $diffDays . '天失效';
                }

                $v['diffDays']     = $diffDays;
                $v['effectiveTip'] = $effectiveTip;

                $v['lastTime']      = date('Y.m.d', strtotime($v['lastTime']));
                $v['scanTime']      = date('Y.m.d', strtotime($v['scanTime']));
                $v['effectiveTime'] = $v['scanTime'] . '-' . $v['lastTime'];

                if (isset($middleDocList[$v['hcpAccountId']])) {
                    $v = array_merge($v, $middleDocList[$v['hcpAccountId']]);
                }
            }

        }

        return [
            'list'        => $result,
            'page'        => $page,
            'pageSize'    => $pageSize,
            'count'       => $counts,
            'totalCounts' => $totalCounts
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

        !empty($params['realName']) && $where[] = ['u.real_name', '=', $params['realName']];
        !empty($params['hcpName']) && $where[] = ['l.hcp_name', '=', $params['hcpName']];
        !empty($params['hcpMobile']) && $where[] = ['l.hcp_mobile', '=', $params['hcpMobile']];
        !empty($params['hcpAccountId']) && $where[] = ['l.hcp_accountid', '=', $params['hcpAccountId']];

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

    /**
     * 获取我的招募记录
     * @param array $params
     * @return array
     */
    public function getRecruitList($params = [])
    {
        $where = [];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $middleService = new MiddleService();
        if ( !empty($params['hcpMobile'])) {
            $middleUser             = $middleService->getMiddleUserByMobile($params['hcpMobile']);
            $params['hcpAccountId'] = !empty($middleUser) ? $middleUser['data']['id'] : 1;
        }

        !empty($params['hcpAccountId']) && $where[] = ['log.hcp_accountId', '=', $params['hcpAccountId']];
        !empty($params['mobile']) && $where[] = ['u.mobile', '=', $params['mobile']];
        !empty($params['roleId']) && $where[] = ['u.role_id', '=', $params['roleId']];
        !empty($params['realName']) && $where[] = ['u.real_name', 'like', $params['realName'] . '%'];

        [$result, $counts] = (new DistributionRecruitModel())->recruitLog($where, $fields = [], $page, $pageSize);

        foreach ($result as $row) {

            if (empty($row->hcpName)) {
                $docInfo = $middleService->getMiddleDocInfo($row->hcpAccountId);
                if ( !empty($docInfo)) {
                    $row->hcpName   = $docInfo['realName'];
                    $row->hcpMobile = $docInfo['phone'];
                }
            }

            $filter            = [
                'user_id'       => $row->userId,
                'hcp_accountid' => $row->hcpAccountId,
//                'is_effective'  => 1
            ];
            $row->connect      = $this->model->first($filter, ['scan_time', 'last_time']);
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


    /**
     * 创建招募(维护)关系
     */
    public function createDisRecruit(array $params)
    {
        $userId    = intval($params['userId']);
        $hcpMobile = !empty($params['hcpMobile']) ? $params['hcpMobile'] : 0;
        $isBind    = intval($params['isBind']);

        if ($isBind && empty($params['scanTime'])) {
            return ['code' => 410001, 'msg' => '请选择维护关系开始时间'];
        }

        DB::beginTransaction();
        try {
            $user = (new UsersModel())->findUserById($userId);
            if ( !$user || $user->is_enable != 1) {
                return ['code' => 410002, 'msg' => '用户未启用，请联系管理员'];
            }

            $middleService = new MiddleService();
            $middleUser    = $middleService->getMiddleUserByMobile($hcpMobile);

            if (empty($middleUser) || empty($middleUser['data']['id'])) {
                return ['code' => 410003, 'msg' => '手机号未注册布谷平台'];
            }

            $hcpAccountId  = $middleUser['data']['id'];
            $middleDocInfo = $middleService->getMiddleDocInfo($hcpAccountId);

            if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
                return ['code' => 410004, 'msg' => 'HCP不存在或账号异常'];
            }

            $disRecruitModel = new DistributionRecruitModel();
            $recruit         = $disRecruitModel->fetchRow(['hcp_accountid' => $hcpAccountId]);
            if ($recruit) return ['code' => 410004, 'msg' => '该HCP已与其他销售绑定'];

            $disRecruit = [
                'hcp_accountid'  => $hcpAccountId,
                'user_id'        => $userId,
                'user_accountid' => $user->account_id,
                'remark'         => $params['remark'],
                'create_time'    => $middleDocInfo['createTime']
            ];
            if ( !$disRecruitModel->saveDistribution($disRecruit)) {
                return ['code' => 410005, 'msg' => '招募关系创建失败，请联系管理员'];
            }

            //创建维护关系
            if ($isBind) {
                $lastTime = date("Y-m-d H:i:s", strtotime($params['scanTime']) + $params['days'] * 86400);

                $params['hcpAccountId'] = $hcpAccountId;
                $params['lastTime']     = $lastTime;
                $message                = $this->saveDis($params);

                if ($message) return ['code' => 410006, 'msg' => $message];
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取我的招募记录
     * @param array $params
     * @return array
     */
    public function getCorrelationList($params = [])
    {
        $where = [];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $middleService = new MiddleService();

        if ( !empty($params['hcpMobile'])) {
            $middleUser             = $middleService->getMiddleUserByMobile($params['hcpMobile']);
            $params['hcpAccountId'] = !empty($middleUser) ? $middleUser['data']['id'] : 1;
        }

//        $where[] = ['hcp.role_id', '=', 1];
        !empty($params['hcpAccountId']) && $where[] = ['log.hcp_accountid', '=', $params['hcpAccountId']];
        !empty($params['mobile']) && $where[] = ['u.mobile', '=', $params['mobile']];
        !empty($params['roleId']) && $where[] = ['u.role_id', '=', $params['roleId']];
        isset($params['isEffective']) && $where[] = ['log.is_effective', '=', $params['isEffective']];
        !empty($params['realName']) && $where[] = ['u.real_name', 'like', $params['realName'] . '%'];

        [$result, $counts] = $this->model->getDisList($where, $fields = [], $page, $pageSize);

        foreach ($result as $row) {

            if (empty($row->hcpName)) {
                $docInfo = $middleService->getMiddleDocInfo($row->hcpAccountId);
                if ( !empty($docInfo)) {
                    $row->hcpName   = $docInfo['realName'];
                    $row->hcpMobile = $docInfo['phone'];
                }
            }

            $row->hcpAccountId = strval($row->hcpAccountId);
        }

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
    }

    /**
     * HCP招C快照
     * @param array $params
     * @return array
     */
    public function recruitSnapshot(array $params)
    {
        if (empty($params['accountId']) || empty($params['fromAccountId']) || empty($params['inviterRole'])) {
            return ['code' => 11452, 'msg' => 'success'];
        }

        $logModel = new RecruitSnapshotModel();
        $item     = $logModel->first(['consumer_accountid' => $params['accountId']]);

        if ( !empty($item)) {
            return ['code' => 11459, 'msg' => 'success'];
        }

        $recruitSales = (new DistributionRecruitModel())->first(['hcp_accountid' => $params['fromAccountId']]);

        $filter = [
            'hcp_accountid' => $params['fromAccountId'],
            'is_effective'  => 1,
        ];

        $fields = [
            'u.id', 'u.account_id', 'role.role_jifen_key as roleKey', 'role.role_category', 'com.last_time'
        ];

        $sales = (new DistributionModel())->getHcpSales($filter, $fields);

        $data = [
            'hcp_accountid'      => $params['fromAccountId'],
            'consumer_accountid' => $params['accountId'],
            'hcp_recruit_userid' => $recruitSales->user_id ?? 0,
            'sales'              => json_encode($sales)
        ];

        $id = $logModel->addDataGetId($data);

        if ( !$id) {
            Log::error('recruitSnapshotError', $params);
        }

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 获取指定维护关系
     */
    public function findCorrelation(int $id)
    {
        if ( !$id) return ['code' => 410001, 'msg' => '参数传入失败'];

        $fields      = ['id', 'hcp_accountid as hcpAccountId', 'user_id as userId', 'user_accountid as userAccountId',
            'is_effective as isEffective', 'last_time as lastTime', 'scan_time as scanTime', 'remark'
        ];
        $correlation = $this->model->fetchRow(['id' => $id], $fields);
        if ( !$correlation) return ['code' => 410002, 'msg' => '未找到对应的维护关系'];

        $docInfo = (new MiddleService())->getMiddleDocInfo($correlation->hcpAccountId);
        $user    = (new UsersModel())->findUserById($correlation->userId);

        $correlation->hcpName       = !empty($docInfo) ? $docInfo['realName'] : '';
        $correlation->realName      = !empty($user) ? $user->real_name : '';
        $correlation->mobile        = !empty($user) ? $user->mobile : '';
        $correlation->hcpMobile     = !empty($docInfo) ? $docInfo['phone'] : '';
        $correlation->hcpAccountId  = strval($correlation->hcpAccountId);
        $correlation->userAccountId = strval($correlation->userAccountId);

        return ['code' => 200, 'data' => $correlation, 'msg' => ''];
    }


    /**
     * 继承DP关系
     * @param $hcpAccountID 原Hcp_accountid
     * @param $inheritor 继承人accountid
     * @return array
     */
    public function inheritDpDistrbution($hcpAccountID, $inheritor)
    {
        if (empty($hcpAccountID) || empty($inheritor)) {
            return ['code' => 11455, 'msg' => '参数错误'];
        }

        $item   = (new DistributionModel())->getDisItem([
            'd.hcp_accountid'  => $hcpAccountID,
            'r.role_jifen_key' => 'dp',
            'd.is_effective'   => 1
        ]);
        $inItem = (new DistributionModel())->getDisItem(['d.hcp_accountid' => $inheritor, 'r.role_jifen_key' => 'dp']);

        if (empty($item) || !empty($inItem)) {
            return ['code' => 11456, 'msg' => '邀请人无上级DP/继承人已有DP上级'];
        }

        $data = [
            'hcpAccountId' => $inheritor,
            'userId'       => $item->user_id,
            'scanTime'     => date("Y-m-d H:i:s")
        ];

        $this->saveDis($data);

        return ['code' => 200, 'msg' => 'success'];

    }


    /**
     * 检查品牌活动医生资格信息
     */
    public function checkDocBrandVaccineIdentity(array $params)
    {
        try {
            if (empty($params['docAccountId'])) return ['code' => 510001, 'msg' => '医生AccountId传入失败'];
            if (empty($params['brand'])) return ['code' => 510001, 'msg' => '品牌角色传入失败'];

            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($params['docAccountId']);
            if (empty($middleDocInfo)) {
                return ['data' => [], 'code' => 510002, 'msg' => '您还未注册布谷医生，暂不能参加此活动'];
            }

            $disWhere = [
                'r.title'         => $params['brand'],
                'd.hcp_accountid' => $params['docAccountId'],
                'd.is_effective'  => 1
            ];
            $fields   = ['u.account_id', 'u.real_name'];
            $res      = $this->model->getDisItem($disWhere, $fields);

            return ['code' => 200, 'msg' => '', 'data' => $res];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }
}
