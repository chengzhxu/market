<?php

namespace App\Http\Index\V1\Models\Activity\Pfizer;

use App\Http\Base\Models\BaseModel;

class InsuranceTaskModel extends BaseModel
{
    protected $conn = 'db_conf';
    protected $tableName = 't_pfizer_insurance_activity_order_task';
}
