<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  RewardService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/8/23 13:29
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\SFE;

use App\Http\Index\V1\Models\SFE\CreditsModel;
use App\Http\Index\V1\Models\SFE\RoleCategoryCreditsModel;
use App\Http\Index\V1\Models\SFE\RoleModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;

class RewardService
{
    /**
     * 发放佣金
     */
    public function payoffHandle(array $params)
    {
        if (empty($params['item_id']) || $params['type']) {
            return ['code' => 400, 'msg' => 'params is error'];
        }

        $credits = (new CreditsModel())->getListAll(['type' => $params['type']]);
    }

    /**
     * 招募佣金
     */
    public function recruitReward(array $params)
    {
        
    }

    /**
     * 带货佣金
     */
    public function sellGoodsReward(array $params)
    {

    }
}