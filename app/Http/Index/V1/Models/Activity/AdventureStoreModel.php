<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 20:33
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class AdventureStoreModel extends BaseModel
{
    protected $tableName = 'market_adventure_store';

    /**
     * 奖品类型
     */
    const ADVENTURE_STORE_BUGUHUA = 'buguhua';              //布谷花
    const ADVENTURE_STORE_YZCOUPON = 'youzanCoupon';        //有赞优惠券
    const ADVENTURE_STORE_BALANCE = 'balance';              //现金红包
    const ADVENTURE_STORE_OTCOUPON = 'othersCoupon';        //第三方优惠券
    const ADVENTURE_STORE_PRIVILEGE = 'privilege';          //特权卡
    const ADVENTURE_STORE_CREDITS = 'credits';              //壹学分
    const ADVENTURE_STORE_DEFULTLUCK = 'defultLuck';        //默认不中奖奖品

    /**
     * 库存汇总
     * @param $id
     * @return int
     */
    public function stockSummary($id)
    {
        return DB::connection('db_conf')
            ->table($this->tableName . ' as store')
            ->join('market_adventure_goods as goods', 'store.id', '=', 'goods.store_goods_id')
            ->join('market_adventrue_log as log', 'goods.id', '=', 'log.goods_id')
            ->where(['store.id' => $id])
            ->count();
    }
}
