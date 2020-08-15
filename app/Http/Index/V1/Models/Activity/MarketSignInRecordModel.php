<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:08
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

class MarketSignInRecordModel extends BaseModel
{
    protected $tableName = 'market_sign_in_records';

    const STATUS_NORMAL = 1;
    const STATUS_OTHER = 3;
}
