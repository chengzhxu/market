<?php
/**
 * User: Sean
 * Date: 2020/9/15
 * Time: 14:13
 */

namespace App\Http\Index\V1\Models\Market;

use App\Http\Base\Models\BaseModel;

class MallTagCategoryModel extends BaseModel
{
    protected $tableName = 'market_mall_category';

    public function getItems(array $params)
    {
        $filter   = [];
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        !empty($params['title']) && $filter['title'] = $params['title'];
        !empty($params['status']) && $filter['status'] = $params['status'];

        if(!empty($params['is_all'])){
            return $this->search($filter,'sort');
        }

        $list  = $this->search($filter, ['offset' => $page, 'limit' => $pageSize], 'sort');
        $count = $this->count($filter);

        return [
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $count,
            'list'     => $list
        ];
    }
}
