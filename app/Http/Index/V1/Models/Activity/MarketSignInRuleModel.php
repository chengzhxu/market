<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 21:24
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;

class MarketSignInRuleModel extends BaseModel
{
    protected $tableName     = 'market_sign_in_rules';

    const REPAIR_SIGN_NOT = 1; // 不允许补签
    const REPAIR_SIGN_YES = 2; // 允许补签
}
