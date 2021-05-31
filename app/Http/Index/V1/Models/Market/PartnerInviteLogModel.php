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

class PartnerInviteLogModel extends BaseModel
{
    protected $tableName = 'market_partner_invite_log';

    public function getXibaoInviteLog($filter = [], $fields = ['*'], $page = 0, $pageSize = 0, $isCount = FALSE)
    {
        $db = DB::connection('db_conf')
            ->table('market_partner_invite_log as log')
            ->leftJoin('market_partner_xibaoqrcode as xbcode', 'log.qrcode', '=', 'xbcode.qrcode')
            ->leftJoin('market_partner_qrcode as ucode', 'ucode.qrcode_id', '=', 'xbcode.qrcode_id')
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return [
            'count' => $count,
            'data'  => $db->orderBy('log.id', 'desc')->get($fields)->toArray()
        ];
    }

    public function findXibaoQrcode(array $filter)
    {
        return DB::connection('db_conf')->table('market_partner_xibaoqrcode')->where($filter)->first();
    }
}