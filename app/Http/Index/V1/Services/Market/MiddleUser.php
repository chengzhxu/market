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
use App\Http\Index\V1\Models\SFE\RoleModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class MiddleUser
{
    /**
     * 中台医生一级审核通过事件通知
     * @param array $params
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
//            if ( !$docInfo) return ['data' => [], 'code' => 310043, 'msg' => '医生信息获取失败'];

            if ( !$userModel->fetchRow(['account_id' => $params['hcpAccountId']])) {     //写入 sfe_users
                $hcpUser = [
                    'account_id' => $params['hcpAccountId'],
                    'mobile'     => isset($docInfo['phone']) ? $docInfo['phone'] : '',
                    'real_name'  => isset($docInfo['realName']) ? $docInfo['realName'] : '',
                    'title'      => isset($docInfo['positionName']) ? $docInfo['positionName'] : '',
                    'head_img'   => isset($docInfo['avatar']) ? $docInfo['avatar'] : '',
                    'role_id'    => 1
                ];
                $userModel->addUser($hcpUser);
            }

            $distributionModel = new DistributionModel();

            $where = [
                ['hcp_accountid', '=', $params['hcpAccountId']],
                ['user_id', '=', $user->id]
            ];

            //建立招募关系
            $where1   = $where;
            $where1[] = ['type', '=', 2];
            if ( !$distributionModel->fetchRow($where1)) {     //不存在关系，则创建
                $data = [
                    'hcp_accountid'  => $params['hcpAccountId'],
                    'user_id'        => $user->id,
                    'user_accountid' => $user->account_id,
                    'is_effective'   => 1,
                    'type'           => 2
                ];

                if ( !$distributionModel->addDataGetId($data)) {
                    return ['data' => [], 'code' => 310044, 'msg' => '招募失败，请联系管理员'];
                }

                //建立维护关系
                $role     = (new RoleModel())->first(['id' => $user->role_id]);
                $disDays  = ($role && $role->hcp_effect_days) ? $role->hcp_effect_days : 30;    //维护有效期
                $where2   = $where;
                $where2[] = ['type', '=', 1];
                if ( !$distributionModel->fetchRow($where2)) {
                    $data2 = [
                        'hcp_accountid'  => $params['hcpAccountId'],
                        'user_id'        => $user->id,
                        'user_accountid' => $user->account_id,
                        'is_effective'   => 1,
                        'type'           => 1,
                        'last_time'      => date("Y-m-d H:i:s", strtotime('+' . $disDays . 'day'))
                    ];
                    $distributionModel->addDataGetId($data2);
                }
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['data' => [], 'code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['data' => [], 'code' => 200, 'msg' => ''];
    }


}