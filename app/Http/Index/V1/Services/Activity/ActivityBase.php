<?php
/**
 * User: Sean
 * Date: 2020/8/10
 * Time: 13:54
 */

namespace App\Http\Index\V1\Services\Activity;


use App\Http\Index\V1\Models\Activity\ActivityUserModel;
use App\Http\Index\V1\Models\Activity\MarketSignInActivityModel;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;

class ActivityBase
{
    public function __construct()
    {

    }

    /**
     * 签到统一结果返回
     * @param int $code
     * @param string $msg
     * @param array $data
     * @return array
     */
    public function result($code = 200, $msg = '', $data = [])
    {
        if (!empty($data) && (is_array($data) || is_object($data))) {
            $data = json_decode(json_encode($data), true);
            transformToCameKeys($data);
        }
        return ToolsUtil::result($code, $msg, $data);
    }

    /**
     * 查询签到活动
     * @param $sourceCode
     * @return mixed
     * @throws \Exception
     */
    public function getActivityInfo($sourceCode)
    {
        $activityModel = new MarketSignInActivityModel();
        $activityData  = $activityModel->getActivityInfo([
            'status'      => $activityModel::STATUS_NORMAL,
            'source_code' => $sourceCode,
        ]);
        if (empty($activityData)) {
            throw new \Exception('来源[' . $sourceCode . ']的签到活动不存在或已被下架', 404);
        }
        return $activityData;
    }

    /**
     * 获取用户id
     * @param $authUser
     * @return int
     * @throws \Exception
     */
    public function getUserId($authUser, $mobile = '')
    {
        $where = [];
        if (!isset($authUser['phone']) && empty($mobile)) {
            Log::error('授权用户手机号不存在', $authUser);
            throw new \Exception('用户未注册', 403);
        }
        $where['mobile'] = isset($authUser['phone']) ? $authUser['phone'] : $mobile;

        return (new ActivityUserModel())->getUserId($where, [
            'account_id' => $authUser['accountId'] ?? '',
            'mobile'     => $authUser['phone'] ?? '',
            'unionid'    => $authUser['unionid'] ?? '',
            'nickname'   => $authUser['nickname'] ?? '',
            'openid'     => $authUser['openid'] ?? '',
            'headimgurl' => $authUser['headimgurl'] ?? '',
        ]);
    }
}
