<?php
/**
 * 壹零医自营新客服务
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlySercice.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/10/14 17:35
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Customer;

use App\Http\Index\V1\Models\MarketOrderGoodsModel;
use Illuminate\Support\Facades\Log;

class YlySercice
{
    public function getIsNewCustomer()
    {

        return [
            'code' => 200,
            'data' => [
                'isNew' => 1
            ]
        ];
    }

    private function getEhealthGoodsId($itemId)
    {
        static $kjyouZanGoods = [
            '706540498' => 32,
            '633878638' => 28,
            '633951791' => 29,
            '706402626' => 22,
            '706219939' => 34,
            '662306343' => 10,
            '674272784' => 12,
            '674274451' => 14,
            '678391774' => 13,
            '706349756' => 1,
            '706607809' => 8,
            '674279220' => 9,
        ];

        return $kjyouZanGoods[$itemId];
    }
}
