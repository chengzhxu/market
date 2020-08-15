<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 16:45
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketSourceModel extends BaseModel
{
    protected $tableName = 'market_sources';

    const STATUS_NORMAL = 1;
}
