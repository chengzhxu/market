<?php

namespace App\Http\Index\V1\Models\Activity\Pfizer;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class InsuranceTaskModel extends BaseModel
{
    protected $conn = 'db_conf';
    protected $tableName = 't_pfizer_insurance_activity_order_task';

    public function taskList($isTask = TRUE)
    {
        $sql = "select id, name, credits, `index` from {$this->table()} where status = 1 ";
        if ($isTask) $sql .= " and `index` != 0 ";
        $sql .= " order by `index` ";

        return DB::connection($this->conn)->select($sql);
    }
}
