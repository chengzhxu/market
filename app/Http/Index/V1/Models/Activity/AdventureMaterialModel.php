<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 20:33
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class AdventureMaterialModel extends BaseModel
{
    protected $tableName = 'market_adventure_material';

    /**
     * 列表数据
     * @param $adventureId
     * @param int $type
     * @return \Illuminate\Support\Collection
     */
    public function list($adventureId, $type = 1)
    {
        return DB::connection('db_conf')
            ->table($this->tableName)
            ->where(['adventure_id' => $adventureId, 'type' => $type])
            ->get();
    }

    /**
     * 插入数据
     * @param $data
     * @return bool
     */
    public function insert($data)
    {
        return DB::connection('db_conf')
            ->table($this->tableName)
            ->insert($data);
    }

    /**
     * 根据更新
     * @param $data
     * @param $id
     * @return int
     */
    public function updateById($data, $id)
    {
        return DB::connection('db_conf')
            ->table($this->tableName)
            ->where(['id' => $id])
            ->update($data);
    }
}