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
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;

class UsersService
{
    private $model;

    public function __construct()
    {
        $this->model = new UsersModel();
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

        if (isset($params['mobile']) && !empty($params['mobile'])) {
            $where[] = ['mobile', 'like', '%' . $params['mobile'] . '%'];
        }
        if (isset($params['realName']) && !empty($params['realName'])) {
            $where[] = ['real_name', 'like', '%' . $params['realName'] . '%'];
        }
        if (isset($params['isLock']) && !empty($params['isLock'])) {
            $where[] = ['is_lock', '=', $params['isLock']];
        }
        if (isset($params['isShowReward']) && !empty($params['isShowReward'])) {
            $where[] = ['is_show_reward', '=', $params['isShowReward']];
        }

        return $this->model->getUsersList($where);
    }


    /**
     * 保存用户信息
     * @param array $params
     *
     * @return array
     */
    public function saveUser($params = [])
    {
        try {
            $data = [
                'account_id'    => $params['accountId'],
                'mobile'        => $params['mobile'],
                'real_name'     => $params['realName'],
                'head_img'      => $params['headImg'],
                'role_id'       => $params['roleId'],
                'parent_id'     => $params['parentId'],
                'qrcode_url'    => $params['qrcodeUrl'],
                'team_id'       => $params['teamId'],
                'introducer_id' => $params['introducerId'],
            ];

            $data['is_lock']        = isset($params['is_lock']) ?? 0;
            $data['is_show_reward'] = isset($params['is_show_reward']) ?? 1;

            $id = isset($params['id']) ? intval($params['id']) : 0;
            if ($id) {      // 编辑
                $entity = $this->model->findUserById($id);
                if ( !$entity) {
                    return ['code' => 310001, 'msg' => '获取用户失败'];
                }
                $res = $this->model->updateUser($data, ['id' => $id]);
            } else {        // 新增
                $res = $this->model->addUser($data);
            }

            if ( !$res) {
                return ['code' => 310002, 'msg' => '操作失败'];
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取指定用户信息
     * @param int $userId
     *
     * @return array
     */
    public function findUserById($userId = 0)
    {
        if ( !$userId) {
            return [];
        }

        return $this->model->findUser([['user.id', '=', $userId]]);
    }

    /**
     * 更新更用状态 - 启用/禁用
     * @param int $userId
     * @param int $isLock
     *
     * @return array
     */
    public function updateUserStatus($userId = 0, $isLock = 0)
    {
        try {
            if ( !$userId) {
                return ['code' => 310020, 'msg' => '参数传入失败'];
            }

            $user = $this->model->findUserById($userId);
            if ( !$user) {
                return ['code' => 310021, 'msg' => '未找到对应的用户信息'];
            }

            if ($this->model->updateUser(['is_lock' => $isLock], ['id' => $userId])) {
                return ['code' => 310022, 'msg' => '更新用户状态失败'];
            }
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 生成销售个人二维码
     * @param int $userId
     * @param string $target_url
     *
     * @return array
     */
    public function createUserQrCode($userId = 0, $target_url = '')
    {
        if ( !$userId || !$target_url) {
            return FALSE;
        }

        try {
            $data = [
                'userId' => $userId,
                'times'  => date('Y-m-d')
            ];

            $file_name = md5(json_encode($data));

            $qr_code_path = base_path('public/upload/qr_code/roles/');
            !file_exists($qr_code_path) && mkdir($qr_code_path, 0777, TRUE);
            $size = !empty($data['size']) ? $data['size'] : 4;
            /* 生成二维码 */
            $qr_code_file = $qr_code_path . $file_name . '.jpg';

            if ( !file_exists($qr_code_file)) {
                \QRcode::png($target_url, $qr_code_file, QR_ECLEVEL_L, $size, 1);
            }

            $qrCodeUrl = $this->uploadQrCodeToOss($qr_code_file);
            if ( !$qrCodeUrl) {
                return ['code' => 310020, 'msg' => '上传到OSS失败', 'data' => []];
            }

            (new UsersModel())->updateUser(['qrcode_url' => $qrCodeUrl], ['id' => $userId]);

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


    /**
     * 二维码上传OSS
     * @param null $qrCode 二维码
     *
     * @return string
     */
    public function uploadQrCodeToOss($qrCode = NULL)
    {
        if ( !$qrCode) {
            return FALSE;
        }

        return (new BaseService())->uploadImageByGw($qrCode);

    }


    /**
     * 获取用户团队成员
     */
    public function getUserTeams($teamId)
    {
        $users = (new UsersModel())->search(['team_id' => $teamId], [], 'parent_id', ['id', 'parent_id', 'account_id']);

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

    public function getUserParent($userId)
    {
        static $list = [];
        $users = (new UsersModel())->first(['id' => $userId], ['id', 'account_id', 'parent_id']);
        if ( !empty($users)) {
            $list[] = $users;
            $users->parent_id > 0 && $this->getUserParent($users->parent_id);
        }

        return $list;
    }
}