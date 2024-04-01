<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  QywecahatModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/21 13:12
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\SFE;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class ReportsModel extends BaseModel
{
    protected $tableName = 'market_sfe_reports';

    const TYPE_CGM = 5;

    public function getUserReports($filter, $page, $pageSize, $fields = [], $isCount = TRUE)
    {
        empty($fields) && $fields = [
            'log.type', 'log.hcp_account_id as hcpAccountId', 'log.order_sn', 'log.title',
            'log.score', 'log.create_time as createTime'
        ];

        $db = DB::connection()
            ->table($this->tableName, 'log')
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return [$count, $db->orderBy('log.id', 'desc')->get($fields)->toArray()];
    }

    public function getStatistics($userId, $startTime = NULL, $endTime = NULL)
    {
        $query = "SELECT count(type) as num,type FROM market_sfe_reports WHERE user_id = {$userId}";

        if ($startTime) $query .= " AND create_time >= '{$startTime}' ";
        if ($endTime) $query .= " AND create_time <= '{$endTime}' ";

        $query .= " GROUP BY type";

        return DB::connection()->select($query);
    }

    public function sumScore($userId = 0, $startTime = NULL, $endTime = NULL)
    {
        if ( !$userId) return 0;

        $where = [
            ['user_id', '=', $userId],
            ['reward_res', '=', 2]
        ];
        if ($startTime && $endTime) {
            $where[] = ['create_time', '>=', $startTime];
            $where[] = ['create_time', '<=', $endTime];
        }

        return DB::connection()->table($this->tableName)->where($where)->sum('score');
    }

    public function sumTeamScore($teamId = 0, $childIdArr = [], $startTime = NULL, $endTime = NULL)
    {
        if ( !$teamId) return 0;

        $where = [
            ['u.team_id', '=', $teamId],
            ['r.reward_res', '=', 2]
        ];
        if ($startTime && $endTime) {
            $where[] = ['r.create_time', '>=', $startTime];
            $where[] = ['r.create_time', '<=', $endTime];
        }

        $db = DB::connection()
            ->table($this->tableName . ' as r')
            ->join('market_sfe_users as u', 'u.id', '=', 'r.user_id')
            ->where($where);

        if ($childIdArr) $db->whereIn('r.user_id', $childIdArr);

        return $db->sum('r.score');
    }
}
