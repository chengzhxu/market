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
use App\Http\Index\V1\Services\SFE\DistributionService;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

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
            if (empty($params['hcpAccountId'])) {
                return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
            }

            $userModel = new UsersModel();
            $hcp       = $userModel->first(['account_id' => $params['hcpAccountId'], 'role_id' => 1]);

            if ( !empty($hcp)) {
                return ['data' => [], 'code' => 310041, 'msg' => '用户已创建'];
            }

            $docInfo = (new MiddleService())->getMiddleDocInfo($params['hcpAccountId']);

            if ( !empty($docInfo)) {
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

                $userModel->addDataGetId($hcpUser);
            }

            $this->distributionModel = new DistributionModel();
            $recruitModel            = new DistributionRecruitModel();

            if ( !empty($params['recruitCode'])) {
                $sfeUser = $userModel->first(['recruit_code' => $params['recruitCode']]);

                if (empty($sfeUser)) {
                    return ['data' => [], 'code' => 310041, 'msg' => '招募人不存在'];
                }
                $role     = (new RoleModel())->first(['id' => $sfeUser->role_id]);
                $lastTime = date("Y-m-d", strtotime("+ {$role->hcp_recruit_days} day"));

                if ( !empty($docInfo)) {
                    $day = date("Y-m-d");
                    $msg = "你已成功邀请新的HCP入驻，维护有效期至{$lastTime}\nHCP姓名：{$docInfo['realName']}\n";
                    $msg .= "HCP医院：{$docInfo['hospitalName']}\nHCP注册日期：{$day}\n审核通过日期：{$day}";
                    (new UsersService())->sendQyWechatMsg($sfeUser->account_id, $msg);
                }

                $log = $recruitModel->first(['hcp_accountid' => $params['hcpAccountId']]);

                if (empty($log)) {
                    $recruitData = [
                        'hcp_accountid'  => $params['hcpAccountId'],
                        'user_id'        => $sfeUser->id,
                        'user_accountid' => $sfeUser->account_id
                    ];

                    $recruitModel->addData($recruitData);
                }

                $disLog = $this->distributionModel->first([
                    'hcp_accountid' => $params['hcpAccountId'], 'user_id' => $sfeUser->id
                ]);

                if ($sfeUser->role_id != 1 && empty($disLog)) {
                    //不存在则创建
                    $disData = [
                        'hcp_accountid'  => $params['hcpAccountId'],
                        'user_id'        => $sfeUser->id,
                        'user_accountid' => $sfeUser->account_id,
                        'last_time'      => date("Y-m-d H:i:s", strtotime("+ {$role->hcp_recruit_days} day")),
                        'scan_time'      => date("Y-m-d H:i:s")
                    ];

                    $this->distributionModel->addData($disData);
                }

                if ($sfeUser->introducer_id) {   //给推荐人绑定关系
                    $introducer = $userModel->first(['id' => $sfeUser->introducer_id, 'is_enable' => 1]);

                    if ( !empty($introducer) && $introducer->role_id != 1 && $introducer->role_id != $sfeUser->role_id) {

                        $disLog = $this->distributionModel->first([
                            'hcp_accountid' => $params['hcpAccountId'], 'user_id' => $introducer->id
                        ]);

                        if (empty($disLog)) {

                            $introducerRole = (new RoleModel())->first(['id' => $introducer->role_id]);
                            $disDays        = $introducerRole->hcp_recruit_days;
                            $lastTime       = date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'));

                            $disData = [
                                'hcp_accountid'  => $params['hcpAccountId'],
                                'user_id'        => $introducer->id,
                                'user_accountid' => $introducer->account_id,
                                'last_time'      => $lastTime,
                                'scan_time'      => date("Y-m-d H:i:s")
                            ];

                            $this->distributionModel->addData($disData);
                        }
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