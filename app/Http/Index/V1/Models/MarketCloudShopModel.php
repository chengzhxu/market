<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MarketCloudShopModel.module
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/22 17:56
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */
namespace App\Http\Index\V1\Models;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class MarketCloudShopModel extends BaseModel
{
    public function cloudshoporderFengkongCheck($orderSn)
    {
        $item = DB::connection('cloud-shop-order')->select("call `cloud-shop-order`.p_d2c_fengkong('$orderSn')");

        return $item;
    }

}
