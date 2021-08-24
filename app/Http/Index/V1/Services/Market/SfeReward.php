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

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\SFE\RewardService;

class SfeReward
{
    /**
     * 小程序招募
     * @param array $params
     * @return array
     */
    public function miniRecruit(array $params)
    {
        if (empty($params['fromUserId']) || empty($params['registerSource']) || $params['registerSource'] != 'SFE') {
            return ['data' => [], 'code' => 31050, 'msg' => '非SFE渠道来源'];
        }

        $data = [
            'userId'            => $params['fromUserId'],
            'consumerAccountId' => $params['accountId'],
            'type'              => 'recruit',
            'itemId'            => '5555555',
        ];

        return (new RewardService())->payoffHandle($data);
    }

    /**
     * app登录
     * @param array $params
     * @return array
     */
    public function appLogin(array $params)
    {
        if (empty($params['fromUserId']) || empty($params['registerSource']) || $params['registerSource'] != 'SFE') {
            return ['data' => [], 'code' => 310050, 'msg' => '非SFE渠道来源'];
        }

    }

    /**
     * 首次完成产检疫苗预约
     * @param array $params
     * @return array
     */
    public function completedVaccineBooked(array $params)
    {
        if (empty($params['fromUserId']) || empty($params['registerSource']) || $params['registerSource'] != 'SFE') {
            return ['data' => [], 'code' => 310050, 'msg' => '非SFE渠道来源'];
        }
    }
}