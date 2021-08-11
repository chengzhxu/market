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

use App\Http\Index\V1\Models\SFE\RoleModel;
use Illuminate\Support\Facades\Log;

class RoleService
{
    private $model;

    public function __construct(RoleModel $model)
    {
        $this->model = $model;
    }


    /**
     * 获取角色列表
     * @param array $params
     *
     * @return array
     */
    public function getRoleList($params = [])
    {
        $where = [];

        !empty($params['title']) && $where[] = ['title', 'like', '%' . $params['title'] . '%'];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $fields = [
            'id', 'title', 'role_jifen_key as roleJifenKey', 'role_category as roleCategory', 'remark',
            'role_jifen_code as jifenCode', 'jifen_effect_days as jifenEffectDays',
            'hcp_effect_days as hcpEffectDays', 'has_advisory_rewards as hasAdvisoryRewards',
            'hcp_recruit_days as hcpRecruitDays',
        ];

        [$result, $counts] = $this->model->getRoleList($where, $fields, $page, $pageSize);

        return [
            'list'     => $result,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts
        ];
    }


    /**
     * 保存角色信息
     * @param array $params
     *
     * @return array
     */
    public function saveRole($params = [])
    {
        try {
            $data = [
                'title'                => $params['title'],
                'role_jifen_key'       => $params['roleJifenKey'],
                'remark'               => $params['remark'] ?? '',
                'role_category'        => $params['roleCategory'],
                'role_jifen_code'      => $params['jifenCode'],
                'jifen_effect_days'    => $params['jifenEffectDays'] ?? 7,
                'hcp_effect_days'      => $params['hcpEffectDays'] ?? 30,
                'hcp_recruit_days'      => $params['hcpRecruitDays'] ?? 30,
                'has_advisory_rewards' => $params['hasAdvisoryRewards'] ?? 1
            ];

            $id = isset($params['id']) ? intval($params['id']) : 0;

            $roleKeyWhere = [
                ['role_jifen_key', '=', $params['roleJifenKey']],
                ['id', '!=', $id]
            ];
            if ($this->model->first($roleKeyWhere)) return ['code' => 310005, 'msg' => 'roleJifenKey 已存在'];

            $titleWhere = [
                ['title', '=', $params['title']],
                ['id', '!=', $id]
            ];
            if ($this->model->first($titleWhere)) return ['code' => 310005, 'msg' => 'title 已存在'];

            if ($id) {      // 编辑
                $entity = $this->model->findRoleById($id);
                if ( !$entity) return ['code' => 310001, 'msg' => '获取角色失败'];
                if ($entity->roleJifenKey && $entity->roleJifenKey !== $params['roleJifenKey']) {
                    return ['code' => 310002, 'msg' => '角色key不允许更改'];
                }

                !empty($params['jifenEffectDays']) && $data['jifen_effect_days'] = intval($params['jifenEffectDays']);
                !empty($params['hcpEffectDays']) && $data['hcp_effect_days'] = intval($params['hcpEffectDays']);
                !empty($params['hasAdvisoryRewards']) && $data['has_advisory_rewards'] = intval($params['hasAdvisoryRewards']);

                $res = $this->model->updateRole($data, ['id' => $id]);
            } else {        // 新增
                $res = $this->model->addRole($data);
            }

            if ( !$res) return ['code' => 310002, 'msg' => '操作失败'];
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }


    /**
     * 获取指定角色信息
     * @param int $roleId
     *
     * @return array
     */
    public function findRoleById($roleId = 0)
    {
        if ( !$roleId) return [];

        return $this->model->findRoleById($roleId);
    }


    /**
     * 获取角色选择列表
     * @param string $roleName
     *
     * @return array
     */
    public function getRoleSelect($roleName = '')
    {
        $where = [];
        if ($roleName) $where[] = ['title', 'like', '%' . $roleName . '%'];

        $fields = ['id as roleId', 'title'];

        return $this->model->fetchRows($where, $fields);
    }
}
