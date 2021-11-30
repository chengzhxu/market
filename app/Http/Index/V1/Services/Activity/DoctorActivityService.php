<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\AdventureStoreModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityIncentiveLogsModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityRewardModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityStageModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityStatisticsModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\YouZanService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DoctorActivityService
{

    protected $formulaTypeArr = [0 => '&&', 1 => '||'];                 //阶段目标计算方式枚举
    protected $finishData = ['recruit' => 0, 'consult' => 0, 'orders' => 0];

    /**
     * 获取医生运营活动列表
     */
    public function getDoctorActivityList(array $params): array
    {
        try {
            $where = [];
            if ( !empty($params['title'])) $where[] = ['title', 'like', '%' . $params['title'] . '%'];
            if ( !empty($params['isShow']) && $params['isShow'] > 0) $where[] = ['is_show', '=', $params['isShow']];
            if ( !empty($params['timeStatus']) && $params['timeStatus'] > 0) {
                $nowDate = date('Y-m-d H:i:s');
                switch ($params['timeStatus']) {
                    case 1:         //未开始
                        $where[] = ['start_time', '>', $nowDate];
                        break;
                    case 2:         //进行中
                        $where[] = ['start_time', '<=', $nowDate];
                        $where[] = ['end_time', '>=', $nowDate];
                        break;
                    case 3:         //已结束
                        $where[] = ['end_time', '<', $nowDate];
                        break;
                }
            }

            $page     = !empty($params['page']) ? $params['page'] : 1;
            $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 20;
            $fields   = [
                'id', 'title', 'remark', 'description', 'share_thumbimg as shareThumbImg', 'manager_name as managerName',
                'rewarding_type as rewardingType', 'start_time as startTime', 'end_time as endTime', 'is_show as isShow',
                'detail_url as detailUrl', 'schema_detail_url as schemaDetailUrl', 'last_time as lastTime',
                'reward_start_time as rewardStartTime', 'create_time as createTime', 'update_time as updateTime'
            ];

            [$list, $counts] = (new DoctorActivityModel())->getActivityList($where, $fields, $page, $pageSize);
            $activityIdArr      = array_column($list, 'id');
            $activityJoinCounts = (new DoctorActivityStatisticsModel())->getDoctorActivityJoinCount($activityIdArr);
            $schemaUrl          = config('app.doctorActivityPushLink') ?? '';   //schema 地址
            $appHost            = config('yly.officetmpapp.host') ?? '';          //APP host
            $appDetailRoute     = config('app.doctorActivityAppDetailRoute') ?? '';          //APP 活动详情route

            foreach ($list as &$row) {
                $row->rewardingTypeName = $this->selfActivityTypes($row->rewardingType);
                $row->showStatusName    = $this->selfActivityShowStatus($row->isShow);
                $row->timeStatusName    = $this->selfActivityTimeStatus($row->startTime, $row->endTime);
                if ( !$row->schemaDetailUrl) $row->schemaDetailUrl = $schemaUrl . '?id=' . $row->id;
                if ( !$row->detailUrl) $row->detailUrl = $appHost . $appDetailRoute . '?id=' . $row->id;
                $row->joinNums = !empty($activityJoinCounts[$row->id]) ? $activityJoinCounts[$row->id] : 0; //
            }

            $result = [
                'total'          => $counts,
                'page'           => $page,
                'pageSize'       => $pageSize,
                'list'           => $list,
                'typeList'       => $this->selfActivityTypes(0, TRUE),
                'showStatusList' => $this->selfActivityShowStatus(0, TRUE),
                'timeStatusList' => $this->selfActivityTimeStatus(NULL, NULL, TRUE)
            ];

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 创建医生运营活动
     */
    public function createDoctorActivity(array $params)
    {
        DB::beginTransaction();
        try {
            $validateMsg = $this->validateDoctorActivity($params);
            if ($validateMsg) return ['code' => 410001, 'msg' => $validateMsg];

            $data = $this->doctorActivityToEntity($params);
            $id   = (new DoctorActivityModel())->addDataGetId($data);
            if ( !$id) return ['code' => 410002, 'msg' => '医生运营活动创建失败'];

            //更新活动详情 URL
            $appHost        = config('yly.officetmpapp.host') ?? '';          //APP host
            $appDetailRoute = config('app.doctorActivityAppDetailRoute') ?? '';          //APP 活动详情route
            $schemaUrl      = config('app.doctorActivityPushLink') ?? '';           //schema 地址
            $set            = [
                'detail_url'        => $appHost . $appDetailRoute . '?id=' . $id,
                'schema_detail_url' => $schemaUrl . '?id=' . $id
            ];
            (new DoctorActivityModel())->updateActivity(['id' => $id], $set);

            $stageData = !empty($params['stageData']) ? $params['stageData'] : [];
            $stageMsg  = $this->createActivityStage($stageData, $id, $data['end_time'], $data['last_time']);
            if ($stageMsg) return ['code' => 410003, 'msg' => $stageMsg];

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取指定医生运营活动
     */
    public function findDoctorActivity(int $id)
    {
        if ( !$id) return ['code' => 410001, 'msg' => '活动ID传入失败'];

        $fields   = [
            'id', 'title', 'remark', 'description', 'share_thumbimg as shareThumbImg', 'manager_name as managerName',
            'rewarding_type as rewardingType', 'rules_text as rulesText', 'start_time as startTime', 'end_time as endTime',
            'last_time as lastTime', 'reward_start_time as rewardStartTime', 'is_show as isShow', 'detail_url as detailUrl',
            'schema_detail_url as schemaDetailUrl', 'header_files as headerFiles', 'foot_files as footFiles',
            'pic_img as picImg', 'myreward_img as myrewardImg', 'receive_img as receiveImg', 'rules_img as rulesImg',
            'create_time as createTime', 'update_time as updateTime'
        ];
        $activity = (new DoctorActivityModel())->first(['id' => $id], $fields);
        if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

        $activity->rewardingTypeName = $this->selfActivityTypes($activity->rewardingType);
        $activity->showStatusName    = $this->selfActivityShowStatus($activity->isShow);
        $activity->timeStatusName    = $this->selfActivityTimeStatus($activity->startTime, $activity->endTime);
        $activity->headerFiles       = !empty($activity->headerFiles) ? json_decode($activity->headerFiles, TRUE) : [];
        $activity->footFiles         = !empty($activity->footFiles) ? json_decode($activity->footFiles, TRUE) : [];

        //获取活动阶段及奖品信息
        $stageData = (new DoctorActivityStageModel())->getActivityStageDetail($id);
        foreach ($stageData as &$stage) {
            if ($stage->stageRules) $stage->stageRules = json_decode($stage->stageRules, TRUE);
        }

        $activity->stageData = $stageData;

        $result = [
            'activity' => $activity,
        ];

//        $result = array_merge($result, $this->selfEnumList());

        return ['code' => 200, 'data' => $result, 'msg' => ''];
    }


    /**
     * 更新医生运营活动信息
     */
    public function updateDoctorActivity(array $params)
    {
        DB::beginTransaction();
        try {
            if (empty($params['id'])) return ['code' => 410001, 'msg' => '活动ID传入失败'];

            $model    = new DoctorActivityModel();
            $activity = $model->first(['id' => $params['id']]);
            if ( !$activity) return ['code' => 410002, 'msg' => '未获取到对应的活动信息'];
            $nowDate = date('Y-m-d H:i:s');

            if ($activity->end_time <= $nowDate) return ['code' => 410004, 'msg' => '活动已结束，不能更新'];

            $isStart = FALSE;                  //可以更新
            if ($activity->start_time <= $nowDate) $isStart = TRUE;               //活动已开始/结束 - 不可修改

            $validateMsg = $this->validateDoctorActivity($params);
            if ($validateMsg) return ['code' => 410001, 'msg' => $validateMsg];

            $data                = $this->doctorActivityToEntity($params);
            $data['update_time'] = $nowDate;
            //更新活动详情 URL
            $appHost                   = config('yly.officetmpapp.host') ?? '';          //APP host
            $appDetailRoute            = config('app.doctorActivityAppDetailRoute') ?? '';          //APP 活动详情route
            $schemaUrl                 = config('app.doctorActivityPushLink') ?? '';           //schema 地址
            $data['detail_url']        = $appHost . $appDetailRoute . '?id=' . $params['id'];
            $data['schema_detail_url'] = $schemaUrl . '?id=' . $params['id'];
            if ( !$model->updateActivity(['id' => $params['id']], $data)) return ['code' => 410004, 'msg' => '活动更新失败'];

            $stageModel = new DoctorActivityStageModel();
            $newStage   = $params['stageData'];
            if ($isStart) {                     //活动已开始 or 结束 - 更新原有活动阶段信息，避免阶段ID变更
                $oldStage = $stageModel->search(['activity_id' => $params['id']]);
                $oldStage = json_decode(json_encode($oldStage), TRUE);

                $stageMsg = $this->checkStageFieldsOfUpdate($oldStage, $newStage, $data['start_time'], $data['end_time'], $data['last_time']);
                if ($stageMsg) return ['code' => 410004, 'msg' => '活动已开始/已结束，' . $stageMsg];
            } else {                              //未开始活动 - 删除活动阶段信息并新增
                $stageModel->delStage(['activity_id' => $params['id']]);
                $stageMsg = $this->createActivityStage($newStage, $params['id'], $data['end_time'], $data['last_time']);
                if ($stageMsg) return ['code' => 410005, 'msg' => $stageMsg];
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 医生运营活动上下架
     */
    public function updateDoctorActivityShowStatus(int $id, int $isShow)
    {
        if ( !$id || !$isShow) return ['code' => 410001, 'msg' => '参数传入失败'];
        if ($isShow !== DoctorActivityModel::ACTIVITY_SHOW_ON && $isShow !== DoctorActivityModel::ACTIVITY_SHOW_OFF) {
            return ['code' => 410001, 'msg' => '无效的状态值'];
        }

        $model = new DoctorActivityModel();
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


    private function validateDoctorActivity(array $data)
    {
        if (empty($data['title'])) return '活动标题不能为空';
        if (empty($data['description'])) return '活动描述不能为空';
        if (empty($data['shareThumbImg'])) return '活动分享图片不能为空';
        if (empty($data['rulesText'])) return '活动规则不能为空';
        if (empty($data['startTime'])) return '活动开始时间不能为空';
        if (empty($data['endTime'])) return '活动结束时间不能为空';
        if (strtotime($data['startTime']) >= strtotime($data['endTime'])) return '活动开始时间必须在结束时间之前';
        if (empty($data['lastTime'])) return '活动最后领奖时间不能为空';
        if (strtotime($data['endTime']) > strtotime($data['lastTime'])) return '活动领奖截止时间必须在结束时间之后';
        if ( !empty($data['rewardStartTime']) && strtotime($data['rewardStartTime']) >= strtotime($data['lastTime'])) {
            return '活动领奖开始时间必须在领奖截止时间之前';
        }
        if (empty($data['picImg'])) return '活动背景图不能为空';

        return '';
    }

    private function doctorActivityToEntity(array $params)
    {
        $data = [
            'title'             => $params['title'],
            'remark'            => !empty($params['remark']) ? $params['remark'] : '',
            'description'       => $params['description'],
            'share_thumbimg'    => $params['shareThumbImg'],
            'rules_text'        => $params['rulesText'],
            'rewarding_type'    => $params['rewardingType'],
            'start_time'        => $params['startTime'],
            'end_time'          => $params['endTime'],
            'last_time'         => $params['lastTime'],
            'pic_img'           => $params['picImg'],
            'header_files'      => !empty($params['headerFiles']) ? json_encode($params['headerFiles'], JSON_UNESCAPED_UNICODE) : NULL,
            'foot_files'        => !empty($params['footFiles']) ? json_encode($params['footFiles'], JSON_UNESCAPED_UNICODE) : NULL,
            'reward_start_time' => !empty($params['rewardStartTime']) ? $params['rewardStartTime'] : ''
        ];

        !empty($params['isShow']) && $data['is_show'] = $params['isShow'];
        !empty($params['myrewardImg']) && $data['myreward_img'] = $params['myrewardImg'];
        !empty($params['receiveImg']) && $data['receive_img'] = $params['receiveImg'];
        !empty($params['rulesImg']) && $data['rules_img'] = $params['rulesImg'];
        !empty($params['managerName']) && $data['manager_name'] = $params['managerName'];
        !empty($params['managerId']) && $data['manager_id'] = $params['managerId'];

        return $data;
    }


    private function checkStageFieldsOfUpdate(array $oldStage, array $newStage, $startTime, $endTime, $lastTime)
    {
        if ( !$oldStage || !$newStage) return '活动阶段信息不能为空';

        $stageModel   = new DoctorActivityStageModel();
        $lastDiffDays = 0;
        if ($endTime && $lastTime) $lastDiffDays = diffDays($endTime, $lastTime);

        if (strtotime($startTime) > time() || strtotime($endTime) < time()) return '不能更新活动进行状态';

        foreach ($oldStage as $key => $os) {
            $step = $key + 1;

            $newStageRow = !empty($newStage[$key]) ? $newStage[$key] : [];
            if ($newStageRow && !isset($newStageRow['sort'])) $newStage[$key]['sort'] = $step;

            $newStageRules = !empty($newStageRow['stageRules']) ? $newStageRow['stageRules'] : NULL;

            //阶段条件变更
            if ( !$newStageRules || json_encode($newStageRules) !== $os['stage_rules']) return '阶段目标条件不能变更';

            $rewardStartDays = !empty($stage['rewardStartDays']) ? intval($stage['rewardStartDays']) : 0;   //领奖开始天数
            if ($rewardStartDays && $rewardStartDays > $lastDiffDays) {
                return '活动第【' . $step . '】阶段领奖天数超过活动结束时间与领奖截止时间天数';
            }

            //更新阶段信息
            $newStageItem = [
                'stage_title'       => $newStageRow['stageTitle'],
                'stage_desc'        => $newStageRow['stageDesc'],
                'reward_start_days' => $rewardStartDays,
                'push_title'        => !empty($newStageRow['pushTitle']) ? $newStageRow['pushTitle'] : '',
                'push_msg'          => !empty($newStageRow['pushMsg']) ? $newStageRow['pushMsg'] : ''
            ];
            $stageModel->updateStage(['id' => $os['id']], $newStageItem);
        }

        $oldGoodsIdArr = array_column($oldStage, 'store_goods_id');
        $newGoodsIdArr = array_column($newStage, 'goodsId');
        if ($oldGoodsIdArr != $newGoodsIdArr) return '阶段奖品不能变更';             //阶段奖品变更

        $oldGoodsSort = array_column($oldStage, 'sort');
        $newGoodsSort = array_column($newStage, 'sort');
        if ($oldGoodsSort != $newGoodsSort) return '阶段顺序不能变更';             //阶段顺序变更

        return '';
    }


    /**
     * 创建医生运营活动阶段
     */
    private function createActivityStage(array $stageData, int $activityId, $endTime, $lastTime)
    {
        if ( !$stageData) return '阶段目标不能为空';
        if ( !$activityId) return '未指定活动主体';

        $lastDiffDays = 0;
        if ($endTime && $lastTime) $lastDiffDays = diffDays($endTime, $lastTime);

        $stageModel = new DoctorActivityStageModel();

        foreach ($stageData as $key => $stage) {
            $step = $key + 1;

            $stageRules = !empty($stage['stageRules']) ? $stage['stageRules'] : NULL;
            if (empty($stage['stageTitle'])) return '活动第【' . $step . '】阶段标题为空';
            if (empty($stage['stageDesc'])) return '活动第【' . $step . '】阶段描述为空';
            if ( !$stageRules) return '活动第【' . $step . '】阶段规则为空';
            if (empty($stage['goodsId'])) return '活动第【' . $step . '】阶段奖品为空';
            $rewardStartDays = !empty($stage['rewardStartDays']) ? intval($stage['rewardStartDays']) : 0;   //领奖开始天数
            if ($rewardStartDays && $rewardStartDays > $lastDiffDays) {
                return '活动第【' . $step . '】阶段领奖天数超过活动结束时间与领奖截止时间天数';
            }

            $checkRulesRes = $this->calculateStageTarget($stageRules);
            if ( !$checkRulesRes || $checkRulesRes['code'] != 200) return '活动第【' . $step . '】阶段规则验证失败';
            if ($checkRulesRes['res']) return '活动第【' . $step . '】阶段规则条件异常';

            $stage = [
                'activity_id'       => $activityId,
                'stage_title'       => $stage['stageTitle'],
                'stage_desc'        => $stage['stageDesc'],
                'stage_rules'       => json_encode($stageRules),
                'sort'              => !empty($stage['sort']) ? $stage['sort'] : $step,
                'store_goods_id'    => $stage['goodsId'],
                'reward_start_days' => $rewardStartDays,
                'push_title'        => !empty($stage['pushTitle']) ? $stage['pushTitle'] : '',
                'push_msg'          => !empty($stage['pushMsg']) ? $stage['pushMsg'] : ''
            ];
            //创建活动阶段
            if ( !$stageModel->addDataGetId($stage)) return '活动第【' . $step . '】阶段创建失败';;
        }

        return '';
    }


    /**
     * 计算目标完成情况
     */
    private function calculateStageTarget($stageRules)
    {
        try {
            if ( !$stageRules || !is_array($stageRules)) return ['code' => 410001, 'msg' => '规则格式错误', 'res' => FALSE];
            if ( !$this->finishData) return ['code' => 200, 'msg' => '', 'res' => FALSE];

//        $stageRules = json_decode($stageRules, TRUE);

            $formula = '';      //结果公式

            if (isset($stageRules['formulaType']) && !empty($stageRules['children'])) {
                $formula_type = $this->formulaTypeArr[intval($stageRules['formulaType'])];

                $this->calculateTargetChild($formula, $formula_type, $stageRules['children']);
            }

            if ($formula == '') return ['code' => 410002, 'msg' => '规则解析失败', 'res' => FALSE];

            if (strlen($formula) > 2) {
                $last = substr($formula, -2);
                if ($last == '&&' || $last == '||') {
                    $formula = substr($formula, 0, -2);
                }
            }

            return ['code' => 200, 'msg' => '', 'res' => eval('return ' . $formula . ';')];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage(), 'res' => FALSE];
        }
    }

    private function calculateTargetChild(&$formula, $formula_type, $children)
    {

        if ( !$children || !$formula_type) return $formula;

        $new_formula_type = '';
        $new_formula      = [];

        $child = [];

        foreach ($children as $item) {
            $type             = isset($item['formulaType']) ? $item['formulaType'] : 0;
            $new_formula_type = $this->formulaTypeArr[$type];
            if (isset($this->finishData[$item['targetType']]) && $item['num']) {
                $new_formula[] = $this->finishData[$item['targetType']] . '>=' . $item['num'];
            }

            if ( !empty($item['children'])) $child = $item['children'];
        }

        if ($new_formula) $formula .= '(' . implode($new_formula, $formula_type) . ')';

        if ($formula && $new_formula_type && $child) $formula .= $formula_type;

        return $this->calculateTargetChild($formula, $new_formula_type, $child);

    }


    public function selfEnumList()
    {
        return [
            'typeList'        => $this->selfActivityTypes(0),
            'showStatusList'  => $this->selfActivityShowStatus(0),
            'goodsTypeList'   => (new AdventureService())->selfStoreTypeList(),
            'stageTargetList' => $this->selfActivityTarget()
        ];
    }


    /**
     * 奖励类型
     */
    private function selfActivityTypes(int $type, bool $isSearch = FALSE)
    {
        $typeList = [
            [
                'key' => DoctorActivityModel::ACTIVITY_TYPE_MORE,
                'val' => '叠加奖励'
            ],
            [
                'key' => DoctorActivityModel::ACTIVITY_TYPE_SINGLE,
                'val' => '不叠加奖励'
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
                'key' => DoctorActivityModel::ACTIVITY_SHOW_ON,
                'val' => '上架'
            ],
            [
                'key' => DoctorActivityModel::ACTIVITY_SHOW_OFF,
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
     * 活动阶段目标
     */
    private function selfActivityTarget()
    {
        $list = [
            [
                'key' => DoctorActivityStageModel::ACTIVITY_TARGET_RECRUIT,
                'val' => '招募用户数'
            ],
            [
                'key' => DoctorActivityStageModel::ACTIVITY_TARGET_CONSULT,
                'val' => '咨询数量'
            ],
//            [
//                'key' => DoctorActivityStageModel::ACTIVITY_TARGET_ORDERS,
//                'val' => '带货订单'
//            ]
        ];

        return $list;
    }


    /**
     * 活动时间状态
     */
    private function selfActivityTimeStatus($startTime, $endTime, bool $isSearch = FALSE)
    {
        $statusList = [
            [
                'key' => 1,
                'val' => '未开始'
            ],
            [
                'key' => 2,
                'val' => '进行中'
            ],
            [
                'key' => 3,
                'val' => '已结束'
            ]
        ];

        if ($startTime && $endTime) {
            $nowDate = date('Y-m-d H:i:s');
            if ($startTime > $nowDate) {
                return '未开始';
            } else if ($nowDate > $endTime) {
                return '已结束';
            } else {
                return '进行中';
            }
        }

        if ($isSearch) array_unshift($statusList, ['key' => 0, 'val' => '全部']);

        return $statusList;
    }


    /**
     * 获取医生运营活动详情 - to app
     */
    public function getDoctorActivityDetail(array $params)
    {
        try {
            if (empty($params['activityId'])) return ['code' => 410001, 'msg' => '活动ID传入失败'];

            $hcpAccountId = !empty($params['accountId']) ? $params['accountId'] : '';

            $fields   = [
                'id as activityId', 'title', 'remark', 'description', 'share_thumbimg as shareThumbImg',
                'rewarding_type as rewardingType', 'start_time as startTime', 'end_time as endTime',
                'last_time as lastTime', 'detail_url as detailUrl', 'schema_detail_url as schemaDetailUrl',
                'header_files as headerFiles', 'foot_files as footFiles', 'pic_img as picImg', 'myreward_img as myrewardImg',
                'receive_img as receiveImg', 'rules_img as rulesImg', 'rules_text as rulesText'
            ];
            $where    = [
                'id'      => $params['activityId'],
                'is_show' => DoctorActivityModel::ACTIVITY_SHOW_ON
            ];
            $activity = (new DoctorActivityModel())->first($where, $fields);        //活动信息（必须是上架的）
            if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

            $timeStatus = 2;                    //活动进行状态 - 2:未开始；1：进行中；2：已结束
            $nowDate    = date('Y-m-d H:i:s');
            if ($activity->startTime > $nowDate) {
                $timeStatus = 1;
            } else if ($nowDate > $activity->endTime) {
                $timeStatus = 3;
            }

            $activity->headerFiles = !empty($activity->headerFiles) ? json_decode($activity->headerFiles, TRUE) : [];
            $activity->footFiles   = !empty($activity->footFiles) ? json_decode($activity->footFiles, TRUE) : [];
            $activity->startTime   = date('Y-m-d H:i', strtotime($activity->startTime));
            $activity->endTime     = date('Y-m-d H:i', strtotime($activity->endTime));
            $result                = ['activity' => $activity];
            $result                = array_merge($result, $this->getDoctorActivityStageByAccount($params['activityId'], $hcpAccountId, $timeStatus, $activity->rewardingType));

            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($hcpAccountId);
            if ( !$hcpAccountId || !$middleDocInfo) {                       //未登录
                $hcpAccountStatus = -1;
            } else if ($middleDocInfo['status'] == 2) {                     //注销
                $hcpAccountStatus = 4;
            } else {                                                            //0:未认证 1: 认证审核中；2:认证失败；3:认证通过
                $hcpAccountStatus = $middleDocInfo['appVerifyStatus'];
            }

            $result['hcpAccountStatus']  = intval($hcpAccountStatus);
            $result['activityRunStatus'] = $timeStatus;

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 获取医生运营活动用户阶段信息
     */
    private function getDoctorActivityStageByAccount(int $activityId, $accountId, int $timeStatus = 0, int $activityType = 0)
    {
        if ( !$activityId) return [];

        //活动阶段信息
        $stageData = (new DoctorActivityStageModel())->getActivityStageDetail($activityId);
        $stageData = json_decode(json_encode($stageData), TRUE);

        //获取阶段完成情况
        $stageId   = 0;             //当前阶段ID
        $recruit   = 0;             //招募用户数
        $consult   = 0;             //咨询数量
        $orders    = 0;             //带货数量
        $rewardRes = [];            //阶段奖励

        $stcData = [];
        if ($accountId) {
            $stcFields = ['activity_id as activityId', 'stage_id as stageId', 'recruit', 'consult', 'orders'];
            $where     = [
                'activity_id' => $activityId,
                'account_id'  => $accountId
            ];
            $stcData   = (new DoctorActivityStatisticsModel())->first($where, $stcFields);
            if ($stcData) {
                $stageId = $stcData->stageId;
                $recruit = $stcData->recruit;
                $consult = $stcData->consult;
                $orders  = $stcData->orders;
            }

            //阶段奖励
            $rewardFields = ['stage_id', 'status'];
            $rewardData   = (new DoctorActivityRewardModel())->search($where, [], NULL, $rewardFields);
            foreach ($rewardData as $reward) {
                $rewardRes[$reward->stage_id] = $reward->status;
            }
        }

        $activityTarget   = [];         //活动目标
        $targetArr        = [];         //活动目标
        $targetList       = $this->selfActivityTarget();
        $currentStageFlag = FALSE;
        $currentIndex     = -1;
        $isSingle         = $activityType == DoctorActivityModel::ACTIVITY_TYPE_SINGLE ? TRUE : FALSE;     //不叠加奖励
        foreach ($stageData as $key => &$stage) {
            if ( !$stage['goodsId']) continue;
            if ($stage['id'] == $stageId) $currentIndex = $key;

            $currentStage = 0;          //是否当前阶段
            $rewardStatus = 0;          //阶段奖励状态
            if ( !empty($rewardRes[$stage['id']])) $rewardStatus = $rewardRes[$stage['id']];



            //进行中的不叠加奖励活动，阶段奖励均为不可领取
            if ($timeStatus == 1 && $isSingle && $rewardStatus == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE) {
                $rewardStatus = DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_LOCK;
            }
            $stage['rewardStatus'] = $rewardStatus;

            //进行中 - 未领取的最小阶段
            if ($rewardStatus == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE && !$currentStageFlag) {
                $currentStage     = 1;
                $currentStageFlag = TRUE;
            }
            $stage['currentStage'] = $currentStage;

            foreach ($targetList as $target) {
                if ( !in_array($target['key'], $targetArr) && strpos($stage['stageRules'], $target['key']) !== FALSE) {
                    $targetArr[]      = $target['key'];
                    $activityTarget[] = [
                        'type'  => $target['key'],
                        'title' => $target['val'],
                        'value' => !empty($stcData->{$target['key']}) ? $stcData->{$target['key']} : 0
                    ];
                }
            }
        }
        //没有未领取阶段
        if ( !$currentStageFlag && $stageData) {
            $index = 0;
            if ($timeStatus == 1 && !empty($stageData[$currentIndex + 1])) {         //进行中 - 停留在冲刺阶段
                $index = $currentIndex + 1;
            }
            if ($timeStatus == 2 && !empty($stageData[$currentIndex])) {             //已结束 - 停留在当前阶段
                $index = $currentIndex;
            }
            $stageData[$index]['currentStage'] = 1;
        }

        return [
            'stageData'      => $stageData,
            'activityTarget' => $activityTarget,
            'recruitCount'   => $recruit,
            'consultCount'   => $consult,
            'orderCount'     => $orders
        ];
    }


    /**
     * 医生运营活动 - 领取奖励
     */
    public function doctorActivityReward(array $params)
    {
        DB::beginTransaction();
        try {
            if (empty($params['accountId'])) return ['code' => 410001, 'msg' => '用户信息传入失败'];
            if (empty($params['activityId'])) return ['code' => 410001, 'msg' => '活动ID传入失败'];
            if (empty($params['stageId'])) return ['code' => 410001, 'msg' => '活动阶段ID传入失败'];

            $nowTime = date('Y-m-d H:i:s');

            //check 医生
            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($params['accountId']);
            if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
                return ['code' => 410002, 'msg' => '不符合活动参与条件'];
            }

            //check 活动
            $activity = (new DoctorActivityModel())->first(['id' => $params['activityId']]);
            if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];
            if ($nowTime > $activity->last_time) {
                return ['code' => 410003, 'msg' => "领奖时间已过，不能领取啦"];
            }
            if (strtotime($activity->reward_start_time) > 0 && $activity->reward_start_time > $nowTime) {
                return ['code' => 410003, 'msg' => "还未到活动领奖时间哦"];
            }

            //check 阶段
            $stage = (new DoctorActivityStageModel())->first(['id' => $params['stageId']]);
            if ( !$stage) return ['code' => 410002, 'msg' => '未找到对应的活动阶段信息'];
            if ($stage->activity_id != $params['activityId']) return ['code' => 410002, 'msg' => '活动与当前阶段不匹配'];

            $rewardModel = new DoctorActivityRewardModel();
            if ($activity->rewarding_type == DoctorActivityModel::ACTIVITY_TYPE_SINGLE) {     //不叠加奖励，仅能领取最高阶段奖励
                if ($nowTime < $activity->end_time) return ['code' => 410003, 'msg' => "活动未结束，请耐心等待哦"];

//                $singleWhere = [
//                    'activity_id' => $params['activityId'],
//                    'account_id'  => $params['accountId'],
//                    'status'      => DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_RECEIVE
//                ];
//                if ($rewardModel->first($singleWhere)) return ['code' => 410002, 'msg' => '该活动奖品已领取，不可重复领取'];
            }

            //todo 对比阶段目标是否完成
            $stcWhere         = [
                'activity_id' => $params['activityId'],
                'account_id'  => $params['accountId'],
//                'stage_id'    => $params['stageId']
            ];
            $statistics       = (new DoctorActivityStatisticsModel())->first($stcWhere);
            $this->finishData = json_decode(json_encode($statistics), TRUE);
            $calculateRes     = $this->calculateStageTarget(json_decode($stage->stage_rules, TRUE));
            if ( !$calculateRes || $calculateRes['code'] != 200 || $calculateRes['res'] !== TRUE) {
                return ['code' => 410002, 'msg' => '您还未完成阶段目标'];
            }

            //check 阶段奖励
            $rewardWhere = [
                'activity_id' => $params['activityId'],
                'account_id'  => $params['accountId'],
                'stage_id'    => $params['stageId']
            ];
//            $reward      = $rewardModel->first($rewardWhere);
            $reward = $rewardModel->getRewardStageByAccount($params['accountId'], $params['activityId']);
            if ( !$reward) return ['code' => 410003, 'msg' => '您还未达到领奖条件'];
            if ($reward->stageId != $params['stageId']) return ['code' => 410003, 'msg' => '您只能领取最高阶段的奖品哦'];
            if ($reward->rewardStatus == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_RECEIVE) {
                return ['code' => 410003, 'msg' => '您的阶段奖品已领取，不可重复领取'];
            }
            if ($reward->rewardStatus == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_LOCK) {
                return ['code' => 410003, 'msg' => '您只能领取最高阶段的奖品哦'];
            }
            if ($reward->rewardStatus !== DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE) {
                return ['code' => 410003, 'msg' => '您还未达到领奖条件'];
            }
            if (strtotime($reward->rewardStartTime) > 0 && $reward->rewardStartTime > $nowTime) {
                return ['code' => 410003, 'msg' => "还未到活动领奖时间哦"];
            }

            //发放奖励 - check 奖品
            $storeGoods = (new AdventureStoreModel())->first(['id' => $reward->storeGoodsId]);
            if ( !$storeGoods) return ['code' => 410004, 'msg' => '无效奖品信息'];
            $wefParams    = [
                'accountId' => $params['accountId'],
                'storeId'   => $reward->storeGoodsId,
                'remark'    => "name=" . $activity->title . ";活动奖励"
            ];
            $wefRes       = (new AdventureWelfareService())->handel($wefParams);
            $promocard_id = 0;                              //用户优惠券标识
            if ( !$wefRes || $wefRes['code'] !== 200) {
                $wefMsg = !empty($wefRes['msg']) ? $wefRes['msg'] : '奖励领取失败';

                return ['code' => 410004, 'msg' => $wefMsg];
            } else {
                //有赞优惠券
                if ($storeGoods->type == AdventureStoreModel::ADVENTURE_STORE_YZCOUPON && !empty($wefRes['data']['promocard_id'])) {
                    $promocard_id = $wefRes['data']['promocard_id'];
                }
            }

            //更新奖励状态
            $rewardSet = [
                'status'             => DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_RECEIVE,
                'goods_promocard_id' => $promocard_id,
                'reward_time'        => $nowTime,
                'update_time'        => $nowTime
            ];
            if ( !$rewardModel->updateReward($rewardWhere, $rewardSet)) {
                return ['code' => 410004, 'msg' => '奖励领取失败，请稍后重试'];
            }
            if ($activity->rewarding_type == DoctorActivityModel::ACTIVITY_TYPE_SINGLE) {         //不叠加奖励, 其他阶段奖励不可再领取
                $singleWhere = [
                    ['activity_id', '=', $params['activityId']],
                    ['account_id', '=', $params['accountId']],
                    ['stage_id', '<>', $params['stageId']]
                ];
                $singleSet   = [
                    'status'      => DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_LOCK,     //锁定奖励
                    'update_time' => $nowTime
                ];
                $rewardModel->updateReward($singleWhere, $singleSet);
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 我的奖品列表
     */
    public function myRewardList($accountId)
    {
        if ( !$accountId) return ['code' => 410001, 'msg' => '用户信息获取失败'];

        $result     = [];
        $colArr     = [
            'all' => [
                'title' => '全部',
                'items' => []
            ]
        ];
        $rewardList = (new DoctorActivityRewardModel())->getRewardListByAccount($accountId);
        $yzService  = new YouZanService();

        foreach ($rewardList as &$reward) {
            $colTitle         = '';
            $isCoupon         = 0;              //是否优惠券
            $isUsed           = 0;              //使用状态 - 仅针对优惠券    0:未使用；1:已使用；2：已过期
            $couponExpireTime = '';             //优惠券过期时间
            $couponUsedTime   = '';             //优惠券使用时间
            switch ($reward->goodsType) {
                case AdventureStoreModel::ADVENTURE_STORE_BUGUHUA:                  //布谷花
                    $colTitle = '布谷花';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_YZCOUPON:                 //有赞优惠券
                    $colTitle = '实物奖品';
                    $isCoupon = 1;
                    //获取优惠券使用状态
                    if ($reward->goodsPromocardId) {
                        $couponDetail = $yzService->youzanUserumpPromocardGet($reward->goodsPromocardId);
                        $userCoupon   = json_decode($couponDetail, TRUE);
                        if ($userCoupon['code'] == 200 && !empty($userCoupon['data'])) {
                            if ($userCoupon['data']['is_used'] == 1) $isUsed = 1;        //已使用
                            if ($userCoupon['data']['is_invalid'] == 1) $isUsed = 2;     //已失效
                            if ($userCoupon['data']['expire_at'] > 0) {
                                $couponExpireTime = date('Y-m-d H:i:s', $userCoupon['data']['expire_at'] / 1000);
                            }
                            if ($userCoupon['data']['used_at'] > 0) {
                                $couponUsedTime = date('Y-m-d H:i:s', $userCoupon['data']['used_at'] / 1000);
                            }
                        }
                    }
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_BALANCE:                  //现金红包
                    $colTitle = '现金';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_OTCOUPON:                  //第三方优惠券
                    $colTitle = '第三方优惠券';
                    $isCoupon = 1;
                    //todo 获取优惠券使用状态
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_PRIVILEGE:                  //特权卡
                    $colTitle = '特权卡';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_CREDITS:                      //壹学分
                    $colTitle = '壹学分';
                    break;
            }
            $reward->isCoupon         = $isCoupon;                      //是否优惠券
            $reward->isUserd          = $isUsed;                        //优惠券使用状态
            $reward->couponExpireTime = $couponExpireTime;              //优惠券过期时间
            $reward->couponUsedTime   = $couponUsedTime;                //优惠券使用时间

            if ($colTitle) {
                $typeItem = !empty($colArr[$reward->goodsType]) ? $colArr[$reward->goodsType] : [];
                if ($typeItem) {
                    $typeItem['items'][] = $reward;
                } else {
                    $typeItem = [
                        'title' => $colTitle,
                        'items' => [$reward]
                    ];
                }
                $colArr[$reward->goodsType] = $typeItem;

                //全部
                $colArr['all']['items'][] = $reward;
            }
        }

        foreach ($colArr as $key => $row) {
            $item = [];
            if (count($row['items'])) {
                $item = [
                    'title' => $row['title'],
                    'type'  => $key,
                    'list'  => $row['items']
                ];
            }

            if ($item) $result[] = $item;
        }

        return ['code' => 200, 'data' => $result, 'msg' => ''];
    }


    /**
     * 获取活动分享内容
     */
    public function getActivityShareInfo(int $activityId)
    {
        if ( !$activityId) return ['code' => 510001, 'msg' => '活动ID传入失败'];

        $fields   = ['id', 'title', 'description as desc', 'share_thumbimg as imgUrl', 'detail_url as link'];
        $activity = (new DoctorActivityModel())->first(['id' => $activityId], $fields);
        if ( !$activity) return ['code' => 510002, 'msg' => '未找到对应的活动信息'];

        $appHost        = config('yly.officetmpapp.host') ?? '';          //APP host
        $appDetailRoute = config('app.doctorActivityAppDetailRoute') ?? '';          //APP 活动详情route
        $activity->link = $appHost . $appDetailRoute . '?id=' . $activityId;

        return ['code' => 200, 'data' => $activity, 'msg' => ''];
    }


    /**
     * 医生参与活动
     * @params hcpAccountId: 医生 accountId； targetType - 参与类型 recruit：招募,consult：咨询,orders：带货, sourceId:订单号/消费者ID
     *
     */
    public function doctorJoinActivity(array $params)
    {
        try {
            $hcpAccountId = !empty($params['hcpAccountId']) ? $params['hcpAccountId'] : '';     //医生 accountId
            $targetType   = !empty($params['targetType']) ? $params['targetType'] : '';         //参与活动形式
            $sourceId     = !empty($params['sourceId']) ? $params['sourceId'] : '';             //订单号/消费者ID

            if ( !$hcpAccountId) return ['code' => 410001, 'msg' => 'HCP 传入失败'];
            if ( !$targetType) return ['code' => 410001, 'msg' => '目标类型传入失败'];
            if ( !$sourceId) return ['code' => 410001, 'msg' => '订单/消费者ID传入失败'];

            //check 医生
            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($hcpAccountId);
            if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
                return ['code' => 410002, 'msg' => '您还未审核认证，不能领取该奖励'];
            }

            $nowDate       = date('Y-m-d H:i:s');
            $activityWhere = [
                ['is_show', '=', DoctorActivityModel::ACTIVITY_SHOW_ON],
                ['start_time', '<=', $nowDate],
                ['end_time', '>=', $nowDate]
            ];
            $activityList  = (new DoctorActivityModel())->search($activityWhere, [], '', ['id']);
            foreach ($activityList as $activity) {
                //记录参与信息
                $params['activityId']  = $activity->id;
                $params['docRealName'] = $middleDocInfo['realName'];
                $res                   = $this->addActivityRecord($params);
                if ( !$res || $res['code'] != 200) {
                    Log::info('doctorJoinActivity', ['params' => $params, 'result' => $res]);
                }
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 用户参与活动记录
     */
    public function addActivityRecord(array $params)
    {
        DB::beginTransaction();
        try {
            $hcpAccountId = !empty($params['hcpAccountId']) ? $params['hcpAccountId'] : '';     //医生 accountId
            $targetType   = !empty($params['targetType']) ? $params['targetType'] : '';         //参与活动形式
            $sourceId     = !empty($params['sourceId']) ? $params['sourceId'] : '';             //订单号/消费者ID
            $activityId   = !empty($params['activityId']) ? $params['activityId'] : 0;          //活动ID
            $num          = !empty($params['num']) ? $params['num'] : 1;                        //数量

            if ( !$hcpAccountId) return ['code' => 410001, 'msg' => 'HCP 传入失败'];
            if ( !$activityId) return ['code' => 410001, 'msg' => '活动ID传入失败'];

            $recruitCount = 0;              //招募数量
            $consultCount = 0;              //咨询数量
            $ordersCount  = 0;              //带货数量

            switch ($targetType) {
                case DoctorActivityStageModel::ACTIVITY_TARGET_RECRUIT:                             //招募
                    $recruitCount = $num;
                    break;
                case DoctorActivityStageModel::ACTIVITY_TARGET_CONSULT:                             //咨询
                    $consultCount = $num;
                    break;
                case DoctorActivityStageModel::ACTIVITY_TARGET_ORDERS:                              //带货
                    $ordersCount = $num;
                    break;
            }
            if ( !$recruitCount && !$consultCount && !$ordersCount) return ['code' => 410001, 'msg' => '目标类型传入失败'];

            $nowDate = date('Y-m-d H:i:s');

            //check 参与记录
            $logModel = new DoctorActivityIncentiveLogsModel();
            if ($sourceId) {
                $logWhere = [
                    'account_id'  => $hcpAccountId,
                    'activity_id' => $activityId,
                    'type'        => $targetType,
                    'dataset'     => $sourceId
                ];
                if ($logModel->first($logWhere)) return ['code' => 410001, 'msg' => '您已参与过该活动了'];
            }

            //check 活动【上架、正在进行的活动】
            $activityWhere = [
                ['id', '=' => $activityId],
                ['is_show', '=', DoctorActivityModel::ACTIVITY_SHOW_ON],
                ['start_time', '<=', $nowDate],
                ['end_time', '>=', $nowDate]
            ];
            $activity      = (new DoctorActivityModel())->first($activityWhere);
            if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

            //活动完成情况
            $stcModel    = new DoctorActivityStatisticsModel();
            $finishStage = [];          //当前完成阶段
            $stcWhere    = [
                'activity_id' => $activityId,
                'account_id'  => $hcpAccountId
            ];
            $stcData     = $stcModel->first($stcWhere);
            $stcData     = json_decode(json_encode($stcData), TRUE);
            $insertData  = [];
            $updateData  = [];
            if ( !$stcData) {
                $insertData = [
                    'activity_id' => $activityId,
                    'account_id'  => $hcpAccountId,
                    $targetType   => 1,
                ];
            } else {
                $updateData   = [
                    $targetType   => $stcData[$targetType] + 1,
                    'update_time' => $nowDate
                ];
                $recruitCount += $stcData['recruit'];
                $consultCount += $stcData['consult'];
                $ordersCount  += $stcData['orders'];
            }

            //获取活动阶段
            $stageOrder       = ['column' => 'sort', 'direction' => 'asc'];
            $stageList        = (new DoctorActivityStageModel())->search(['activity_id' => $activityId], [], $stageOrder);
            $this->finishData = [
                'recruit' => $recruitCount,
                'consult' => $consultCount,
                'orders'  => $ordersCount
            ];

            foreach ($stageList as $stage) {
                //判断是否达到阶段目标
                $finishRes = $this->calculateStageTarget(json_decode($stage->stage_rules, TRUE));
                if ($finishRes && $finishRes['code'] == 200) {
                    if ( !$finishRes['res']) break;                                 //阶段未完成，则跳出，不check下一阶段
                    if ($finishRes['res'] == TRUE) $finishStage = $stage;           //阶段完成
                }
            }

            //更新活动完成情况
            $isFinish = FALSE;
            if ($insertData) {                              //新增
                $insertData['stage_id'] = $finishStage ? $finishStage->id : 0;
                $stcModel->addDataGetId($insertData);

                if ($finishStage) $isFinish = TRUE;                             //完成阶段目标
            }
            if ($updateData) {                              //更新
                if ($finishStage && $stcData['stage_id'] != $finishStage->id) {       //完成阶段目标
                    $isFinish = TRUE;

                    $updateData['stage_id'] = $finishStage->id;
                }
                $stcModel->updateStatistics($stcWhere, $updateData);
            }

            if ($isFinish) {            //完成阶段目标
                if ( !$this->finishActivityStage($params, $finishStage, $activity->rewarding_type)) {
                    return ['code' => 410004, 'msg' => '阶段奖励发放失败'];
                }
            }

            //todo 记录日志
            $log = [
                'activity_id' => $activityId,
                'account_id'  => $hcpAccountId,
                'type'        => $targetType,
                'dataset'     => $sourceId
            ];
            $logModel->addDataGetId($log);

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 完成活动阶段目标
     */
    private function finishActivityStage(array $params, $stage = [], int $activityType, int $stageId = 0)
    {
        $hcpAccountId = !empty($params['hcpAccountId']) ? $params['hcpAccountId'] : '';     //医生 accountId
        $activityId   = !empty($params['activityId']) ? $params['activityId'] : 0;          //活动ID
        $docRealName  = !empty($params['docRealName']) ? $params['docRealName'] : '';      //医生名称

        if ( !$hcpAccountId || ( !$stageId && !$stage)) return FALSE;

        if ( !$stage) $stage = (new DoctorActivityStageModel())->first(['id' => $stageId]);

        if ( !$stage) return FALSE;
        $stage = json_decode(json_encode($stage), TRUE);
        if ( !empty($stage['push_title']) && !empty($stage['push_msg'])) {                  //已配置推送内容 - push 阶段完成推送
            $doctorName       = '{doctorName}';
            $pushLink         = config('app.doctorActivityPushLink') ?? '';
            $pushTemplateCode = config('app.doctorActivityPushTemplateCode') ?? '';
            $title            = $stage['push_title'];
            $content          = $stage['push_msg'];
            if (strpos($title, $doctorName) !== FALSE) $title = str_replace($doctorName, $docRealName, $title);
            if (strpos($content, $doctorName) !== FALSE) $content = str_replace($doctorName, $docRealName, $content);
            $pushData = [
                'accountId' => $hcpAccountId,
                'link'      => $pushLink ? $pushLink . '?id=' . $activityId : '',
                'realName'  => $docRealName,
                'content'   => $content,
                'title'     => $title
            ];
            (new MiddleService())->pushJiguangMsg($pushData, $pushTemplateCode, 'doctor');
        }

        //记录阶段奖励
        $rewardModel = new DoctorActivityRewardModel();
        $rewardData  = [
            'activity_id' => $activityId,
            'account_id'  => $hcpAccountId,
            'stage_id'    => $stage['id']
        ];
        if ( !$rewardModel->first($rewardData)) {
            $rewardData['store_goods_id'] = $stage['store_goods_id'];
            if ( !empty($stage['reward_start_days']) && $stage['reward_start_days'] > 0) {             //计算开始领奖时间
                $rewardData['reward_start_time'] = date('Y-m-d h:i:s', time() + $stage['reward_start_days'] * 24 * 3600);
            }
            $rewardData['status'] = DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE;

            $rewardModel->addDataGetId($rewardData);            //添加奖励阶段

            if ($activityType == DoctorActivityModel::ACTIVITY_TYPE_SINGLE) {            //不叠加奖励 - 其他完成阶段锁定
                $singleWhere = [
                    ['activity_id', '=', $activityId],
                    ['account_id', '=', $hcpAccountId],
                    ['stage_id', '<>', $stage['id']],
                    ['status', '=', DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE]
                ];
                $singleSet   = [
                    'status'      => DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_LOCK,     //锁定奖励
                    'update_time' => date('Y-m-d H:i:s')
                ];
                $rewardModel->updateReward($singleWhere, $singleSet);
            }
        }

        return TRUE;
    }

}
