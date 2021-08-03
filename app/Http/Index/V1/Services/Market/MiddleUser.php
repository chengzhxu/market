<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MiddleUserService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/28 14:52
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\SFE\DistributionModel;
use App\Http\Index\V1\Models\SFE\DistributionRecruitModel;
use App\Http\Index\V1\Models\SFE\RoleModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Market\FenXiao;
use App\Http\Index\V1\Services\SFE\DistributionService;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class MiddleUser
{
    private $distributionModel;

    /**
     * 中台医生一级审核通过事件通知
     * @params array $params
     */
    public function docVerifyPass(array $params)
    {
        try {
            if ( !isset($params['recruitCode']) || !$params['recruitCode']
                || !isset($params['hcpAccountId']) || !$params['hcpAccountId']) {
                return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
            }

            $userModel = new UsersModel();
            $user      = $userModel->fetchRow(['recruit_code' => $params['recruitCode']]);
            if ( !$user) return ['data' => [], 'code' => 310041, 'msg' => '无效的招募码'];
            if ( !$user->is_enable) return ['data' => [], 'code' => 310042, 'msg' => '用户未启用，请联系管理员'];

            //验证 hcpAccountId 是否有效
            $docInfo = (new MiddleService())->getMiddleDocInfo($params['hcpAccountId']);
            //TODO 获取并验证医生信息
            if ( !$docInfo) return ['data' => [], 'code' => 310043, 'msg' => '医生信息获取失败'];

            if ( !$userModel->fetchRow(['account_id' => $params['hcpAccountId']])) {     //hcp 写入 sfe_users
                $recruitCode = (new UsersService())->createUserRecruitCode();
                $hcpUser     = [
                    'account_id'   => $params['hcpAccountId'],
                    'mobile'       => isset($docInfo['phone']) ? $docInfo['phone'] : '',
                    'real_name'    => isset($docInfo['realName']) ? $docInfo['realName'] : '',
                    'title'        => isset($docInfo['positionName']) ? $docInfo['positionName'] : '',
                    'head_img'     => isset($docInfo['avatar']) ? $docInfo['avatar'] : '',
                    'role_id'      => 1,
                    'recruit_code' => $recruitCode
                ];
                $userModel->addUser($hcpUser);
            }

            $this->distributionModel = new DistributionModel();

            //建立招募关系
            if ( !$this->validateDisRecruit($user->id, $params['hcpAccountId'])) {     //不存在关系，则创建
                $disService = new DistributionService($this->distributionModel);
                $res        = $disService->validateDistribution($user->id, $params['hcpAccountId'], 0, 2);   //验证角色绑定关系
                if ($res && $res['code'] != 200) {
                    return $res;
                }

                if ( !$this->insertDisRecruit($params['hcpAccountId'], $user->id, $user->account_id)) {   //不存在记录则创建
                    return ['data' => [], 'code' => 310044, 'msg' => '招募失败，请联系管理员'];
                }

                //建立维护关系
                $res2 = $disService->validateDistribution($user->id, $params['hcpAccountId']);   //验证角色关系绑定
                if ($res2 && $res2['code'] != 200) {
                    return $res;
                }

                if ( !$this->validateDis($user->id, $params['hcpAccountId'])) {     //不存在则创建
                    $role     = (new RoleModel())->first(['id' => $user->role_id]);
                    $disDays  = ($role && $role->hcp_effect_days) ? $role->hcp_effect_days : 30;    //维护有效期
                    $lastTime = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));
                    $this->insertDis($params['hcpAccountId'], $user->id, $user->account_id, $lastTime);
                }

                if ($user->introducer_id) {   //给推荐人绑定关系
                    $res3 = $disService->validateDistribution($user->introducer_id, $params['hcpAccountId']);   //验证角色关系绑定
                    if ($res3 && $res3['code'] != 200) {
                        return $res;
                    }

                    $introducer = $res3['user'];
                    if ( !$this->validateDis($user->introducer_id, $params['hcpAccountId'])) {    //不存在则创建
                        $introducerRole = (new RoleModel())->first(['id' => $introducer->roleId]);
                        $disDays        = ($introducerRole && $introducerRole->hcp_effect_days) ? $introducerRole->hcp_effect_days : 30;    //维护有效期
                        $lastTime       = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));

                        $this->insertDis($params['hcpAccountId'], $user->introducer_id, $introducer->accountId, $lastTime);
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['data' => [], 'code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['data' => [], 'code' => 200, 'msg' => ''];
    }

    /**
     * 中台用户注册触发分销事件
     * @param array $params
     * @return array|void
     */
    public function userCreate(array $params)
    {
        if (empty($params['fromAccountId']) || empty($params['accountId'])) {
            return ['data' => [], 'code' => 310049, 'msg' => '分销关系参数不全'];
        }

        $data = [
            'fromAccountId'  => $params['fromAccountId'],
            'accountId'      => $params['accountId'],
            'commissionTime' => date("Y-m-d H:i:s"),
            'commissionType' => 1,
            'sourceCode'     => 6,
        ];

        return (new FenXiao())->save($data);
    }

    /**
     * 维护关系
     */
    private function validateDis($userId = 0, $hcpAccountId = 0)
    {
        $where = [
            ['hcp_accountid', '=', $hcpAccountId],
            ['user_id', '=', $userId],
        ];

        $row = $this->distributionModel->fetchRow($where);

        return $row ? $row : NULL;
    }

    /**
     * 招募关系
     */
    private function validateDisRecruit($userId = 0, $hcpAccountId = 0)
    {
        $where = [
            ['hcp_accountid', '=', $hcpAccountId],
            ['user_id', '=', $userId],
        ];

        $row = (new DistributionRecruitModel())->fetchRow($where);

        return $row ? $row : NULL;
    }


    /**
     * 维护关系
     */
    private function insertDis($hcpAccountId = 0, $userId = 0, $userAccountId = 0, $last_time = '')
    {
        $data = [
            'hcp_accountid'  => $hcpAccountId,
            'user_id'        => $userId,
            'user_accountid' => $userAccountId,
            'is_effective'   => 1,
            'last_time'      => $last_time,
            'scan_time'      => date('Y-m-d H:i:s')
        ];

        return $this->distributionModel->addDataGetId($data);
    }

    /**
     * 招募关系
     */
    private function insertDisRecruit($hcpAccountId = 0, $userId = 0, $userAccountId = 0)
    {
        $data = [
            'hcp_accountid'  => $hcpAccountId,
            'user_id'        => $userId,
            'user_accountid' => $userAccountId,
        ];

        return (new DistributionRecruitModel())->addDataGetId($data);
    }


}