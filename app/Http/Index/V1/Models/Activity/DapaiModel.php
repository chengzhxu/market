<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DapaiModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 11:58
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DapaiModel extends BaseModel
{

    private $activityTable = 'market.market_activity';
    private $subActivityTable = 'market.market_activity_periods';

    public function getActivityGoods($data)
    {
        $db = DB::connection('db_conf');


    }

    /**
     * 获取抽奖商品详情
     */
    public function getGoodsInfo(){

    }


}