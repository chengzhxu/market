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

namespace App\Http\Index\V1\Services\Asset;

use App\Http\Index\V1\Models\SFE\CreditsModel;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Services\SFE\UsersService;

class SfeRewardService implements Rewardface
{
    /**
     * 发放佣金
     * @param array $params
     * @return array
     */
    public function payoffHandle(array $params)
    {
        Log::info('SfeRewardService',$params);

        if (empty($params['itemId']) || empty($params['type']) || empty($params['fromUserId'])) {
            return ['code' => 31050, 'msg' => 'params is error'];
        }

        $filter = ['id' => $params['fromUserId'], 'is_enable' => 1];
        $user   = (new UsersModel())->first($filter, ['id', 'role_id', 'team_id', 'account_id']);

        if (empty($user)) {
            return ['code' => 31051, 'msg' => '用户不存在'];
        }

        $filter = [
            'item_id' => $params['itemId'],
            'role_id' => $user->role_id,
        ];

        $setting = (new CreditsModel())->first($filter, ['score', 'title', 'jifen_code']);

        if (empty($setting)) {
            return ['code' => 31052, 'msg' => '暂未配置该类型佣金'];
        }

        $params['score']    = $setting->score;
        $params['title']    = $setting->title;
        $params['store_id'] = $setting->jifen_code;
        $params['user']     = $user;

        if ( !method_exists($this, $params['type'])) {
            return ['code' => 31053, 'msg' => '暂不发放该类型佣金'];
        }

        return $this->{$params['type']}($params);
    }

    /**
     * 小程序招募
     * @param array $params
     * @return array
     */
    public function miniRecruit(array $params)
    {
        $user = $params['user'];

        $jifenParams = [
            'module'     => 'market',
            'user_id'    => $user->id,
            'account_id' => $user->account_id,
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => '小程序注册',
            'type'       => 2,
        ];

        $log = (new ReportsModel())->first(
            ['consumer_account_id' => $params['accountId'], 'item_id' => $params['itemId']]
        );

        if (empty($log)) {
            $this->payReward($jifenParams);
        } else {
            return ['code' => 31056, 'msg' => '已存在学分记录'];
        }
    }


    public function appLogin(array $params)
    {

        if (strtotime($params['finishTime']) - strtotime($params['registerTime']) > 604800) {
            return ['code' => 31057, 'msg' => '已超过7天有效期'];
        }

        $user = $params['user'];

        $jifenParams = [
            'module'     => 'market',
            'user_id'    => $user->id,
            'account_id' => $user->account_id,
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => 'APP登录',
            'type'       => 3,
        ];

        $log = (new ReportsModel())->first(
            ['consumer_account_id' => $params['accountId'], 'item_id' => $params['itemId']]
        );

        if (empty($log)) {
            $this->payReward($jifenParams);
        } else {
            return ['code' => 31058, 'msg' => '已存在学分记录'];
        }

    }


    public function completedVaccineBooked(array $params)
    {
        $user = $params['user'];

        $jifenParams = [
            'module'     => 'market',
            'user_id'    => $user->id,
            'account_id' => $user->account_id,
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => '用户完成疫苗时间填写',
            'type'       => 3,
        ];

        $log = (new ReportsModel())->first(
            ['consumer_account_id' => $params['accountId'], 'item_id' => $params['itemId']]
        );

        if (empty($log)) {
            $this->payReward($jifenParams);
        } else {
            return ['code' => 31059, 'msg' => '已存在学分记录'];
        }
    }

    public function completedSpecialVaccine(array $params)
    {
        $user = $params['user'];

        $jifenParams = [
            'module'     => 'market',
            'user_id'    => $user->id,
            'account_id' => $user->account_id,
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => '完成指定疫苗',
            'type'       => 3,
        ];

        $log = (new ReportsModel())->first(
            ['consumer_account_id' => $params['accountId'], 'item_id' => $params['itemId']]
        );

        if (empty($log)) {
            $this->payReward($jifenParams);
        } else {
            return ['code' => 31059, 'msg' => '已存在学分记录'];
        }
    }

    /**
     * 佣金发放并且发送企业微信消息
     * @param $jifenParams
     * @param $pushMsg
     */
    public function payReward(array $jifenParams, $pushMsg = TRUE)
    {
        $reportsMode = new ReportsModel();
        $data        = [
            'user_id'    => $jifenParams['user_id'],
            'item_id'    => $jifenParams['item_id'],
            'account_id' => $jifenParams['account_id'],
            'score'      => $jifenParams['score'],
            'title'      => $jifenParams['title'],
        ];
        !empty($jifenParams['operator']) && $data['operator'] = $jifenParams['operator'];
        !empty($jifenParams['consumerid']) && $data['consumer_account_id'] = $jifenParams['consumerid'];

        $id       = $reportsMode->addDataGetId($data);
        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        ($id && $jifenRes['code'] == 200) && $reportsMode->updateDataKV(['id' => $id], ['reward_res' => 2]);

        if ($jifenRes['code'] == 200 && $pushMsg) {
            $url = config('yly.officetmpapp.host') . '/main/sfe/commission';
            $msg = "恭喜，你有1笔新的佣金，收益{$jifenParams['score']}元\n";
            $msg .= "商品名称：{$jifenParams['title']}\n";
            $msg .= "备注：更多收益信息请查看<a href=\"{$url}\">佣金明细</a>";
            (new UsersService())->sendQyWechatMsg($jifenParams['account_id'], $msg);
        }
    }

}