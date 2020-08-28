<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CommissionService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/28 14:13
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\MarketCommissionBlacklistModel;

class CommissionService
{
    public function storeBlacklist($params)
    {
        $data = [
            'mobile'     => $params['mobile'],
            'unionid'    => $params['unionid'] ?? '',
            'real_name'  => $params['realName'],
            'creator_id' => $params['creatorId'],
            'remark'     => $params['remark'] ?? '',
            'account_id' => $params['account_id'],
        ];

        $id = (new MarketCommissionBlacklistModel())->addDataGetId($data);

        if ( !$id) {
            return ['code' => 63002, 'msg' => '添加失败请检查数据'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    public function blacklistItems($params)
    {

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;

        $filter = [
            ['is_delete', '=', 0]
        ];

        if ( !empty($params['realName'])) {
            $keywords = trim($params['realName']);
            $filter[] = ['real_name', 'like', "%$keywords%"];
        }

        if ( !empty($params['mobile'])) {
            $filter[] = ['mobile', 'like', trim($params['mobile'])];
        }

        if ( !empty($params['unionid'])) {
            $filter[] = ['unionid', '=', trim($params['unionid'])];
        }

        $data = (new MarketCommissionBlacklistModel())->items($filter, $page, $pageSize);

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function updateBlacklist($params)
    {
        $data = [
            'is_delete' => $params['is_delete']
        ];

        $data = (new MarketCommissionBlacklistModel())->updateDataKV(['id' => $params['id']], $data);

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }
}