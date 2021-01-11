<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MarketingAssistantSe.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/8 11:34
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\Market\MallTagCategoryModel;
use App\Http\Index\V1\Models\Market\MallTagModel;

class MarketingAssistantService
{
    public function getMalltags(array $params)
    {
        $filter = [];

        !empty($params['status']) &&$filter['category.status'] = $params['status'];

        $items = (new MallTagModel())->getItems($filter);

        $data = [];
        if ( !empty($items)) {
            foreach ($items as $v) {
                $data[$v->category_id]['category_title']   = $v->title;
                $data[$v->category_id]['tags'][$v->tag_id] = $v->name;
                $data[$v->category_id]['category_id']      = $v->category_id;
            }
        }

        return array_values($data);
    }
}