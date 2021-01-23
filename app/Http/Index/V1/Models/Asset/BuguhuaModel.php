<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  BuguhuaModel.php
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

class BuguhuaModel extends BaseModel
{
    private $assetBuguhuaTable = 'market.market_asset_buguhua';
    private $assetBuguhuaLogTable = 'market.market_asset_buguhua_log';

    public function updateBuguhua($data)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();

            $consumerBuguhua = $this->getUserBuguhua(['mobile' => $data['mobile'], 'user_role' => $data['user_role']]);

            $insertLogRes = $db->table($this->assetBuguhuaLogTable)->insert($data);
            if ($consumerBuguhua) {
                $sql = "UPDATE {$this->assetBuguhuaTable} SET total_num = total_num + {$data['num']}";

                if ($data['scenario'] == 4) {
                    $sql .= ",receive_num = receive_num + {$data['num']}";
                }

                $sql .= " WHERE id = {$consumerBuguhua->id}";

                $consumerAssetRes = $db->update($sql);
            } else {
                $buguhua = [
                    'mobile'    => $data['mobile'],
                    'total_num' => $data['num'],
                    'user_role' => $data['user_role'],
                ];

                if ($data['scenario'] == 4) {
                    $buguhua['receive_num'] = $data['num'];
                }

                $consumerAssetRes = $db->table($this->assetBuguhuaTable)->insert($buguhua);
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


    public function getUserBuguhua($filter, $filed = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->assetBuguhuaTable)
            ->where($filter)
            ->first($filed);

    }


    public function presentBuguhua($presenter, $recipient)
    {
        $db = DB::connection('db_conf');

        try {
            $db->beginTransaction();
            $presenterLogRes = $db->table($this->assetBuguhuaLogTable)->insert($presenter);

            $updateConsumer = "UPDATE {$this->assetBuguhuaTable} SET total_num = total_num + {$presenter['num']}";
            $updateConsumer .= " WHERE mobile = {$presenter['mobile']} and user_role = {$presenter['user_role']}";

            $presenterUpdateRes = $db->update($updateConsumer);

            $recipientLogRes  = $db->table($this->assetBuguhuaLogTable)->insert($recipient);
            $recipientBuguhua = $this->getUserBuguhua(['mobile' => $recipient['mobile'], 'user_role' => $recipient['user_role']]);

            if ($recipientBuguhua) {
                $sql = "UPDATE {$this->assetBuguhuaTable} SET total_num = total_num + {$recipient['num']}";
                $sql .= ",receive_num = receive_num + {$recipient['num']}";
                $sql .= "  WHERE id = {$recipientBuguhua->id}";

                $recipientAssetRes = $db->update($sql);
            } else {
                $buguhua = [
                    'mobile'      => $recipient['mobile'],
                    'total_num'   => $recipient['num'],
                    'user_role'   => $recipient['user_role'],
                    'receive_num' => $recipient['num']
                ];

                $recipientAssetRes = $db->table($this->assetBuguhuaTable)->insert($buguhua);
            }

            if ($presenterLogRes && $presenterUpdateRes && $recipientLogRes && $recipientAssetRes) {
                $db->commit();

                return TRUE;
            } else {
                $db->rollback();

                return FALSE;
            }

        } catch (Exception $e) {
            Log::error($e->getMessage());
            $db->rollBack();

            return FALSE;
        }

    }
}