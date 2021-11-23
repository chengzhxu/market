<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\DoctorActivityModel;
use App\Http\Index\V1\Models\Activity\DoctorActivitySquareModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityStageModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DoctorActivitySquareService
{

    /**
     * 获取活动中心活动列表
     */
    public function getDoctorActivityList(array $params)
    {
        try {
            $where = [];
            if ( !empty($params['id'])) $where[] = ['id', '=', $params['id']];
            if ( !empty($params['title'])) $where[] = ['title', 'like', '%' . $params['title'] . '%'];
            if ( !empty($params['isShow']) && $params['isShow'] > 0) $where[] = ['is_show', '=', $params['isShow']];
            if ( !empty($params['type']) && $params['type'] > 0) $where[] = ['type', '=', $params['type']];

            $page     = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;
            $fields   = [
                'id', 'title', 'type', 'description', 'pic_url as picUrl', 'target_url as targetUrl',
                'button_desc as buttonDesc', 'start_time as startTime', 'end_time as endTime', 'is_show as isShow',
                'sort', 'manager_name as managerName', 'create_time as createTime', 'update_time as updateTime'
            ];
            [$list, $counts] = (new DoctorActivitySquareModel())->getActivityList($where, $fields, $page, $pageSize);
            foreach ($list as &$row) {
                $row->typeName       = $this->selfActivityTypes($row->type);
                $row->showStatusName = $this->selfActivityShowStatus($row->isShow);
            }

            $result = [
                'total'          => $counts,
                'page'           => $page,
                'pageSize'       => $pageSize,
                'list'           => $list,
                'typeList'       => $this->selfActivityTypes(0, TRUE),
                'showStatusList' => $this->selfActivityShowStatus(0, TRUE)
            ];

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 创建医生活动中心活动
     */
    public function createDoctorActivity(array $params)
    {
        DB::beginTransaction();
        try {
            $validateMsg = $this->validateDoctorActivity($params);
            if ($validateMsg) return ['code' => 410001, 'msg' => $validateMsg];

            $data = $this->doctorActivityToEntity($params);
            $id   = (new DoctorActivitySquareModel())->addDataGetId($data);
            if ( !$id) return ['code' => 410002, 'msg' => '医生活动创建失败'];

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 更新医生活动中心活动
     */
    public function updateDoctorActivity(array $params)
    {
        DB::beginTransaction();
        try {
            if (empty($params['id'])) return ['code' => 410001, 'msg' => '活动ID传入失败'];

            $model    = new DoctorActivitySquareModel();
            $activity = $model->first(['id' => $params['id']]);
            if ( !$activity) return ['code' => 410002, 'msg' => '未获取到对应的活动信息'];

            $validateMsg = $this->validateDoctorActivity($params);
            if ($validateMsg) return ['code' => 410001, 'msg' => $validateMsg];

            $data                = $this->doctorActivityToEntity($params);
            $data['update_time'] = date('Y-m-d H:i:s');
            if ( !$model->updateActivity(['id' => $params['id']], $data)) return ['code' => 410004, 'msg' => '活动更新失败'];

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取医生活动中心活动
     */
    public function findDoctorActivity(int $id)
    {
        if ( !$id) return ['code' => 410001, 'msg' => '活动ID传入失败'];

        $fields   = [
            'id', 'title', 'type', 'description', 'pic_url as picUrl', 'target_url as targetUrl',
            'button_desc as buttonDesc', 'start_time as startTime', 'end_time as endTime', 'is_show as isShow',
            'sort', 'create_time as createTime', 'update_time as updateTime'
        ];
        $activity = (new DoctorActivitySquareModel())->first(['id' => $id], $fields);
        if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

        $activity->typeName       = $this->selfActivityTypes($activity->type);
        $activity->showStatusName = $this->selfActivityShowStatus($activity->isShow);

        return ['code' => 200, 'data' => $activity, 'msg' => ''];
    }


    private function validateDoctorActivity(array $data)
    {
        if (empty($data['title'])) return '活动标题不能为空';
        if (empty($data['type'])) return '活动类型不能为空';

        if ($data['type'] == DoctorActivitySquareModel::DOCTOR_ACTIVITY_DAILY) {          //日常活动
            if (empty($data['buttonDesc'])) return '活动按钮文字不能为空';
        } else if ($data['type'] == DoctorActivitySquareModel::DOCTOR_ACTIVITY_HOT) {          //热门活动
            if (empty($data['description'])) return '活动描述不能为空';
            if (empty($data['startTime'])) return '活动开始时间不能为空';
            if (empty($data['endTime'])) return '活动结束时间不能为空';
            if (strtotime($data['startTime']) >= strtotime($data['endTime'])) return '活动开始时间必须在结束时间之前';
        }

        if (empty($data['targetUrl'])) return '活动跳转链接不能为空';
        if (empty($data['picUrl'])) return '活动主图不能为空';
        if (empty($data['isShow'])) return '活动上下架状态不能为空';

        return '';
    }

    private function doctorActivityToEntity(array $params)
    {
        $data = [
            'title'      => $params['title'],
            'type'       => $params['type'],
            'pic_url'    => $params['picUrl'],
            'target_url' => !empty($params['targetUrl']) ? $params['targetUrl'] : '',
        ];

        !empty($params['startTime']) && $data['start_time'] = $params['startTime'];
        !empty($params['endTime']) && $data['end_time'] = $params['endTime'];
        !empty($params['isShow']) && $data['is_show'] = $params['isShow'];
        !empty($params['description']) && $data['description'] = $params['description'];
        !empty($params['sort']) && $data['sort'] = $params['sort'];
        !empty($params['buttonDesc']) && $data['button_desc'] = $params['buttonDesc'];
        !empty($params['managerName']) && $data['manager_name'] = $params['managerName'];
        !empty($params['managerId']) && $data['manager_id'] = $params['managerId'];

        return $data;
    }


    /**
     * 医生活动中心活动上下架
     */
    public function updateActivityShowStatus(int $id, int $isShow)
    {
        if ( !$id || !$isShow) return ['code' => 410001, 'msg' => '参数传入失败'];
        if ($isShow !== DoctorActivitySquareModel::ACTIVITY_SHOW_ON && $isShow !== DoctorActivitySquareModel::ACTIVITY_SHOW_OFF) {
            return ['code' => 410001, 'msg' => '无效的状态值'];
        }

        $model = new DoctorActivitySquareModel();
        $where = ['id' => $id];

        $activity = $model->first($where);
        if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

        $set = [
            'is_show'     => $isShow,
            'update_time' => date('Y-m-d H:i:s')
        ];
        if ( !$model->updateActivity($where, $set)) return ['code' => 410003, 'msg' => '操作失败，请联系管理员'];

        return ['code' => 200, 'msg' => ''];
    }


    public function selfEnumList()
    {
        return [
            'typeList'       => $this->selfActivityTypes(0),
            'showStatusList' => $this->selfActivityShowStatus(0)
        ];
    }


    /**
     * 活动类型
     */
    private function selfActivityTypes(int $type, bool $isSearch = FALSE)
    {
        $typeList = [
            [
                'key' => DoctorActivitySquareModel::DOCTOR_ACTIVITY_DAILY,
                'val' => '日常活动'
            ],
            [
                'key' => DoctorActivitySquareModel::DOCTOR_ACTIVITY_HOT,
                'val' => '热门活动'
            ]
        ];

        if ($type > 0) {
            foreach ($typeList as $row) {
                if ($row['key'] == $type) return $row['val'];
            }

            return '';
        }

        if ($isSearch) array_unshift($typeList, ['key' => 0, 'val' => '全部']);

        return $typeList;
    }

    /**
     * 上下架状态
     */
    private function selfActivityShowStatus(int $isShow, bool $isSearch = FALSE)
    {
        $statusList = [
            [
                'key' => DoctorActivitySquareModel::ACTIVITY_SHOW_ON,
                'val' => '上架'
            ],
            [
                'key' => DoctorActivitySquareModel::ACTIVITY_SHOW_OFF,
                'val' => '下架'
            ]
        ];

        if ($isShow > 0) {
            foreach ($statusList as $row) {
                if ($isShow == $row['key']) return $row['val'];
            }

            return '';
        }

        if ($isSearch) array_unshift($statusList, ['key' => 0, 'val' => '全部']);

        return $statusList;
    }


    /**
     * 获取医生活动中心活动列表
     */
    public function getSquareActivityList()
    {
        $where        = [
            'is_show' => DoctorActivitySquareModel::ACTIVITY_SHOW_ON
        ];
        $orderBy      = [
            'column'    => 'sort',
            'direction' => 'desc'
        ];
        $fields       = [
            'id as activityId', 'type', 'title', 'description', 'pic_url as picUrl', 'target_url as targetUrl',
            'start_time as startTime', 'end_time as endTime', 'button_desc as buttonDesc'
        ];
        $activityList = (new DoctorActivitySquareModel())->search($where, [], $orderBy, $fields);

        $nowDate   = date('Y-m-d H:i:s');
        $dailyList = [];                //日常活动
        $hotList   = [];                  //热门活动
        foreach ($activityList as $row) {
            if ($row->startTime > $nowDate) {
                $runStatusTxt = '未开始';
                $runStatus    = 1;
            } else if ($nowDate > $row->endTime) {
                $runStatusTxt = '已结束';
                $runStatus    = 3;
            } else {
                $runStatusTxt = '进行中';
                $runStatus    = 2;
            }
            if ( !$row->buttonDesc) $row->buttonDesc = $runStatusTxt;
            $row->runStatus = $runStatus;                                           //活动进行状态

            switch ($row->type) {
                case DoctorActivitySquareModel::DOCTOR_ACTIVITY_DAILY:              //日常活动
                    $dailyList[] = $row;
                    break;
                case DoctorActivitySquareModel::DOCTOR_ACTIVITY_HOT:                //热门活动
                    $hotList[] = $row;
                    break;
            }
        }

        return ['dailyList' => $dailyList, 'hotList' => $hotList];
    }


    /**
     * 获取医生活动中心活动详情
     */
    public function findSquareActivity(int $activityId)
    {
        if ( !$activityId) return ['code' => 510001, 'msg' => '活动标识传入失败'];

        $where    = [
            'id'      => $activityId,
            'is_show' => DoctorActivitySquareModel::ACTIVITY_SHOW_ON
        ];
        $fields   = [
            'id as activityId', 'type', 'title', 'description', 'pic_url as picUrl', 'target_url as targetUrl',
            'start_time as startTime', 'end_time as endTime'
        ];
        $activity = (new DoctorActivitySquareModel())->first($where, $fields);
        if ( !$activity) return ['code' => 510002, 'msg' => '未找到对应的活动信息'];

        return ['code' => 200, 'data' => $activity, 'msg' => ''];
    }
}
