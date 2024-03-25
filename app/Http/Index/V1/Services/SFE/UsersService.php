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

use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\SFE\RoleModel;
use App\Http\Index\V1\Models\SFE\TeamModel;
use App\Http\Index\V1\Services\Activity\ImageHelperService;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Models\SFE\QywecahatModel;
use App\Http\Index\V1\Services\QyWechat\InsiderService;
use Illuminate\Support\Facades\Redis;

class UsersService extends BaseService
{
    private $model;

    public function __construct()
    {
        $this->model = new UsersModel();
    }

    public function getUserItem(array $filter)
    {
        if (empty($filter)) {
            return NULL;
        }

        return $this->model->first($filter, ['account_id as accountId', 'id', 'mobile']);
    }

    /**
     * 获取用户列表
     * @param array $params
     *
     * @return array
     */
    public function getUsersList($params = [])
    {
        $where = [];

        !empty($params['mobile']) && $where[] = ['u.mobile', 'like', '%' . $params['mobile'] . '%'];
        !empty($params['realName']) && $where[] = ['u.real_name', 'like', '%' . $params['realName'] . '%'];
        !empty($params['isEnable']) && $where[] = ['u.is_enable', '=', $params['isEnable']];
        !empty($params['roleTitle']) && $where[] = ['u.role_id', '=', $params['roleTitle']];
        !empty($params['accountId']) && $where[] = ['u.account_id', '=', $params['accountId']];
        !empty($params['recruitCode']) && $where[] = ['u.recruit_code', '=', $params['recruitCode']];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        [$result, $counts] = $this->model->getUsersList($where, $page, $pageSize);

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
    }


    /**
     * 保存用户信息
     * @param array $params
     *
     * @return array
     */
    public function saveUser($params = [])
    {
        DB::beginTransaction();
        try {
            $data = [
                'mobile'            => $params['mobile'],
                'real_name'         => $params['realName'],
                'title'             => $params['title'] ?? '',
                'head_img'          => $params['headImg'] ?? '',
                'role_id'           => $params['roleId'],
                'parent_id'         => $params['parentId'] ?? 0,
                'qrcode_url'        => $params['qrcodeUrl'] ?? '',
                'team_id'           => $params['teamId'] ?? 0,
                'permissions_level' => $params['permissionsLevel'] ?? 1,
                'is_enable'         => $params['isEnable'] ?? 1,
                'is_show_reward'    => $params['isShowReward'] ?? 1,
                'introducer_id'     => $params['introducerId'] ?? 0
            ];

            $id = isset($params['id']) ? intval($params['id']) : 0;

            if (isset($params['parentId']) && $params['parentId'] > 0) {    //检查上级用户及角色
                if ($id == intval($params['parentId'])) return ['code' => 310020, 'msg' => '上级不能为自己'];

                $result = $this->checkUserParent($data, $params['parentId']);
                if ($result['code'] == 200) {
                    $data = $result['data'];
                } else {
                    return $result;
                }
            } else if (isset($params['teamId']) && $params['teamId'] > 0) {    //
                $where = [
                    ['team_id', '=', $params['teamId']],
                    ['parent_id', '=', 0],
                    ['id', '!=', $id]
                ];
                if ($this->model->fetchRow($where)) return ['code' => 310020, 'msg' => '该团队已经有一级用户'];
            }

            if ($id) {
                // 编辑
                $entity = $this->model->findUserById($id);
                if ( !$entity) return ['code' => 310001, 'msg' => '获取用户失败'];
                if ( !$entity->recruit_code) $data['recruit_code'] = $this->createUserRecruitCode();

                if ( !$data['is_enable'] && $this->model->fetchRow(['parent_id' => $id])) {
                    return ['code' => 310021, 'msg' => '用户存在下级，不允许禁用或锁定'];
                }

                //获取用户所有的下级（含跨级）
                $childArr   = $this->getUserChildByTeam($params['teamId'], $params['id']);
                $childIdArr = array_column($childArr, 'id');
                if (isset($params['parentId']) && in_array($params['parentId'], $childIdArr)) {
                    return ['code' => 310014, 'msg' => '上级不能为自己的下级'];
                }

                if ($entity->role_id && $entity->role_id != $params['roleId']) {
                    return ['code' => 310015, 'msg' => '用户角色不能修改'];
                }

                //如果存在介绍人，则不允许修改
                if ($entity->introducer_id) unset($data['introducer_id']);

                $res = $this->model->updateUser($data, ['id' => $id]);
            } else {

                $mobileWhere = [
                    ['mobile', '=', $params['mobile']],
                    ['role_id', '=', $params['roleId']]
                ];

                if ($this->model->first($mobileWhere)) {
                    return ['code' => 310019, 'msg' => '该手机号已创建此角色'];
                }

                $mobileWhere = [
                    ['mobile', '=', $params['mobile']],
                    ['is_enable', '=', 1]
                ];

                if ($this->model->first($mobileWhere)) {
                    return ['code' => 310019, 'msg' => '此手机号已注册，请关闭该手机号对应的其他角色'];
                }

                // 新增
                $accountData = [
                    'avatar'       => $data['head_img'],
                    'identityType' => 1,
                    'nickName'     => $data['real_name'],
                    'phone'        => $data['mobile'],
                ];

                $accountRes = (new MiddleService())->createUser($accountData);   //中台创建用户

                if ( !$accountRes || !isset($accountRes['accountId'])) {
                    return ['code' => 310015, 'msg' => '中台用户创建失败'];
                }

                $data['account_id']     = $accountRes['accountId'];
                $data['recruit_code']   = $this->createUserRecruitCode();
                $data['join_team_time'] = date('Y-m-d H:i:s');

                $res = $id = $this->model->addUser($data);
            }

            if ( !$res) return ['code' => 310002, 'msg' => '操作失败'];

            if ($data['team_id']) {
                if ( !$data['parent_id']) {     //没有上级， 则为团队管理员
                    (new TeamModel())->updateTeam(['manager_id' => $id], ['id' => $data['team_id']]);
                }

                $this->updateTeamAltitude($data['team_id']);    //更新团队层级
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }
        DB::commit();

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 生成用户招募码
     */
    public function createUserRecruitCode()
    {
        $recruitCode = randomKeys(4, TRUE);

        if ($recruitCode && !$this->model->fetchRow(['recruit_code' => $recruitCode])) return $recruitCode;

        return $this->createUserRecruitCode();
    }


    /**
     * 更新团队层级
     * @param int $teamId
     */
    private function updateTeamAltitude($teamId = 0)
    {
        if ( !$teamId) return;

        $teams       = json_decode(json_encode($this->getUserTeams($teamId)), TRUE);
        $altitudeNum = $teams ? max(array_column($teams, 'level')) : 0;

        (new TeamModel())->updateTeam(['team_altitude' => $altitudeNum], ['id' => $teamId]);
    }


    /**
     * 检查用户和上级团队和角色关系
     */
    private function checkUserParent($user = [], $parentId = 0)
    {
        if ( !$user || !$parentId) return ['code' => 310215, 'msg' => '参数错误', 'data' => []];

        $user   = json_decode(json_encode($user), TRUE);
        $parent = $this->model->findUserById($parentId);

        if ( !$parent) return ['code' => 310011, 'msg' => '上级信息获取失败'];
        if ($parent->role_id != $user['role_id']) return ['code' => 310012, 'msg' => '上级与当前用户角色不一致'];
        if ($parent->is_enable != 1) return ['code' => 310012, 'msg' => '上级用户未启用，请联系管理员'];

        //如果上级没有团队，下级有团队， 则自动跟随下级团队
        if ( !$parent->team_id && $user['team_id']) {
            $this->model->updateUser(['team_id' => $user['team_id']], ['id' => $parentId]);
        }

        //下级没有团队，上级有团队， 跟随上级团队
        if ( !$user['team_id'] && $parent->team_id) $user['team_id'] = $parent->team_id;

        //上下级均没有团队， 自动创建团队
        if ( !$user['team_id'] && !$parent->team_id) {
            $newTeam   = [
                'team_name'  => $parent->real_name . '的团队',
                'manager_id' => $parentId
            ];
            $newTeamId = (new TeamModel())->addTeam($newTeam);
            $this->model->updateUser(['team_id' => $newTeamId], ['id' => $parentId]);
            $user['team_id'] = $newTeamId;
        }

        //如果与上级不在同一团队，且没有下级，则跟随上级团队
        if ($user['team_id'] && $parent->team_id && $parent->team_id != $user['team_id']) {
            if ($this->model->fetchRow(['parent_id' => $user['id']])) {
                return ['code' => 310013, 'msg' => '当前用户存在下级，不允许更改不在同一团队的上级'];
            }

            $oldTeam = (new TeamModel())->findTeamById($user['team_id']);
            if ($oldTeam && $oldTeam->manager_id == $user['id']) {
                return ['code' => 310014, 'msg' => '当前用户为原团队管理员，不能跟随上级更换团队'];
            }

            $user['team_id'] = $parent->team_id;
        }

        return ['code' => 200, 'msg' => '', 'data' => $user];
    }


    /**
     * 获取指定团队用户的所有下级（包含跨级）
     */
    private function getUserChildByTeam($teamId = 0, $userId = 0)
    {
        $result = [];

        if ( !$userId) return $result;

        $parentIdArr = [$userId];

        $users = $this->model->search(['team_id' => $teamId], [], 'id', ['id', 'parent_id', 'team_id']);
        $users = json_decode(json_encode($users), TRUE);

        return $this->transUserChild($users, $parentIdArr);
    }


    private function transUserChild($userList = [], $pid = [])
    {
        $result = [];

        foreach ($userList as $key => $user) {
            if (in_array($user['parent_id'], $pid)) {
                $pid[]    = $user['id'];
                $result[] = $user;

                unset($userList[$key]);

                $childArr = $this->transUserChild($userList, $pid);
                $result   = array_unique(array_merge($result, $childArr), SORT_REGULAR);
            }
        }

        return $result;
    }


    /**
     * 获取指定用户信息
     * @param int $userId
     *
     * @return array
     */
    public function findUserById($userId = 0)
    {
        if ( !$userId) return [];

        return $this->model->findUser([['user.id', '=', $userId]]);
    }


    /**
     * 销售个人招募码
     * @param int $userId
     * @return string
     */
    public function getUserRecruitCode($userId = 0)
    {
        if ( !$userId) return ['code' => 310330, 'msg' => '参数传入失败'];

        $user = $this->model->fetchRow(['id' => $userId]);
        if ( !$user) return ['code' => 310331, 'msg' => '用户获取失败'];

        if ( !$user->recruit_code) {
            $recruitCode = $this->createUserRecruitCode();
            $this->model->updateUser(['recruit_code' => $recruitCode], ['id' => $userId]);
        } else {
            $recruitCode = $user->recruit_code;
        }

        return ['code' => 200, 'msg' => '', 'data' => ['recruitCode' => $recruitCode]];
    }


    /**
     * 获取销售二维码
     * @param int $accountId
     *
     * @return array
     */
    public function getQrcodeByAccount($accountId = 0)
    {
        $qrCodeUrl = '';

        if ($accountId) {
            $user = $this->model->fetchRow(['account_id' => $accountId, 'is_enable' => 1]);
            if ($user) {
                $result = $this->createUserQrCode($user->id);

                if ($result && $result['code'] == 200) return $result['data'];
            }
        }

        return ['qrCodeUrl' => $qrCodeUrl];
    }


    /**
     * 获取销售个人信息
     * @param $params
     * @return array
     */
    public function getUserInfo(array $params)
    {
        if ( !$params) return [];

        $filter = [];
        !empty($params['userId']) && $filter['user.id'] = intval($params['userId']);

        $item = $this->model->findUser($filter);

        if ( !empty($item)) {
            $item->mobile        = substr_replace($item->mobile, '****', 3, 4);
            $reward              = (new CreditsService())->getMyCredits(['accountId' => $item->accountId]);
            $item->reward        = $reward['data'];
            $item->hcpNum        = (new DistributionService())->getHcpCountsByAccount($item->accountId);
            $item->teamUserCount = $item->teamId ? (new UsersModel())->getUserCounts(['team_id' => $item->teamId]) : 0;
        }

        return $item;
    }


    /**
     * 用户选择列表
     * @param array $params
     *
     * @return array
     */
    public function getUserSelect($params = [])
    {
        $where = [
            ['is_enable', '=', 1],
            ['role_id', '<>', 1],
        ];

        !empty($params['mobile']) && $where[] = ['mobile', 'like', '%' . $params['mobile'] . '%'];
        !empty($params['realName']) && $where[] = ['real_name', 'like', '%' . $params['realName'] . '%'];
        !empty($params['teamId']) && $where[] = ['team_id', '=', $params['teamId']];

        $size = (isset($params['size']) && intval($params['size']) > 0) ? $params['size'] : 10;

        $fields = ['id', 'mobile', 'real_name as realName'];

        return $this->model->fetchRows($where, $fields, $size);
    }

    /**
     * 更新更用状态 - 是否锁定 / 是否启用
     * @param int $userId
     * @param array $params
     *
     * @return array
     */
    public function updateUserStatus($userId = 0, $params = [])
    {
        try {
            if ( !$userId || !isset($params['isEnable'])) {
                return ['code' => 310020, 'msg' => '用户传入失败'];
            }

            $user = $this->model->first(['id' => $userId]);
            if (empty($user)) {
                return ['code' => 310021, 'msg' => '未找到对应的用户信息'];
            }

            if ($this->model->first(['parent_id' => $userId])) {
                return ['code' => 310021, 'msg' => '用户存在下级，无法执行该操作'];
            }

            if (intval($params['isEnable']) === 1) {
                $mobileWhere = [
                    'mobile'    => $user->mobile,
                    'is_enable' => 1
                ];

                if ($this->model->first($mobileWhere)) {
                    return ['code' => 310022, 'msg' => '手机号已启用其他角色，请关闭该手机号对应的其他角色'];
                }
            }

            $set = ['is_enable' => intval($params['isEnable'])];

            if ( !$this->model->updateUser($set, ['id' => $userId])) {
                return ['code' => 310023, 'msg' => '更新用户状态失败'];
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 将用户从团队中移除
     * @param int $userId
     * @param int $teamId
     *
     * @return array
     */
    public function removeUserFromTeam($userId = 0)
    {
        try {
            if ( !$userId) return ['code' => 310200, 'msg' => '参数传入失败'];

            $user = $this->model->findUserById($userId);
            if (empty($user) || $user->team_id == 0) {
                return ['code' => 310201, 'msg' => '用户获取失败'];
            }

            if ($this->model->fetchRow(['parent_id' => $userId])) return ['code' => 310203, 'msg' => '该用户存在下级，无法移除团队'];

            if ( !$this->model->updateUser(['parent_id' => 0, 'team_id' => 0], ['id' => $userId])) {
                return ['code' => 310205, 'msg' => '移除团队失败'];
            }

            $this->updateTeamAltitude($user->team_id);    //更新团队层级
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取/生成销售个人二维码
     * @param int $userId
     * @return array
     */
    public function createUserQrCode($userId = 0)
    {
        if ( !$userId) return ['code' => 400, 'msg' => '参数传入失败'];

        try {
            $user = $this->model->findUserById($userId);
            if ( !$user) ['code' => 401, 'msg' => '用户获取失败'];

            $appUrl     = config('app.url');
            $target_url = $appUrl . '/v1/sfe/user/scan_qrcode?userId=' . $userId . '&date=' . date('Y-m-d');

            if ($user->qrcode_url && $user->qrcode_create_time == date("Ymd")) {
                return ['code' => 200, 'msg' => '', 'data' => ['qrCodeUrl' => $user->qrcode_url]];
            }

            $qrcodeParams = [
                'type'   => 'api',
                'method' => 'GET',
                'apiUrl' => $target_url,
                'params' => []
            ];

            $qrCodeData   = base64_encode(json_encode($qrcodeParams));
            $qr_code_file = $this->createYlyQrCode($qrCodeData);
            $qrCodeUrl    = $this->uploadImageByGw($qr_code_file);

            if ( !$qrCodeUrl) {
                return ['code' => 310020, 'msg' => '维护码生成失败，请刷新重试', 'data' => []];
            }
            unlink($qr_code_file);
            $data = [
                'qrcode_url'         => $qrCodeUrl,
                'qrcode_create_time' => date("Ymd")
            ];

            (new UsersModel())->updateUser($data, ['id' => $userId]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage(), 'data' => []];
        }

        return [
            'code' => 200,
            'msg'  => '',
            'data' => ['qrCodeUrl' => $qrCodeUrl]
        ];
    }


    public function saveQyWechatUser($params)
    {
        $model        = new QywecahatModel();
        $sfeUserModel = new UsersModel();
        $item         = $model->first(['mobile' => $params['mobile']]);
        $sfeUser      = $sfeUserModel->first(['mobile' => $params['mobile'], 'is_enable' => 1]);
        if ( !empty($sfeUser)) {
            $sfeUserModel->updateDataKV(['id' => $sfeUser->id], ['head_img' => $params['avatar']]);
        }

        if (empty($item)) {

            $data = [
                'corpid' => $params['corpid'],
                'userid' => $params['userid'],
                'name'   => $params['name'],
                'mobile' => $params['mobile'],
                'avatar' => $params['avatar'],
                'status' => $params['status'],
            ];

            return $model->addDataGetId($data);
        }

        return $item->mobile;
    }


    /**
     * 获取用户团队成员
     */
    public function getUserTeams($teamId)
    {
        $fields = ['id', 'parent_id', 'account_id'];
        $users  = (new UsersModel())->search(['team_id' => $teamId], [], 'parent_id', $fields);

        return $this->getUserTeamTree($users, $pid = 0);
    }

    private function getUserTeamTree($users, $pid, $level = 1)
    {
        static $list = [];
        foreach ($users as $k => $v) {

            if ($v->parent_id == $pid) {
                $v->level             = $level;
                $list[$v->account_id] = $v;
                unset($users[$k]);
                $this->getUserTeamTree($users, $v->id, $level + 1);
            }
        }

        return $list;
    }

    public function getUserParent($userId, array &$userParent)
    {
        $users = (new UsersModel())->first(['id' => $userId], ['id', 'account_id', 'parent_id']);
        if ( !empty($users)) {
            $userParent[] = $users;
            $users->parent_id > 0 && $this->getUserParent($users->parent_id, $userParent);
        }

        return $userParent;
    }


    /**
     * 检查用户招募码是否正常
     * @param string $recruitCode
     *
     * @return array
     */
    public function checkUserRecruitCode($recruitCode = '')
    {
        if ( !$recruitCode) {
            return ['code' => 310201, 'msg' => '招募码不能为空', 'data' => []];
        }

        $fields = [
            'mobile', 'account_id as accountId', 'role_id as roleId', 'real_name as realName', 'is_enable as isEnable'
        ];

        $user = $this->model->fetchRow(['recruit_code' => $recruitCode], $fields);

        if (empty($user)) {
            return ['code' => 310202, 'msg' => '无效招募码', 'data' => []];
        }

        $role = (new RoleModel())->first(['id' => $user->roleId]);

        $user->isEffective        = 0;
        $user->hasAdvisoryRewards = 0;
        $user->roleName           = $role->title;

        if ($user->isEnable == 1) {
            $user->isEffective = 1;
        }

        if ($role && $role->has_advisory_rewards) {
            $user->hasAdvisoryRewards = 1;
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $user];
    }

    /**
     * 发送企业微信消息
     * @param $accountId
     * @param $content
     */
    public function sendQyWechatMsg($accountId, $content)
    {
        $user = $this->model->getUserQyWechatInfo(['u.account_id' => $accountId]);

        if ( !empty($user)) {
            $config   = config('yly.QywechatConfig');
            $qyconfig = ['corpid' => $config['corpid'], 'corpsecret' => $config['sfe']['corpsecret']];

            (new InsiderService($qyconfig))->pushTextMsg($user->userid, $content);
        }
    }

    /**
     * 获取小程序招募海报
     * @param $params
     * @return array
     */
    public function getMiniRecruitPoster(array $params)
    {
        $cacheKey = 'market:vaccinationMiniPoster:' . $params['userId'];
        if (Redis::exists($cacheKey)) {
            return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => Redis::get($cacheKey)]];
        }

        $config = config('yly.wxconfig.vaccinationMini');

        $miniData = [
            'appId'         => $config['appId'],
            'inviterId'     => $params['userId'],
            'inviterRole'   => 'SFE',
            'inviteChannel' => 'SFE',
            'page'          => $config['page'],
        ];

        $res = (new MiddleService())->getMiniQRCode($miniData);

        if (empty($res)) {
            return ['code' => 310206, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        $imgParams = [
            'masterImg' => 'https://appimg.doctopia.com.cn/pregnant/chanjianyimiao/SFEmaster.png',
            'qrcode'    => $res['qrCodeUrl']
        ];

        $poster = (new ImageHelperService())->createSfeMiniPoster($imgParams);

        if ($poster['code'] != 200) {
            return ['code' => 310207, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        Redis::setex($cacheKey, 604800, $poster['data']['posterUrl']);

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $poster['data']['posterUrl']]];
    }
}
