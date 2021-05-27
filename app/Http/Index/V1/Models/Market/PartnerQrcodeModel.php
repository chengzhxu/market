<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  partnerQrcodeModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/4/20 18:05
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Market;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class PartnerQrcodeModel extends BaseModel
{
    protected $tableName = 'market_partner_qrcode';

    public function incrementInviteNum($invite_num, $effective_num, $qrcode_id)
    {
        $update = "UPDATE market_partner_qrcode SET invite_num = invite_num + {$invite_num}, ";
        $update .= "effective_num = effective_num + {$effective_num} WHERE qrcode_id = {$qrcode_id}";

        return DB::connection('db_conf')->update($update);
    }
}