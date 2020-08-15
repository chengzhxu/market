<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:10
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketPrizesModel extends BaseModel
{
    protected $tableName = 'market_prizes';

    const STATUS_NORMAL = 1;

    /**
     * 奖品池减少操作
     * @param $where
     * @param $field
     * @param int $value
     * @return int
     */
    public function increment($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->tableName)
            ->where($where)
            ->increment($field, $value);
    }

    /**
     * 奖品池增加操作
     * @param $where
     * @param $field
     * @param int $value
     * @return int
     */
    public function decrement($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->tableName)
            ->where($where)
            ->decrement($field, $value);
    }
}
