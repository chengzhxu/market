<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:08
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketSignInRecordModel extends BaseModel
{
    protected $tableName = 'market_sign_in_records';

    const STATUS_NORMAL = 1;
    const STATUS_OTHER = 3;

    /**
     * 查询列表数据
     * @param $where
     * @param array $whereIn
     * @param string|array $orderBy
     * @param array $columns
     * @return mixed
     */
    public function getList($where, $whereIn = [], $orderBy = '', $columns = ['*'])
    {
        $db = DB::connection();
        $db = $db->table($this->tableName);
        $db = $db->where($where);
        if ($whereIn) {
            $db = $db->whereIn($whereIn['column'], $whereIn['value']);
        }
        if ($orderBy) {
            $db = $db->orderBy($orderBy['column'] ?? $orderBy, $orderBy['direction'] ?? 'desc');
        }
        return $db->get($columns);
    }
}
