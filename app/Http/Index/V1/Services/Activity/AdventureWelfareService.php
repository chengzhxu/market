<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureWelfareService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/21 11:57
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\AdventureCouponModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use App\Http\Index\V1\Services\Asset\PrivilegeService;
use App\Http\Index\V1\Services\YouZanService;

class AdventureWelfareService
{
    /**
     * 发放奖励入口
     * @params array $params
     */
    public function handel(array $params)
    {
        if (empty($params) || empty($params['accountId']) && empty($params['mobile'])) {
            return ['code' => 400, 'msg' => '发放奖励参数错误'];
        }

        if ( !empty($params['storeId'])) {
            $params = array_merge($params, (new AdventureService())->storeGoodsItem($params['storeId']));
            if (empty($params['type']) || !method_exists($this, $params['type'])) {
                return ['code' => 60001, 'msg' => '未找到对应的奖品信息'];
            }

            return $this->{$params['type']}($params);
        }

        return ['code' => 200];
    }

    /**
     * 发放余额
     * @param array $params
     * @return array
     */
    public function balance(array $params)
    {
        $Reward = [
            'accountId'   => $params['accountId'],
            'description' => '活动奖励',
            'title'       => '活动奖励',
            'money'       => $params['source_num'],
            'uniqueId'    => $params['accountId'] . '-balance-' . time(),
        ];

        $res = (new MiddleService())->addMoneyReward($Reward);

        return $res;
    }

    /**
     * 发放布谷花
     * @param array $params
     * @return array
     */
    public function buguhua(array $params)
    {
        if ( !empty($params['accountId'] && empty($params['mobile']))) {
            $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);

            if (empty($user) || empty($user['phone'])) {
                return ['code' => 62074, 'msg' => '未获取到用户手机号'];
            }

            $params['mobile'] = $user['phone'];
        }

        $uniqueId = $params['accountId'] . '-buguhua-' . getMicrotime();

        $minus = [
            'mobile'    => $params['mobile'],
            'origin'    => 1,
            'scenario'  => 11,
            'num'       => $params['source_num'],
            'uniqueId'  => $uniqueId,
            'user_role' => 3
        ];

        $res = (new BuguhuaService())->addBuguhua($minus);

        if ($res['code'] == 200) {
            $taskDetail = [
                'accountId'   => $params['accountId'],
                'rewardType'  => 1,
                'rewardValue' => $params['source_num'],
                'title'       => '活动奖励',
                'uniqueId'    => $uniqueId,
                'url'         => '',
                'status'      => 6
            ];

            (new MiddleService())->addTaskDetail($taskDetail);
        }

        return ['code' => $res['code']];
    }

    /**
     * 发放有赞优惠券
     * @param array $params
     * @return array
     */
    public function youzanCoupon(array $params)
    {
        if ( !empty($params['accountId'] && empty($params['mobile']))) {
            $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);

            if (empty($user) || empty($user['phone'])) {
                return ['code' => 62074, 'msg' => '未获取到用户手机号'];
            }

            $params['mobile'] = $user['phone'];
        }

        $data = (new YouZanService())->youzanCouponTake(['mobile' => $params['mobile'], 'coupon_group_id' => $params['source_id']]);
        $res  = json_decode($data, TRUE);

        if (empty($res) || !isset($res['code']) || $res['code'] != 200) {
            Log::debug('youzanCoupon', ['params' => $params, 'res' => $res]);
            $msg = isset($res['message']) ? $res['message'] : '系统异常,请联系管理员';
            dingNotify("运营通知: 有赞优惠券发放失败，请及时检查。\n优惠券ID：{$params['source_id']}\n失败原因: {$msg}"
                , config('app.dingNotify.yunying_robot_token'));

            return ['code' => 62030, 'msg' => '奖品优惠券发放失败', 'data' => []];
        }

        $taskDetail = [
            'accountId' => $params['accountId'],
            'title'     => $params['title'],
            'uniqueId'  => $params['accountId'] . '-youzanCoupon-' . $params['source_id'] . '-' . time(),
            'url'       => $params['detail_url'],
            'status'    => 6
        ];

        (new MiddleService())->addTaskDetail($taskDetail);

        return ['code' => 200, 'data' => ['coupon_code' => $params['source_id']]];
    }

    /**
     * 发放第三方优惠券
     * @param array $params
     * @return array
     */
    public function othersCoupon(array $params)
    {
        $couponItem = (new AdventureCouponModel())->first(['batch_number' => $params['source_id'], 'status' => 1]);

        if (empty($couponItem)) {
            return ['code' => 62137];
        }

        $res = (new AdventureCouponModel())->updateDataKV(['id' => $couponItem->id, 'status' => 1], ['status' => 0]);
        if ($res) {
            $url        = config('yly.officetmpapp.host') . '/user-activity/#/coupon-use';
            $uniqueId   = $params['accountId'] . '-othersCoupon-' . $couponItem->code . '-' . time();
            $taskDetail = [
                'accountId' => $params['accountId'],
                'title'     => $params['title'],
                'uniqueId'  => $uniqueId,
                'url'       => $url . "?storeId={$params['storeId']}&couponCode={$couponItem->code}",
                'status'    => 6
            ];

            (new MiddleService())->addTaskDetail($taskDetail);

            return ['code' => 200, 'data' => ['coupon_code' => $couponItem->code]];
        }

        return ['code' => 62156];
    }

    /**
     * 发放权益卡
     * @param array $params
     * @return array
     */
    public function privilege(array $params)
    {
        $uniqueId = $params['accountId'] . '-adventure-privilege-' . time();

        $minus = [
            'account_id' => $params['accountId'],
            'origin'     => 1,
            'scenario'   => 2,
            'num'        => $params['source_num'],
            'uniqueId'   => $uniqueId,
        ];

        $res = (new PrivilegeService())->addPrivilege($minus);

        return $res;
    }

    /**
     * 发放壹学分
     */
    public function credits(array $params)
    {
        if ( !empty($params['accountId'] && empty($params['mobile']))) {
            $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);

            if (empty($user) || empty($user['phone'])) {
                return ['code' => 62074, 'msg' => '未获取到用户手机号'];
            }

            $params['mobile'] = $user['phone'];
        }

        $uniqueId = $params['accountId'] . '-' . $params['storeId'] . '-' . getMicrotime();
        $score    = !empty($params['source_num']) ? $params['source_num'] : 0;

        $xuefenParams = [
            'account_id' => $params['accountId'],
            'module'     => !empty($params['module']) ? $params['module'] : 'market',
            'remark'     => !empty($params['remark']) ? $params['remark'] : "活动奖励",
            'store_id'   => 67,
            'uniqueId'   => $uniqueId,
            'score'      => $score,
        ];

        $res = (new YlyxuefenService())->addXuefen($xuefenParams);

        if ($res['code'] == 200) {
            $taskDetail = [
                'accountId'   => $params['accountId'],
                'rewardType'  => 1,
                'rewardValue' => $score,
                'title'       => '活动奖励',
                'uniqueId'    => $uniqueId,
                'url'         => '',
                'status'      => 6
            ];

            (new MiddleService())->addTaskDetail($taskDetail);
        }

        return ['code' => $res['code']];
    }

    /**
     * 默认奖励未中奖
     * @param array $params
     * @return array
     */
    public function defultLuck(array $params)
    {
        return ['code' => 200];
    }
}
