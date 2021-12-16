<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlyxuefenService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/8 15:06
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use App\Http\Index\V1\Models\Market\ScoreLogModel;
use App\Http\Index\V1\Services\Activity\DoctorActivityService;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\SFE\CreditsModel;

class HcpRewardService implements Rewardface
{
    public function payoffHandle(array $params)
    {
        Log::info('HcpRewardService', $params);

        if (empty($params['itemId']) || empty($params['type']) || empty($params['fromAccountId'])) {
            return ['code' => 31050, 'msg' => 'params is error'];
        }

        $filter = [
            'item_id' => $params['itemId'],
            'role_id' => 1,
        ];

        $setting = (new CreditsModel())->first($filter, ['score', 'title', 'jifen_code', 'push_msg']);

        if (empty($setting)) {
            return ['code' => 31052, 'msg' => '暂未配置该类型佣金'];
        }

        $params['score']    = $setting->score;
        $params['title']    = $setting->title;
        $params['store_id'] = $setting->jifen_code;
        $params['push_msg'] = $setting->push_msg;

        if ( !method_exists($this, $params['type'])) {
            return ['code' => 31053, 'msg' => '暂不发放该类型佣金'];
        }

        return $this->{$params['type']}($params);
    }

    public function miniRecruit(array $params)
    {
        $remark  = !empty($params['consumerInfo']['nickName']) ? "name={$params['consumerInfo']['nickName']};用户注册" : '用户注册';
        $pushMsg = '';

        $jifenParams = [
            'module'     => 'market',
            'account_id' => $params['fromAccountId'],
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => $remark,
            'mobile'     => $params['consumerInfo']['phone']
        ];

        $reportsMode = (new ScoreLogModel())->getScoreLog(
            ['store_id' => $params['store_id']],
            ['consumer_accountid' => $params['accountId'], 'mobile' => $params['consumerInfo']['phone']]
        );

        if (empty($reportsMode)) {
            if ( !empty($params['push_msg'])) {
                $pushMsg = str_replace('{$nickName}', substr($params['consumerInfo']['phone'], 7), $params['push_msg']);
            }

            return $this->payReward($jifenParams, $pushMsg);
        } else {
            return ['code' => 31054, 'msg' => '已存在学分记录'];
        }

    }

    public function appLogin(array $params)
    {
        if (strtotime($params['finishTime']) - strtotime($params['registerTime']) > 604800) {
            return ['code' => 31055, 'msg' => '已超过7天有效期'];
        }

        $remark  = !empty($params['consumerInfo']['nickName']) ? "name={$params['consumerInfo']['nickName']};APP登录" : 'APP登录';
        $pushMsg = '';

        $jifenParams = [
            'module'     => 'market',
            'account_id' => $params['fromAccountId'],
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => $remark,
            'mobile'     => $params['consumerInfo']['phone']
        ];

        $reportsMode = (new ScoreLogModel())->getScoreLog(
            ['store_id' => $params['store_id']],
            ['consumer_accountid' => $params['accountId'], 'mobile' => $params['consumerInfo']['phone']]
        );

        if (empty($reportsMode)) {
            if ( !empty($params['push_msg'])) {
                $pushMsg = str_replace('{$nickName}', substr($params['consumerInfo']['phone'], 7), $params['push_msg']);
            }

            $activityData = [
                'hcpAccountId' => $params['fromAccountId'],
                'targetType'   => 'recruit',
                'sourceId'     => $params['accountId']
            ];

            $res = (new DoctorActivityService())->doctorJoinActivity($activityData);
            Log::info('miniRecruit-doctorJoinActivity', [$res, $activityData]);

            return $this->payReward($jifenParams, $pushMsg);
        } else {
            return ['code' => 31054, 'msg' => '已存在学分记录'];
        }
    }

    public function completedVaccineBooked(array $params)
    {
        $jifenParams = [
            'module'     => 'market',
            'account_id' => $params['fromAccountId'],
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => '完成疫苗预约',
            'mobile'     => $params['consumerInfo']['phone']
        ];

        $reportsMode = (new ScoreLogModel())->getScoreLog(
            ['store_id' => $params['store_id']],
            ['consumer_accountid' => $params['accountId'], 'mobile' => $params['consumerInfo']['phone']]
        );

        if (empty($reportsMode)) {
            return $this->payReward($jifenParams);
        } else {
            return ['code' => 31054, 'msg' => '已存在学分记录'];
        }

    }

    public function completedSpecialVaccine(array $params)
    {
        $jifenParams = [
            'module'     => 'market',
            'account_id' => $params['fromAccountId'],
            'consumerid' => $params['accountId'],
            'item_id'    => $params['itemId'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'title'      => $params['title'],
            'remark'     => '完成指定疫苗预约',
            'mobile'     => $params['consumerInfo']['phone']
        ];

        $reportsMode = (new ScoreLogModel())->getScoreLog(
            ['store_id' => $params['store_id']],
            ['consumer_accountid' => $params['accountId'], 'mobile' => $params['consumerInfo']['phone']]
        );

        if (empty($reportsMode)) {
            return $this->payReward($jifenParams);
        } else {
            return ['code' => 31054, 'msg' => '已存在学分记录'];
        }
    }

    public function payReward(array $jifenParams, $pushMsg = '')
    {
        $jifenRes = (new YlyxuefenService())->addXuefen($jifenParams);

        $reportsMode = new ScoreLogModel();
        $data        = [
            'hcp_accountid'      => $jifenParams['account_id'],
            'consumer_accountid' => $jifenParams['consumerid'],
            'store_id'           => $jifenParams['store_id'],
            'score'              => $jifenParams['score'],
            'remark'             => $jifenParams['remark'],
            'item_id'            => $jifenParams['item_id'],
            'title'              => $jifenParams['title'],
            'mobile'             => $jifenParams['mobile'],
        ];

        $id = $reportsMode->addDataGetId($data);

        if ($id) {
            $setData = $jifenRes['code'] == 200 ? ['operate_res' => 2] : ['res_data' => json_encode($jifenRes)];
            $reportsMode->updateDataKV(['id' => $id], $setData);

            if ( !empty($pushMsg) && $jifenRes['code'] == 200) {
                (new MiddleService())->imSendToDoc(['accountId' => $jifenParams['account_id'], 'content' => $pushMsg]);
            }
        }

        return $jifenRes;
    }
}