<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CouponService.module
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/15 16:10
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCouponReceiveLogModel;

class CouponService
{
    public function getCouponReceiveLog($filter)
    {
        $item = (new MarketCouponReceiveLogModel())->first($filter);

        return $item;
    }


}
