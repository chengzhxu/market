<?php
/**
 * User: Sean
 * Date: 2020/8/21
 * Time: 15:52
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

class MarketActivityWelfare extends BaseModel
{
    protected $tableName = 'market_activity_welfares';

    const DELETE_NOT = 1;
    const DELETE_YES = 2;
}
