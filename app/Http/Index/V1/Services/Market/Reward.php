<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  sfeReward.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/8/23 16:40
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\Asset\HcpRewardService;
use App\Http\Index\V1\Services\Asset\SfeRewardService;

class Reward
{
    /**
     * 用户注册
     * @param array $params
     * @return array
     */
    public function miniRecruit(array $params)
    {
        if ((empty($params['fromAccountId']) && empty($params['fromUserId'])) || empty($params['registerSource'])
            || empty($params['accountId'])) {
            return ['data' => [], 'code' => 31050, 'msg' => '无上级用户暂不发放佣金'];
        }

        $risk = (new MiddleService())->getUserRiskRank($params['accountId']);

        if ( !empty($risk) && $risk['risk'] != 0) {
            return ['data' => [], 'code' => 31051, 'msg' => '风险用户暂不发放佣金'];
        }

        $params['type']   = 'miniRecruit';
        $params['itemId'] = 'MP1010001';
        $service          = $this->serviceDevice($params);

        if (empty($service)) {
            return ['data' => [], 'code' => 31052, 'msg' => '无佣金类型对应的服务暂不发放佣金'];
        }

        $user = (new MiddleService())->getMiddleUser($params['accountId']);

        if (empty($user)) {
            return ['data' => [], 'code' => 31057, 'msg' => '未找到用户来源'];
        }

        $params['consumerInfo'] = $user;

        return $service->payoffHandle($params);
    }

    /**
     * app登录
     * @param array $params
     * @return array
     */
    public function appLogin(array $params)
    {
        if (empty($params['fromAccountId']) && empty($params['fromUserId'])) {
            return ['data' => [], 'code' => 31053, 'msg' => '无邀请用户暂不发放佣金'];
        }

        $risk = (new MiddleService())->getUserRiskRank($params['accountId']);

        if ( !empty($risk) && $risk['risk'] != 0) {
            return ['data' => [], 'code' => 31053, 'msg' => '风险用户暂不发放佣金'];
        }

        $params['type']   = 'appLogin';
        $params['itemId'] = 'APP101001';
        $service          = $this->serviceDevice($params);

        if (empty($service)) {
            return ['data' => [], 'code' => 31054, 'msg' => '无佣金类型对应的服务暂不发放佣金'];
        }

        $user = (new MiddleService())->getMiddleUser($params['accountId']);

        if (empty($user)) {
            return ['data' => [], 'code' => 31057, 'msg' => '未找到用户来源'];
        }

        $params['consumerInfo'] = $user;

        return $service->payoffHandle($params);

    }

    public function consultingReward(array $params)
    {
        if ($params['rewarding'] !== 0) {
            return ['data' => [], 'code' => 31056, 'msg' => '暂不处理'];
        }

        $params['registerSource'] = 'APP';
        $params['type']           = 'consultingReward';
        $params['itemId']         = 'APP101006';
        $params['fromAccountId']  = $params['accountId'];
        unset($params['accountId']);
        $params['accountId'] = $params['consumerAccountId'];

        $user = (new MiddleService())->getMiddleUser($params['accountId']);

        if (empty($user)) {
            return ['data' => [], 'code' => 31057, 'msg' => '未找到用户来源'];
        }

        $service = $this->serviceDevice($params);

        if (empty($service)) {
            return ['data' => [], 'code' => 31054, 'msg' => '无佣金类型对应的服务暂不发放佣金'];
        }

        $params['consumerInfo'] = $user;

        return $service->payoffHandle($params);
    }

    /**
     * 首次完成产检疫苗预约
     * @param array $params
     * @return array
     */
    public function completedVaccineBooked(array $params)
    {
        if (empty($params['accountId']) || empty($params['finishTime'])) {
            return ['data' => [], 'code' => 31055, 'msg' => '参数错误'];
        }

        $risk = (new MiddleService())->getUserRiskRank($params['accountId']);

        if ( !empty($risk) && $risk['risk'] != 0) {
            return ['data' => [], 'code' => 31056, 'msg' => '风险用户暂不发放佣金'];
        }

        $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);

        if (empty($user) || empty($user['registerFrom']) || date("Ymd", $user['regTime']) != date("Ymd")) {
            return ['data' => [], 'code' => 31057, 'msg' => '未找到用户来源'];
        }

        $params['registerSource'] = $user['registerFrom'];
        $params['fromAccountId']  = (int)$user['inviterId'];
        $params['fromUserId']     = (int)$user['inviterId'];
        $params['type']           = 'completedVaccineBooked';
        $params['itemId']         = 'MP1010003';

        $service = $this->serviceDevice($params);

        if (empty($service)) {
            return ['data' => [], 'code' => 31058, 'msg' => '无佣金类型对应的服务暂不发放佣金'];
        }

        $params['consumerInfo'] = $user;

        return $service->payoffHandle($params);
    }

    /**
     * 完成指定疫苗填写
     * @param array $params
     * @return array
     */
    public function completedSpecialVaccine(array $params)
    {
        if (empty($params['accountId']) || empty($params['finishTime'])) {
            return ['data' => [], 'code' => 31059, 'msg' => '参数错误'];
        }

        $risk = (new MiddleService())->getUserRiskRank($params['accountId']);

        if ( !empty($risk) && $risk['risk'] != 0) {
            return ['data' => [], 'code' => 31060, 'msg' => '风险用户暂不发放佣金'];
        }

        $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);

        if (empty($user) || empty($user['registerFrom']) || date("Ymd", $user['regTime']) != date("Ymd")) {
            return ['data' => [], 'code' => 31061, 'msg' => '未找到用户来源'];
        }

        $params['registerSource'] = $user['registerFrom'];
        $params['fromAccountId']  = (int)$user['inviterId'];
        $params['fromUserId']     = (int)$user['inviterId'];
        $params['type']           = 'completedSpecialVaccine';
        $params['itemId']         = 'MP1010004';

        $service = $this->serviceDevice($params);

        $params['consumerInfo'] = $user;

        return $service->payoffHandle($params);
    }


    private function serviceDevice(array &$params)
    {
        $service = NULL;

        switch ($params['registerSource']) {
            case 'APP':
            case 'YLY_APP_CONSUMER_ANDROID':
            case 'YLY_APP_CONSUMER_IPHONE':
                if ( !empty($params['fromAccountId']) && $params['type'] != 'miniRecruit') {
                    $params['type'] == 'appLogin' && $params['itemId'] = 'APP101001';

                    $service = new HcpRewardService();
                }
                break;
            case 'WX_APP_CONSULT':
                if ( !empty($params['fromAccountId'])) {
                    $service = new HcpRewardService();
                }
                break;
            case 'WX_H5_CONSULT':
                if ( !empty($params['fromAccountId'])) {
                    $params['type'] == 'miniRecruit' && $params['itemId'] = 'MP1010005';
                    $service = new HcpRewardService();
                }
                break;
            case 'WX_APP_VACCINE':
                if ( !empty($params['fromAccountId']) && $params['type'] != 'miniRecruit') {
                    $service = new HcpRewardService();
                }
                break;
            case 'SFE':
                if ( !empty($params['fromUserId'])) {
                    $service = new SfeRewardService();
                }
                break;
            default :
                $service = NULL;
                break;
        }

        return $service;
    }
}