<?php

namespace App\Http\Index\V1\Models\H5;

use App\Http\Base\Models\BaseModel;

class MarketH5TplPage extends BaseModel
{
    protected $tableName = 'market_h5_tpl_pages';

    /**
     * 保存数据
     * @param $params
     * @return int
     * @throws \Exception
     */
    public function saveData($params)
    {
        $data = $this->first([
            'tid'     => $params['tid']
        ]);

        if ( !$data) {
            $result = $this->addData($params);
        } else {
            $result = $this->updateData([
                ['id', $data->id]
            ], $params);
        }

        return $result;
    }
}
