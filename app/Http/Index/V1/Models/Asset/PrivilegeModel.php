<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  PrivilegeModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/5 14:28
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Asset;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Exception;

class PrivilegeModel extends BaseModel
{
    private $assetPrivilegeTable = 'market.market_asset_privilege';
    private $assetPrivilegeLogTable = 'market.market_asset_privilege_log';

    public function updatePrivilege($data)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();

            $consumerPrivilege = $this->getUserPrivilege(['account_id' => $data['account_id']]);

            $insertLogRes = $db->table($this->assetPrivilegeLogTable)->insert($data);
            if ($consumerPrivilege) {
                $sql = "UPDATE {$this->assetPrivilegeTable} SET total_num = total_num + {$data['num']}";

                $sql .= " WHERE id = {$consumerPrivilege->id}";

                $consumerAssetRes = $db->update($sql);
            } else {
                $Privilege = [
                    'account_id' => $data['account_id'],
                    'total_num'  => $data['num']
                ];

                $consumerAssetRes = $db->table($this->assetPrivilegeTable)->insert($Privilege);
            }

            if ($insertLogRes && $consumerAssetRes) {
                $db->commit();

                return TRUE;
            } else {
                $db->rollback();

                return FALSE;
            }

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            $db->rollBack();

            return FALSE;
        }

    }


    public function getUserPrivilege($filter, $filed = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->assetPrivilegeTable)
            ->where($filter)
            ->first($filed);

    }

}