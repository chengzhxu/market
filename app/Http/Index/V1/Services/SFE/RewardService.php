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
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Models\SFE\TeamSettingModel;

class RewardService
{
    /**
     * 发放佣金
     */
    public function payoffHandle(array $params)
    {
        if (empty($params['itemId']) || empty($params['type']) || empty($params['userId'])) {
            return ['code' => 31050, 'msg' => 'params is error'];
        }

        $filter = ['id' => $params['userId'], 'is_enable' => 1];
        $user   = (new UsersModel())->first($filter, ['id', 'role_id', 'team_id', 'account_id']);

        if (empty($user)) {
            return ['code' => 31051, 'msg' => '用户不存在'];
        }

        $filter = [
            'item_id' => $params['itemId'],
            'type'    => $params['type'],
            'role_id' => $user->role_id,
        ];

        $setting = (new CreditsModel())->first($filter, ['score', 'is_sharing', 'title']);

        if (empty($setting)) {
            return ['code' => 31052, 'msg' => '暂未配置该类型佣金'];
        }

        $params['score']      = $setting->score;
        $params['title']      = $setting->title;
        $params['is_sharing'] = $setting->is_sharing;
        $params['user']       = $user;

        if ( !method_exists($this, $params['type'])) {
            return ['code' => 31053, 'msg' => '暂不发放该类型佣金'];
        }

        return $this->{$params['type']}($params);
    }

    /**
     * 招募佣金
     * @param array $params
     */
    public function recruit(array $params)
    {
        $user = $params['user'];

        if ($params['is_sharing'] !== 1) {

            $jifenParams = [
                'orderno'    => $params['orderSn'],
                'module'     => 'market',
                'store_id'   => $role->role_jifen_code,
                'account_id' => $user->account_id,
                'score'      => $params['score'],
                'remark'     => '招募佣金',
                'title'      => $params['title']
            ];

            $this->payReward($jifenParams, FALSE);
        }

        if ( !empty($user->teamId)) {

        } else {
            $jifenParams = [
                'orderno'    => $params['orderSn'],
                'remark'     => !empty($params['remark']) ? $params['remark'] : '',
                'module'     => 'market',
                'store_id'   => $role->role_jifen_code,
                'account_id' => $params['agent_accountId'],
                'score'      => $params['score'],
                'remark'     => '招募佣金',
                'title'      => $params['title']
            ];

            $this->payReward($jifenParams, FALSE);
        }
    }

    /**
     * 带货佣金
     * @param array $params
     */
    public function sellGoods(array $params)
    {

    }


    private function getUserParents($user)
    {
        $teamSetting = (new TeamSettingModel())->queryTeamReward(['team_id' => $user->teamId, 'reward_type' => 'sellGoods']);

        if (empty($teamSetting) || empty($teamSetting->reward_setting)) {
            return ['code' => 86412, 'data' => [], 'msg' => '未设置团队佣金分配'];
        }

        $userService  = new UsersService();
        $scoreSetting = json_decode($teamSetting->reward_setting, TRUE);
        krsort($scoreSetting);

        $userTeams  = $userService->getUserTeams($user->teamId);
        $userParent = [];
        $userService->getUserParent($user->id, $userParent);

        if (count($userParent) < $teamSetting->team_altitude) {
            $num         = $teamSetting->team_altitude - count($userParent) + 1;
            $diffSetting = array_slice($scoreSetting, 0, $num);
            $userSetting = array_sum($diffSetting);
        } else {
            $userSetting = 0;
        }
    }

    /**
     * 佣金发放并且发送企业微信消息
     * @param $jifenParams
     * @param $pushMsg
     */
    private function payReward(array $jifenParams, $pushMsg = TRUE)
    {
        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        $id          = 0;
        $reportsMode = new ReportsModel();

        if ($pushMsg) {

            $data = [
                'user_id'        => $jifenParams['user_id'],
                'hcp_account_id' => $jifenParams['agent_accountId'],
                'order_sn'       => $jifenParams['orderno'],
                'item_id'        => $jifenParams['item_id'],
                'operator'       => $jifenParams['operator'],
                'account_id'     => $jifenParams['account_id'],
                'score'          => $jifenParams['score'],
                'title'          => $jifenParams['title'],
            ];

            $id = $reportsMode->addDataGetId($data);
        }

        $url = config('yly.officetmpapp.host') . '/main/sfe/commission';

        if ($jifenRes['code'] == 200 && $pushMsg) {
            $id && $reportsMode->updateDataKV(['id' => $id], ['reward_res' => 2]);
            $msg = "恭喜，你有1笔新的佣金，收益{$jifenParams['score']}元\n";
            $msg .= "商品名称：{$jifenParams['title']}\n";
            $msg .= "备注：更多订单信息请查看<a href=\"{$url}\">佣金明细</a>";
            (new UsersService())->sendQyWechatMsg($jifenParams['account_id'], $msg);
        }
    }
}