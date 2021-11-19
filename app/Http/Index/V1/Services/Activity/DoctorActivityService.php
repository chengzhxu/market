<?php

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Activity\AdventureModel;
use App\Http\Index\V1\Models\Activity\AdventureStoreModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityRewardModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityStageModel;
use App\Http\Index\V1\Models\Activity\DoctorActivityStatisticsModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use phpDocumentor\Reflection\Types\False_;

class DoctorActivityService
{

    /**
     * 获取医生运营活动列表
     */
    public function getDoctorActivityList(array $params): array
    {
        try {
            $where = [];
            if ( !empty($params['title'])) $where[] = ['title', 'like', $params['title']];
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
                'rewarding_type as rewardingType', 'start_time as startTime', 'end_time as endTime',
                'last_time as lastTime', 'is_show as isShow', 'create_time as createTime', 'update_time as updateTime'
            ];

            [$list, $counts] = (new DoctorActivityModel())->getActivityList($where, $fields, $page, $pageSize);
            $activityIdArr      = array_column($list, 'id');
            $activityJoinCounts = (new DoctorActivityStatisticsModel())->getDoctorActivityJoinCount($activityIdArr);

            foreach ($list as &$row) {
                $row->rewardingTypeName = $this->selfActivityTypes($row->rewardingType);
                $row->showStatusName    = $this->selfActivityShowStatus($row->isShow);
                $row->timeStatusName    = $this->selfActivityTimeStatus($row->startTime, $row->endTime);
                $row->joinNums          = !empty($activityJoinCounts[$row->id]) ? $activityJoinCounts[$row->id] : 0; // 参与人数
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

            $stageData = !empty($params['stageData']) ? $params['stageData'] : [];
            $stageMsg  = $this->createActivityStage($stageData, $id);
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
            'last_time as lastTime', 'is_show as isShow', 'detail_url as detailUrl', 'header_files as headerFiles',
            'foot_files as footFiles', 'pic_img as picImg', 'myreward_img as myrewardImg', 'receive_img as receiveImg',
            'rules_img as rulesImg', 'create_time as createTime', 'update_time as updateTime'
        ];
        $activity = (new DoctorActivityModel())->first(['id' => $id], $fields);
        if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

        $activity->rewardingTypeName = $this->selfActivityTypes($activity->rewardingType);
        $activity->showStatusName    = $this->selfActivityShowStatus($activity->isShow);

        //获取活动阶段及奖品信息
        $activity->stageData = (new DoctorActivityStageModel())->getActivityStageDetail($id);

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
            if (empty($params['id'])) return ['code' => 410001, 'msg' => '获取ID传入失败'];

            $model    = new DoctorActivityModel();
            $activity = $model->first(['id' => $params['id']]);
            if ( !$activity) return ['code' => 410002, 'msg' => '未获取到对应的活动信息'];
            $nowDate = date('Y-m-d H:i:s');

            if ($activity->start_time <= $nowDate) return ['code' => 410003, 'msg' => '活动进行中或已结束，不允许修改'];

            $validateMsg = $this->validateDoctorActivity($params);
            if ($validateMsg) return ['code' => 410001, 'msg' => $validateMsg];

            $data                = $this->doctorActivityToEntity($params);
            $data['update_time'] = $nowDate;
            if ( !$model->updateData(['id' => $params['id']], $data)) return ['code' => 410004, 'msg' => '活动更新失败'];
            //todo 删除活动阶段信息
            (new DoctorActivityStageModel())->delStage(['activity_id' => $params['id']]);
            $stageMsg = $this->createActivityStage($params['stageData'], $params['id']);
            if ($stageMsg) return ['code' => 410005, 'msg' => $stageMsg];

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
        if ( !$model->updateData($where, $set)) return ['code' => 410003, 'msg' => '操作失败，请联系管理员'];

        return ['code' => 200, 'msg' => ''];
    }


    private function validateDoctorActivity(array $data)
    {
        if (empty($data['title'])) return '活动标题不能为空';
        if (empty($data['remark'])) return '活动备注不能为空';
        if (empty($data['description'])) return '活动描述不能为空';
        if (empty($data['shareThumbImg'])) return '活动分享图片不能为空';
        if (empty($data['rulesText'])) return '活动规则不能为空';
        if (empty($data['startTime'])) return '活动开始时间不能为空';
        if (empty($data['endTime'])) return '活动结束时间不能为空';
        if (strtotime($data['startTime']) >= strtotime($data['endTime'])) return '活动开始时间必须在结束时间之前';
        if (empty($data['lastTime'])) return '活动最后领奖时间不能为空';
        if (strtotime($data['endTime']) >= strtotime($data['lastTime'])) return '活动领奖时间必须在结束时间之后';
        if (empty($data['picImg'])) return '活动背景图不能为空';

        return '';
    }

    private function doctorActivityToEntity(array $params)
    {
        $data = [
            'title'          => $params['title'],
            'remark'         => $params['remark'],
            'description'    => $params['description'],
            'share_thumbimg' => $params['shareThumbImg'],
            'rules_text'     => $params['rulesText'],
            'rewarding_type' => $params['rewardingType'],
            'manager_name'   => !empty($params['managerName']) ? $params['managerName'] : '',
            'manager_id'     => !empty($params['managerId']) ? $params['managerId'] : 0,
            'start_time'     => $params['startTime'],
            'end_time'       => $params['endTime'],
            'last_time'      => $params['lastTime'],
            'detail_url'     => $params['detailUrl'],
            'pic_img'        => $params['picImg'],
        ];

        !empty($params['isShow']) && $data['is_show'] = $params['isShow'];
        !empty($params['headerFiles']) && $data['header_files'] = json_encode($params['headerFiles'], JSON_UNESCAPED_UNICODE);
        !empty($params['footFiles']) && $data['foot_files'] = json_encode($params['footFiles'], JSON_UNESCAPED_UNICODE);
        !empty($params['myrewardImg']) && $data['myreward_img'] = $params['myrewardImg'];
        !empty($params['receiveImg']) && $data['receive_img'] = $params['receiveImg'];
        !empty($params['rulesImg']) && $data['rules_img'] = $params['rulesImg'];

        return $data;
    }


    /**
     * 创建医生运营活动阶段
     */
    private function createActivityStage(array $stageData, int $activityId)
    {
        if ( !$stageData) return '阶段目标不能为空';
        if ( !$activityId) return '未指定活动主体';

        $stageModel = new DoctorActivityStageModel();

        foreach ($stageData as $key => $stage) {
            $step = $key + 1;
            if (empty($stage['stageTitle'])) return '活动第【' . $step . '】阶段标题为空';
            if (empty($stage['stageDesc'])) return '活动第【' . $step . '】阶段描述为空';
            if (empty($stage['stageRules'])) return '活动第【' . $step . '】阶段规则为空';
            if (empty($stage['goodsId'])) return '活动第【' . $step . '】阶段奖品为空';

            $stage = [
                'activity_id'    => $activityId,
                'stage_title'    => $stage['stageTitle'],
                'stage_desc'     => $stage['stageDesc'],
                'stage_rules'    => $stage['stageRules'],
                'sort'           => !empty($stage['sort']) ? $stage['sort'] : $step,
                'store_goods_id' => $stage['goodsId'],
                'push_title'     => !empty($stage['pushTitle']) ? $stage['pushTitle'] : '',
                'push_msg'       => !empty($stage['pushMsg']) ? $stage['pushMsg'] : ''
            ];
            //todo 创建活动阶段
            if ( !$stageModel->addDataGetId($stage)) return '活动第【' . $step . '】阶段创建失败';;
        }

        return '';
    }

    public function selfEnumList()
    {
        return [
            'typeList'       => $this->selfActivityTypes(0),
            'showStatusList' => $this->selfActivityShowStatus(0),
            'goodsTypeList'  => (new AdventureService())->selfStoreTypeList()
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

            $fields   = [
                'id as activityId', 'title', 'remark', 'description', 'share_thumbimg as shareThumbImg',
                'rewarding_type as rewardingType', 'start_time as startTime', 'end_time as endTime',
                'last_time as lastTime', 'detail_url as detailUrl', 'header_files as headerFiles',
                'foot_files as footFiles', 'pic_img as picImg', 'myreward_img as myrewardImg',
                'receive_img as receiveImg', 'rules_img as rulesImg'
            ];
            $where    = [
                'id'      => $params['activityId'],
                'is_show' => DoctorActivityModel::ACTIVITY_SHOW_ON
            ];
            $activity = (new DoctorActivityModel())->first($where, $fields);        //活动信息（必须是上架的）
            if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

            $result = ['activity' => $activity];
            $result = array_merge($result, $this->getDoctorActivityStageByAccount($params['activityId'], $params['accountId']));

            return ['code' => 200, 'data' => $result, 'msg' => ''];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
    }


    /**
     * 获取医生运营活动用户阶段信息
     */
    private function getDoctorActivityStageByAccount(int $activityId, $accountId)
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

        foreach ($stageData as &$stage) {
            $currentStage = 0;          //是否当前阶段
            if ($stage['id'] == $stageId) $currentStage = 1;
            $stage['currentStage'] = $currentStage;

            //阶段奖励状态
            $rewardStatus = 0;
            if ( !empty($rewardRes[$stage['id']])) $rewardStatus = $rewardRes[$stage['id']];
            $stage['rewardStatus'] = $rewardStatus;
        }

        return [
            'stageData'    => $stageData,
            'recruitCount' => $recruit,
            'consultCount' => $consult,
            'orderCount'   => $orders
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

            //check 医生
            $middleDocInfo = (new MiddleService())->getMiddleDocInfo($params['accountId']);
            if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
                return ['code' => 410002, 'msg' => '您还未审核认证，不能领取该奖励'];
            }

            //check 活动
            $activity = (new DoctorActivityModel())->first(['id' => $params['activityId']]);
            if ( !$activity) return ['code' => 410002, 'msg' => '未找到对应的活动信息'];

            //check 阶段
            $stage = (new DoctorActivityStageModel())->first(['id' => $params['stageId']]);
            if ( !$stage) return ['code' => 410002, 'msg' => '未找到对应的活动阶段信息'];
            if ($stage->activity_id != $params['activityId']) return ['code' => 410002, 'msg' => '活动与当前阶段不匹配'];

            //todo 对比阶段目标是否完成
            $stcWhere = [
                'activity_id' => $params['activityId'],
                'account_id'  => $params['accountId'],
                'stage_id'    => $params['stageId']
            ];
//            $statistics = (new DoctorActivityStatisticsModel())->first($stcWhere);

            //check 阶段奖励
            $rewardModel = new DoctorActivityRewardModel();
            $rewardWhere = [
                'activity_id' => $params['activityId'],
                'account_id'  => $params['accountId'],
                'stage_id'    => $params['stageId']
            ];
            $reward      = $rewardModel->first($rewardWhere);
            if ( !$reward) return ['code' => 410003, 'msg' => '您还未达到领奖条件'];
            if ($reward->status == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_RECEIVE) {
                return ['code' => 410003, 'msg' => '您的阶段奖品已领取，不可重复领取'];
            }
            if ($reward->status == DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_LOCK) {
                return ['code' => 410003, 'msg' => '您的活动奖品已领取，不可重复领取'];
            }
            if ($reward->status !== DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_UNRECEIVE) {
                return ['code' => 410003, 'msg' => '您还未达到领奖条件'];
            }

            //发放奖励
            $wefParams = [
                'accountId' => $params['accountId'],
                'storeId'   => $reward->store_goods_id
            ];
            $wefRes    = (new AdventureWelfareService())->handel($wefParams);
            if ( !$wefRes || $wefRes['code'] !== 200) {
                return ['code' => 410004, 'msg' => '奖励领取失败'];
            }

            //更新奖励状态
            $nowTime   = date('Y-m-d H:i:s');
            $rewardSet = [
                'status'      => DoctorActivityRewardModel::ACTIVITY_REWARD_STATUS_RECEIVE,
                'reward_time' => $nowTime,
                'update_time' => $nowTime
            ];
            if ( !$rewardModel->updateReward($rewardWhere, $rewardSet)) {
                return ['code' => 410004, 'msg' => '奖励领取失败，请稍后重试'];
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

        foreach ($rewardList as &$reward) {
            $colTitle = '';
            $isUse    = 0;              //使用状态 - 仅针对优惠券
            switch ($reward->goodsType) {
                case AdventureStoreModel::ADVENTURE_STORE_BUGUHUA:                  //布谷花
                    $colTitle = '布谷花';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_YZCOUPON:                 //有赞优惠券
                    $colTitle = '实物奖品';
                    //todo 获取优惠券使用状态
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_BALANCE:                  //现金红包
                    $colTitle = '现金';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_OTCOUPON:                  //第三方优惠券
                    $colTitle = '第三方优惠券';
                    //todo 获取优惠券使用状态
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_PRIVILEGE:                  //特权卡
                    $colTitle = '特权卡';
                    break;
                case AdventureStoreModel::ADVENTURE_STORE_CREDITS:                      //壹学分
                    $colTitle = '壹学分';
                    break;
            }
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
                $colArr[AdventureStoreModel::ADVENTURE_STORE_CREDITS] = $typeItem;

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

}
