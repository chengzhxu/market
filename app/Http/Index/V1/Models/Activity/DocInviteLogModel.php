<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DocInviteLogModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/10/21 15:30
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DocInviteLogModel extends BaseModel
{
    protected $tableName = 'market_doctor_invite_log';

    public function getItem($filter, $orderBy = ['l.id', 'desc'], $fields = '')
    {
        if ( !$fields) {
            $fields = ['l.*', 'ac.start_time', 'ac.end_time', 'ac.rules'];
        }

        $item = DB::connection('db_conf')
            ->table($this->tableName, 'l')
            ->join('market_doctor_invite_activity as ac', 'ac.id', '=', 'l.activity_id')
            ->where($filter)
            ->orderBy($orderBy[0], $orderBy[1])
            ->first($fields);

        return $item;
    }

    public function modifyStatus($data = [], $logId)
    {
        DB::connection('db_conf')->table($this->tableName)->where(['id' => $logId])->update($data);

        $modify = [
            'log_id'      => $logId,
            'modify_data' => json_encode($data),
        ];

        !empty($data['status']) && $modify['modify_status'] = $data['status'];

        DB::connection('db_conf')->table('market_doctor_invite_modify')->insert($modify);
    }
}
