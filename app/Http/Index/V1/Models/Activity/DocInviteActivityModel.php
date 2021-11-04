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

class DocInviteActivityModel extends BaseModel
{
    protected $tableName = 'market_doctor_invite_activity';
}
