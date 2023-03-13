<?php

namespace App\Http\Index\V1\Models\Activity\Pfizer;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class InsuranceLog extends BaseModel
{
    protected $conn = 'db_conf';
    protected $tableName = 't_pfizer_insurance_activity_log';

    public static function logs($docAccountId = '', $mobile = '', $type = '', $params = NULL, $return = NULL)
    {
        if ( !$docAccountId || !$mobile || !$type) return FALSE;

        $data = [
            'doc_account_id' => $docAccountId,
            'mobile'         => $mobile,
            'do_type'        => $type,
            'params'         => is_array($params) ? json_encode($params, JSON_UNESCAPED_UNICODE) : $params,
            'return'         => is_array($return) ? json_encode($return, JSON_UNESCAPED_UNICODE) : $return
        ];

        return self::addData($data);
    }

    public function addData(array $data)
    {
        if ($data) {
            return DB::connection($this->conn)->table($this->tableName)->insertGetId($data);
        }
    }
}
