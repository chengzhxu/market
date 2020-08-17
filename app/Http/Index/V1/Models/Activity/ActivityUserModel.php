<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  ActivityUserModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 14:48
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ActivityUserModel extends BaseModel
{
    private $activityUserTable = 'market.market_activity_user';
    protected $tableName = 'market_activity_user';

    /**
     * 获取用户id
     * @param $where
     * @param $dataParams
     * @return int
     * @throws \Exception
     */
    public function getUserId($where, $dataParams)
    {
        $data = $this->first($where);
        if (!$data) {
            return $this->addDataGetId($dataParams);
        } elseif ((empty($data['nickname']) || empty($data['headimgurl']) && !empty($dataParams['nickname']) && !empty($dataParams['headimgurl']))) {
            $this->updateData([['id', $data->id]], $dataParams);
        }
        return $data->id;
    }

    public function storeUser(array $data)
    {
        return DB::connection('db_conf')
            ->table($this->activityUserTable)
            ->insertGetId($data);
    }

    public function updateUser(array $data,array $filter)
    {
        return DB::connection('db_conf')
            ->table($this->activityUserTable)
            ->where($filter)
            ->update($data);

    }

    public function userInfo(array $filter,$fields = ['*'])
    {
        return DB::connection('db_conf')
            ->table($this->activityUserTable)
            ->select($fields)
            ->where($filter)
            ->first();
    }

}
