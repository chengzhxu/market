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
        $fields = ['id', 'team_name', 'description', 'announcement'];

        $where = [];
        if (isset($params['teamName']) && !empty($params['teamName'])) {
            $where[] = ['team_name', 'like', '%' . $params['teamName'] . '%'];
        }

        return $this->model->getTeamList($where, $fields);
    }


    /**
     * 保存团队信息
     * @param array $params
     *
     * @return array
     */
    public function saveTeam($params = [])
    {
        try {
            $data = [
                'team_name'    => $params['teamName'],
                'description'  => $params['description'],
                'announcement' => $params['announcement']
            ];

            $id = isset($params['id']) ? intval($params['id']) : 0;
            if ($id) {      // 编辑
                $entity = $this->model->findTeamById($id);
                if ( !$entity) {
                    return ['code' => 310001, 'msg' => '获取团队失败'];
                }
                $res = $this->model->updateTeam($data, ['id' => $id]);
            } else {        // 新增
                $res = $this->model->addTeam($data);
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
     * 获取指定 TEAM 信息
     * @param int $teamId
     *
     * @return array
     */
    public function findTeamById($teamId = 0)
    {
        if ( !$teamId) {
            return [];
        }

        return $this->model->findTeamById($teamId);
    }
}
