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
use phpDocumentor\Reflection\Types\False_;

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
        if ( !$data) {
            return FALSE;
        }

        return $this->addDataGetId($data, $this->tableName, $this->conn);
    }
}
