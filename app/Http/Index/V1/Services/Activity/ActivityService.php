<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  ActivityService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 13:08
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\DapaiModel;
use App\Http\Index\V1\Models\Activity\ActivityUserModel;

class ActivityService
{
    private $dapaiModel;

    public function __construct()
    {
        $this->dapaiModel = new DapaiModel();
    }

    /**
     * 获取单次活动商品列表
     *
     * @param $params
     * @return array
     */
    public function getMyactivityItems($params)
    {
        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $params['periodsId']]);

        if ( !$subActivityItem) {
            return ['code' => 62015, 'msg' => '活动不存在', 'data' => []];
        }

        $activityGoods = $this->dapaiModel->getGoodsList(['id' => explode(',', $subActivityItem->goods_ids)]);

        return ['code' => 200, 'msg' => 'success', 'data' => $activityGoods];
    }

    public function attendActivity($params)
    {
        $user = (new ActivityUserModel())->userInfo(['id' => $params['userId']]);

        if ( !$user) {
            return ['code' => 62016, 'msg' => '用户不存在', 'data' => []];
        }

        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $params['periodsId']]);

        if ( !$subActivityItem || time() < strtotime($subActivityItem->start_time)
            || time() > strtotime($subActivityItem->end_time)) {
            return ['code' => 62017, 'msg' => '活动不存在或已结束', 'data' => []];
        }

        $filter = [
            'user_id'    => $params['userId'],
            'periods_id' => $params['periodsId'],
            'prizes_id'  => $params['prizesId']
        ];

        $attendLog = $this->dapaiModel->getAttendItem($filter);

        if ($attendLog) {
            return ['code' => 62018, 'msg' => '用户已参加此活动', 'data' => []];
        }

        $data = [
            'user_id'     => $params['userId'],
            'periods_id'  => $params['periodsId'],
            'prizes_id'   => $params['prizesId'],
            'activity_id' => $subActivityItem->activity_id
        ];

        $this->dapaiModel->attendActivity($data);

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }


    public function getAttendHistory($params)
    {
        $filter = [
            'log.user_id'    => $params['userId'],
            'log.periods_id' => $params['periodsId'],
        ];

        $data = $this->dapaiModel->attendLog($filter, $forpage = ['page' => 1, 'page_size' => 10]);

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function getWinningHistory($params)
    {
        $filter = [
            'log.user_id'    => $params['userId'],
            'log.periods_id' => $params['periodsId'],
        ];

        $data = $this->dapaiModel->winningLog($filter, $forpage = ['page' => 1, 'page_size' => 10]);

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function getAttendItem($params)
    {
        $filter = [
            'log.user_id'    => $params['userId'],
            'log.periods_id' => $params['periodsId'],
            'log.prizes_id' => $params['prizesId'],
        ];

        $data = $this->dapaiModel->attendItem($filter);

        return ['code' => 200, 'msg' => 'success', 'data' => $data??[]];
    }
}