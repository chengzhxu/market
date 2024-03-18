<?php

namespace App\Http\Index\V1\Models\Activity\Cgm;

use Illuminate\Support\Facades\DB;

class CgmTaskBannerModel
{
    protected $conn = 'db_conf';
    protected $tabName = 'market_sfe_cgm_task_banner';

    const STATUS_ON = 1;
    const STATUS_OFF = 0;

    public function fetchList($fields = ['*'])
    {
        $where['is_enable'] = self::STATUS_ON;

        return DB::connection($this->conn)
            ->table($this->tabName)
            ->where($where)
            ->orderBy('sort', 'desc')
            ->get($fields);
    }
}
