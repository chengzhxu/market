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

class VisitingLogModel extends BaseModel
{
    protected $tableName = 'market_sfe_visiting_log';
    protected $conn = 'db_conf';


    /**
     * 新增记录
     * @param array $data
     *
     * @return int
     */
    public function addLog($data = [])
    {
        if ( !$data) return FALSE;

        return $this->addDataGetId($data, $this->tableName, $this->conn);
    }


    /**
     * 获取拜访记录
     * @param array $where
     * @param int $page
     * @param int $pageSize
     *
     * @return array
     */
    public function getVisitingList($where = [], $page = 1, $pageSize = 10)
    {
        $fields = ['u.real_name as userRealName', 'u.mobile as userMobile', 'u.head_img as userHeadImg',
            'a.real_name as hcpRealName', 'a.mobile as hcpMobile', 'a.head_img as hcpHeadImg', 'l.create_time as visitTime'
        ];

        $db = DB::connection($this->conn)
            ->table($this->tableName . ' as l')
            ->leftJoin('market_sfe_users as u', 'u.id', 'l.users_id')
            ->leftJoin('market_sfe_users as a', 'a.account_id', 'l.hcp_accountid');

        if ($where) {
            $db->where();
        }

        $counts = $db->count();
        $list   = $db->orderBy('l.create_time', 'desc')
            ->forPage($page, $pageSize)
            ->get($fields);

        return [$list, $counts];
    }
}
