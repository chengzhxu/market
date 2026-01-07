<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  sfeUsersService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 17:29
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\SFE;

use App\Http\Index\V1\Models\SFE\TeamModel;
use App\Http\Index\V1\Models\SFE\TeamSettingModel;
use App\Http\Index\V1\Models\SFE\UsersModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TeamService
{
    private $model;

    public function __construct(TeamModel $model)
    {
        $this->model = $model;
    }


    /**
     * 获取团队列表
     * @param array $params
     *
     * @return array
     */
    public function getTeamList($params = [])
    {
        $where = [
            ['t.team_altitude', '>', 0]
        ];

        !empty($params['teamName']) && $where[] = ['t.team_name', 'like', '%' . $params['teamName'] . '%'];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        [$result, $counts] = $this->model->getTeamList($where, $page, $pageSize);

        if ( !empty($result)) {
            $userModel = new UsersModel();
            foreach ($result as $v) {
                $v->usersNum = $userModel->count(['team_id' => $v->id]);
            }
        }

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
    }

    private function transTeamSetting($teamSetting = [])
    {
        $teamSetting = json_decode(json_encode($teamSetting), TRUE);

        if ($teamSetting) {
            $rewardSetting = new \stdClass();
            if (isset($teamSetting['rewardSetting']) && !empty($teamSetting['rewardSetting'])) {
                $rewardSet     = [];
                $rewardSetting = array_values(json_decode($teamSetting['rewardSetting'], TRUE));
                $i             = 1;
                foreach ($rewardSetting as $val) {
                    $rewardSet[$i] = intval($val);
                    $i++;
                }

                $rewardSetting = $rewardSet ? $rewardSet : json_encode((object)NULL);
            }
            $teamSetting['rewardSetting'] = $rewardSetting;

            $teamSetting['teamAltitude'] = isset($teamSetting['teamAltitude']) ? intval($teamSetting['teamAltitude']) : 0;
        }

        return $teamSetting;
    }


    /**
     * 保存团队信息
     * @param array $params
     *
     * @return array
     */
    public function saveTeam($params = [])
    {
        DB::beginTransaction();
        try {
            $teamInfo = [
                'description'  => $params['description'] ?? '',
                'announcement' => $params['announcement'] ?? ''
            ];

            !empty($params['teamName']) && $teamInfo['team_name'] = $params['teamName'];

            if ( !empty($params['managerId'])) {
                $manager = (new UsersModel())->findUserById($params['managerId']);
                if ( !$manager) return ['code' => 310018, 'msg' => '管理员信息获取失败'];
                if ($manager->team_id != $params['teamId']) return ['code' => 310019, 'msg' => '管理员不是当前团队成员'];
                $teamInfo['manager_id'] = $params['managerId'];
            }

            $rewardSetting = [];    //分佣配置
            if (isset($params['rewardSetting'])) {
                if ( !is_array($params['rewardSetting'])) return ['code' => 310012, 'msg' => '分佣设置格式错误'];
                if (array_sum($params['rewardSetting']) != 100) return ['code' => 310013, 'msg' => '分佣设置比例错误'];

                $i = 1;
                foreach ($params['rewardSetting'] as $rs) {
                    $rewardSetting[$i] = $rs;
                    $i++;
                }
            }

            if (isset($params['teamAltitude']) && isset($params['rewardSetting']) &&
                $params['teamAltitude'] != count($params['rewardSetting'])) {
                return ['code' => 310011, 'msg' => '分佣设置和层级不匹配'];
            }

            $this->model->updateTeam($teamInfo, ['id' => $params['teamId']]);
            $settingModel = new TeamSettingModel();

            $filter = [
                'team_id'     => $params['teamId'],
                'reward_type' => $params['rewardType'],
            ];

            $item = $settingModel->first($filter);

            if ( !empty($item)) {      // 编辑

                $teamSetting = [
                    'team_id'        => $params['teamId'],
                    'reward_setting' => $rewardSetting ? json_encode($rewardSetting) : json_encode((object)NULL),
                    'reward_type'    => $params['rewardType']
                ];

                $settingRes = $settingModel->updateTeamSetting($teamSetting, ['id' => $item->id]);

            } else {

                $teamSetting = [
                    'team_id'        => $params['teamId'],
                    'reward_setting' => $rewardSetting ? json_encode($rewardSetting) : json_encode((object)NULL),
                    'reward_type'    => $params['rewardType']
                ];

                $settingRes = $settingModel->addTeamSetting($teamSetting);
            }

            if ( !$settingRes) return ['code' => 310002, 'msg' => '操作失败'];
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        DB::commit();

        return ['code' => 200, 'msg' => 'success'];
    }


    /**
     * 获取指定 TEAM 信息
     * @param int $teamId
     *
     * @return array
     */
    public function findTeamById($teamId = 0)
    {
        if ( !$teamId) return [];

        $data = $this->transTeamSetting($this->model->getTeamInfo($teamId));

        return $data;
    }

    /**
     * 设定Team管理者
     * @param int $teamId
     * @param int $managerId
     * @return array
     */
    public function setTeamManager($teamId = 0, $managerId = 0)
    {
        if ( !$teamId || !$managerId) return ['code' => 310131, 'msg' => '参数传入失败'];

        try {
            $user = (new UsersModel())->findUserById($managerId);
            if ( !$user) return ['code' => 310132, 'msg' => '未找到对应的用户信息'];
            if ( !$user->is_enable) return ['code' => 310133, 'msg' => '用户未启用，请联系管理员'];
            if ($user->team_id != $teamId) return ['code' => 310134, 'msg' => '该用户不属于当前团队'];

            $team = $this->model->findTeamById($teamId);
            if ( !$team) return ['code' => 310135, 'msg' => '未找到对应的团队信息'];
            if ($team->manager_id != $managerId) {
                $where = [
                    ['manager_id', '=', $managerId],
                    ['id', '!=', $teamId]
                ];
                if ($this->model->fetchRow($where)) return ['code' => 310136, 'msg' => '用户所属团队异常，请联系管理员'];

                if ( !$this->model->updateTeam(['manager_id' => $managerId], ['id' => $teamId])) {
                    return ['code' => 310137, 'msg' => '操作失败！'];
                }
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 获取指定用户的团队信息
     * @param int $userId
     *
     * @return array
     */
    public function getTeamByUser($userId = 0)
    {
        if ( !$userId) return [];

        $user = (new UsersModel())->findUserById($userId);
        if ( !$user || !$user->team_id) return [];

        return $this->transTeamSetting($this->model->getTeamInfo($user->team_id));
    }

    /**
     * 获取指定 Account 所属的团队信息
     * @param int $userId
     *
     * @return array
     */
    public function findTeamByAccount($userId = 0)
    {
        if ( !$userId) return [];

        $userModel = new UsersModel();

        $user = $userModel->first(['id' => $userId]);
        if ( !$user || !$user->team_id) return [];

        $team = $this->transTeamSetting($this->model->getTeamInfo($user->team_id));

        if ( !$team) return [];

        $team['totalNums'] = $userModel->getUserCounts(['team_id' => $user->team_id]);     //团队数量

        return $team;
    }

    public function getTeamRetinue(array $params)
    {
        if ( !isset($params['parentId']) || empty($params['userId'])) {
            return [];
        }

        $user = (new UsersModel())->first(['id' => $params['userId']]);

        $teamTree = $this->getTeamTree($user->team_id, $params['parentId']);

        return $teamTree;
    }

    /**
     * 销售设置团队佣金
     * @param int $userId
     * @param array $params
     *
     * @return array
     */
    public function setTeamReward($userId = 0, $params = [])
    {
        try {
            if ( !$userId) return ['code' => 320010, 'msg' => '用户AccountId传入失败'];
            if ( !isset($params['teamId'])) return ['code' => 320011, 'msg' => '团队Id传入失败'];
            if ( !isset($params['rewardSetting'])) return ['code' => 320011, 'msg' => '佣金配置传入失败'];

            $user = (new UsersModel())->first(['id' => $userId]);
            if ( !$user) return ['code' => 320012, 'msg' => '用户获取失败'];
            if (intval($user->team_id) !== $params['teamId']) return ['code' => 320012, 'msg' => '用户与团队不匹配'];

            $team = json_decode(json_encode($this->model->getTeamInfo($params['teamId'])), TRUE);
            if ( !$team) return ['code' => 320013, 'msg' => '团队获取失败'];

            if ($team['managerId'] !== $user->id) return ['code' => 320014, 'msg' => '只有团队管理员可执行此操作'];

            $data = [
                'teamId'        => $params['teamId'],
                'rewardSetting' => $params['rewardSetting'],
                'rewardType'    => $params['rewardType'],
                'description'   => $team['description'],
                'announcement'  => $team['announcement']
            ];

            return $this->saveTeam($data);

        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    public function getTeamRewardSetting($params)
    {
        if (empty($params['rewardType']) || empty($params['userId'])) {
            return [];
        }

        $user     = (new UsersModel())->first(['id' => $params['userId']]);
        $itemInfo = (new TeamModel())->first(['id' => $user->team_id]);
        $setting  = (new TeamSettingModel())->first(
            ['team_id' => $user->team_id, 'reward_type' => $params['rewardType']],
            ['reward_setting', 'reward_type']
        );

        if ( !empty($itemInfo)) {
            $itemInfo->reward_type    = $params['rewardType'];
            $itemInfo->reward_setting = empty($setting) ? [] : json_decode($setting->reward_setting);
            $itemInfo->is_manager     = $params['userId'] == $itemInfo->manager_id ? 1 : 0;     //是否管理员
        }

        return $itemInfo;
    }

    /**
     * 获取团队选择列表
     * @param string $teamName
     *
     * @return array
     */
    public function getTeamSelect($teamName = '')
    {
        $where = [];
        if ($teamName) $where[] = ['team_name', 'like', '%' . $teamName . '%'];

        $fields = ['id as teamId', 'team_name as teamName'];

        return $this->model->fetchRows($where, $fields);
    }

    /**
     * 获取团队信息（树结构）
     * @param int $teamId
     * @param int $parentId
     *
     * @return array
     */
    public function getTeamTree($teamId = 0, $parentId = 0)
    {
        if ( !$teamId) return [];

        $fields = [
            'id', 'mobile', 'head_img as headImg', 'real_name as realName', 'title',
            'join_team_time as joinTeamTime', 'parent_id as parentId', 'create_time as createTime'
        ];
        $users  = (new UsersModel())->search(['team_id' => $teamId], [], 'parent_id', $fields);
        $users  = json_decode(json_encode($users), TRUE);

        return $this->transTeamTree($users, $parentId, 0);
    }

    private function transTeamTree($userList = [], $pid = 0, $level = 0)
    {
        $result = [];

        if ($userList) {
            $level++;

            foreach ($userList as $key => $user) {
                if ($user['parentId'] == $pid) {
                    $user['level']      = $level;
                    $children           = $this->transTeamTree($userList, $user['id'], $level);
                    $user['childCount'] = count($children);
                    $user['children']   = $children;
                    $result[]           = $user;
                    unset($userList[$key]);
                }
            }
        }

        return $result;
    }
}
