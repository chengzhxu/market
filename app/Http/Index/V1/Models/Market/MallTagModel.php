<?php
/**
 * User: Sean
 * Date: 2020/9/15
 * Time: 14:13
 */

namespace App\Http\Index\V1\Models\Market;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MallTagModel extends BaseModel
{
    protected $tableName = 'market_mall_tags';
    protected $tagCategoryTable = 'market_mall_category';

    public function getItems($filter = [], $page = 0, $pageSize = 0, $fields = ['tags.*', 'category.title', 'category.id as category_id'])
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName . ' as tags')
            ->join($this->tagCategoryTable . ' as category', 'tags.category_id', '=', 'category.id')
            ->where($filter)
            ->select($fields)
            ->orderBy('category.sort', 'desc')
            ->orderBy('tags.sort', 'desc');

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return $db->get()->toArray();
    }

    public function count($where = [], $columns = '*', $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)
            ->table($this->tableName . ' as tags')
            ->join($this->tagCategoryTable . ' as category', 'tags.category_id', '=', 'category.id')
            ->where($where)
            ->count($columns);
    }
}
