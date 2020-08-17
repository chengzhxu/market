<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 21:41
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

class MarketActivityUserModel extends BaseModel
{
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
}
