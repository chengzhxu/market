<?php
/**
 * User: Sean
 * Date: 2020/9/15
 * Time: 14:13
 */

namespace App\Http\Index\V1\Models\Market;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class ScoreLogModel extends BaseModel
{
    protected $tableName = 'market_score_operate_log';

    public function getScoreLog(array $filter, array $orFilter, $orderBy = ['id', 'asc'])
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName)
            ->where($filter)
            ->where(function ($query) use ($orFilter) {
                $query->where('consumer_accountid', $orFilter['consumer_accountid'])
                    ->orWhere(function ($query) use ($orFilter) {
                        $query->where('mobile', $orFilter['mobile']);
                    });
            })
            ->orderBy($orderBy[0],$orderBy[1]);

        return $db->first();
    }
}
