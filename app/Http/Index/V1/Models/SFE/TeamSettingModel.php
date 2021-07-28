<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  UsersModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 13:12
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\SFE;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class TeamSettingModel extends BaseModel
{
    protected $tableName = 'market_sfe_team_setting';
    protected $conn = 'db_conf';


    /**
     * 获取指定团队的分佣配置
     * @param int $teamId
     *
     * @return array
     */
    public function getTeamSetting($teamId = 0)
    {
        if ( !$teamId) return [];

        return $this->first([['team_id', '=', $teamId]], ['*'], $this->tableName, $this->conn) ?? [];
    }


    /**
     * 新增团队分佣配置
     * @param array $data
     *
     * @return int
     */
    public function addTeamSetting($data = [])
    {
        if ( !$data) return FALSE;

        return $this->addDataGetId($data, $this->tableName, $this->conn);
    }


    /**
     * 更新团队分佣配置
     * @param array $set
     * @param array $where
     *
     * @return int
     */
    public function updateTeamSetting($set = [], $where = [])
    {
        if ( !$set || !$where) return FALSE;

        $set['update_time'] = date('Y-m-d H:i:s');

        return DB::connection($this->conn)
            ->table($this->tableName)
            ->where($where)
            ->update($set);
    }

    /**
     * 团队佣金配置查询
     */
    public function queryTeamReward(array $filter, $fields = ['set.reward_setting','teams.team_altitude'])
    {
        return DB::connection($this->conn)
            ->table($this->tableName,'set')
            ->join('market_sfe_teams as teams','teams.id','=','set.team_id')
            ->where($filter)
            ->first($fields);
    }
}
