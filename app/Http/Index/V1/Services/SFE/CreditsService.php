<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CreditsService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 19:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\SFE;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;

class CreditsService
{
    public function getMyCredits(array $params, $getList = FALSE)
    {
        $userInfo = (new UsersModel())->findUser(['account_id' => $params['accountId'], 'is_lock' => 0]);

        if (empty($userInfo)) {
            return ['data' => [], 'code' => 71001, 'msg' => '用户不存在或已关闭'];
        }

        $xfParams = [
            'account_id' => $userInfo->account_id,
            'mchid'      => $userInfo->role,
        ];

        if ($getList) {
            $xfParams['page'] = $params['page'];
            $xfParams['size'] = $params['pageSize'];

            $credits = (new YlyxuefenService())->queryXuefenList($xfParams);
        } else {
            $credits = (new YlyxuefenService())->queryTotalXuefen($xfParams);
        }

        if ($credits['code'] != 200) {
            return ['data' => [], 'code' => 71003, 'msg' => '查询失败'];
        }

        return ['data' => $credits['data'], 'code' => 200, 'msg' => 'success'];
    }
}