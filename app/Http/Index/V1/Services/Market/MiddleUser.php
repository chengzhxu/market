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
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\SFE\DistributionService;
use App\Http\Index\V1\Services\SFE\UsersService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Activity\DocInviteService;
use App\Http\Index\V1\Services\Activity\DoctorActivityService;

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
     * 中台用户创建
     * @param array $params
     * @return mixed
     */
    public function userRegister(array $params)
    {
        if (empty($params['mobile']) || empty($params['accountId'])) {
            return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
        }

        (new DocInviteService())->milddleUserRegister($params);
        (new DistributionService())->recruitSnapshot($params);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 医生二级审核事件
     * @param array $params
     * @return array
     */
    public function docRecheckPass(array $params)
    {
        if (empty($params['hcpAccountId'])) {
            return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
        }

        $res = (new DocInviteService())->makeInviteScore($params['hcpAccountId']);
        Log::info('docRecheckPass', [$res, $params]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];

    }


    /**
     * 医生注销事件
     * @param array $params
     * @return array
     */
    public function docCloseAccount(array $params)
    {
        if (empty($params['hcpAccountId'])) {
            return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
        }

        $res = (new DocInviteService())->regainScore($params['hcpAccountId']);
        Log::info('docCloseAccount', [$res, $params]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 完成一次有效咨询
     * @param array $params
     * @return array
     */
    public function consultingValid(array $params)
    {
        $data = [
            'hcpAccountId' => $params['accountId'],
            'targetType'   => 'consult',
            'sourceId'     => $params['consultNo']
        ];
        $res  = (new DoctorActivityService())->doctorJoinActivity($data);
        Log::info('consultingValid', [$res, $params]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }


    /**
     * check 医生是否有资格参与活动（辉瑞三期 & 赛诺菲）
     */
    public function checkDocVaccineIdentity(array $params)
    {
        if (empty($params['docAccountId']) || empty($params['brand'])) {
            return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
        }
        Log::info('checkDocVaccineIdentity', [$params]);

        $middleService = new MiddleService();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['docAccountId']);

        if (empty($middleDocInfo)) {
            return ['data' => [], 'code' => 62020, 'msg' => '您还未注册布谷医生，暂不能参加此活动'];
        }

        $disWhere = [
            'r.title'         => $params['brand'],
            'd.hcp_accountid' => $params['docAccountId'],
            'd.is_effective'  => 1
        ];
        $fields   = ['u.account_id', 'u.real_name'];
        $res      = (new DistributionModel())->getDisItem($disWhere, $fields);

        Log::info('checkDocVaccineIdentity', [$res, $params]);

        return ['data' => $res, 'code' => 200, 'msg' => 'success'];
    }


    /**
     * 用户完成医生活动（辉瑞三期 & 赛诺菲）
     */
    public function docVaccineActivityTask(array $params)
    {
        if (empty($params['docAccountId'])) {
            return ['data' => [], 'code' => 310040, 'msg' => '参数传入失败'];
        }
        Log::info('docVaccineActivityTask', [$params]);

        $middleService = new MiddleService();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['docAccountId']);

        if (empty($middleDocInfo)) {
            return ['data' => [], 'code' => 62020, 'msg' => '您还未注册布谷医生，暂不能参加此活动'];
        }

        if ( !empty($params['score']) && intval($params['score']) > 0) {
            $brandName    = !empty($params['brand']) ? $params['brand'] : '';
            $activityName = !empty($params['activityTitle']) ? $params['activityTitle'] : '产检疫苗活动';
            $remark       = $brandName . "-" . $activityName;
            $storeId      = !empty($params['storeId']) ? $params['storeId'] : 78;
            $jifenParams  = [
                'module'     => 'market',
                'account_id' => $params['docAccountId'],
                'store_id'   => $storeId,
                'uniqueId'   => $params['docAccountId'] . '-' . time(),
                'score'      => intval($params['score']),
                'remark'     => $remark,
            ];

            $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);
            Log::info('docVaccineActivityTask', [$params, $jifenRes]);

            if ($jifenRes['code'] != 200) {
                return ['data' => [], 'code' => $jifenRes['code'], 'msg' => $jifenRes['msg']];
            }

            return ['data' => [], 'code' => 200, 'msg' => 'success'];
        }
    }
}
