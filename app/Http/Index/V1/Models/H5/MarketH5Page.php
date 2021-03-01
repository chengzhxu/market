<?php

namespace App\Http\Index\V1\Models\H5;

use App\Http\Base\Models\BaseModel;

class MarketH5Page extends BaseModel
{
    protected $tableName = 'market_h5_pages';

    /**
     * 保存数据
     * @param $params
     * @return int
     * @throws \Exception
     */
    public function saveData($params)
    {
        $data = $this->first([
            'user_id' => $params['user_id'],
            'tid'     => $params['tid']
        ]);

        if ( !$data) {
            $result = $this->addData($params);
        } else {
            $result = $this->updateData([
                ['id', $data->id],
                ['is_delete', 0]
            ], $params);
        }

        return $result;
    }
}
