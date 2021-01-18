<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 18:43
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\AdventureModel;
use App\Http\Index\V1\Models\Activity\AdventureGoodsModel;
use App\Http\Index\V1\Models\Activity\AdventureStoreModel;
use App\Http\Index\V1\Models\Activity\AdventureCouponModel;

class AdventureService
{

    /**
     * 活动列表
     * @param array $params
     * @return array
     */
    public function getItems(array $params)
    {
        $filter = [];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new AdventureModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 活动详情
     * @param $id
     * @return array|mixed
     */
    public function item($id)
    {
        $item = (new AdventureModel())->first(['id' => $id]);

        return $item ? object2array($item) : [];
    }

    /**
     * 添加活动
     * @param array $params
     * @return array
     */
    public function addActivity(array $params)
    {
        $insert = [
            'title'             => $params['title'],
            'description'       => $params['description'],
            'type'              => $params['type'],
            'start_time'        => $params['start_time'],
            'end_time'          => $params['end_time'],
            'rules_text'        => $params['rules_text'],
            'status'            => $params['status'],
            'asset_expend_type' => $params['asset_expend_type'],
            'asset_expend'      => $params['asset_expend'],
        ];

        !empty($params['pic_url']) && $insert['pic_url'] = $params['pic_url'];
        !empty($params['share_thumbimg']) && $insert['share_thumbimg'] = $params['share_thumbimg'];
        !empty($params['participant_setting']) && $insert['participant_setting'] = $params['participant_setting'];
        !empty($params['participant_setting']) && $insert['participant_setting'] = $params['participant_setting'];
        !empty($params['initial_participate_num']) && $insert['initial_participate_num'] = $params['initial_participate_num'];
        !empty($params['initial_lucky_num']) && $insert['initial_lucky_num'] = $params['initial_lucky_num'];
        !empty($params['accelerated_num']) && $insert['accelerated_num'] = $params['accelerated_num'];
        !empty($params['days_max']) && $insert['days_max'] = $params['days_max'];
        !empty($params['total_max']) && $insert['total_max'] = $params['total_max'];
        !empty($params['lucky_max']) && $insert['lucky_max'] = $params['lucky_max'];
        !empty($params['sku_max']) && $insert['sku_max'] = $params['sku_max'];

        (new AdventureModel())->addData($insert);

        return [];
    }

    /**
     * 修改活动
     * @param array $params
     * @return array
     */
    public function saveActivity(array $params)
    {

        $insert = [
            'title'             => $params['title'],
            'description'       => $params['description'],
            'type'              => $params['type'],
            'start_time'        => $params['start_time'],
            'end_time'          => $params['end_time'],
            'rules_text'        => $params['rules_text'],
            'status'            => $params['status'],
            'asset_expend_type' => $params['asset_expend_type'],
            'asset_expend'      => $params['asset_expend'],
        ];

        !empty($params['pic_url']) && $insert['pic_url'] = $params['pic_url'];
        !empty($params['share_thumbimg']) && $insert['share_thumbimg'] = $params['share_thumbimg'];
        !empty($params['participant_setting']) && $insert['participant_setting'] = $params['participant_setting'];
        !empty($params['participant_setting']) && $insert['participant_setting'] = $params['participant_setting'];
        !empty($params['initial_participate_num']) && $insert['initial_participate_num'] = $params['initial_participate_num'];
        !empty($params['initial_lucky_num']) && $insert['initial_lucky_num'] = $params['initial_lucky_num'];
        !empty($params['accelerated_num']) && $insert['accelerated_num'] = $params['accelerated_num'];
        !empty($params['days_max']) && $insert['days_max'] = $params['days_max'];
        !empty($params['total_max']) && $insert['total_max'] = $params['total_max'];
        !empty($params['lucky_max']) && $insert['lucky_max'] = $params['lucky_max'];
        !empty($params['sku_max']) && $insert['sku_max'] = $params['sku_max'];

        (new AdventureModel())->updateDataKV(['id' => $params['adventure_id']], $insert);

        return [];
    }

    /**
     * 活动商品列表
     * @param array $params
     * @return array
     */
    public function activityGoodsItems(array $params)
    {
        $filter = [];

        !empty($params['adventure_id']) && $filter['adventure_id'] = $params['adventure_id'];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new AdventureGoodsModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 活动商品详情
     * @param $id
     * @return array|mixed
     */
    public function activityGoodsItem($id)
    {
        $item = (new AdventureGoodsModel())->first(['id' => $id]);

        return $item ? object2array($item) : [];
    }


    /**
     * 添加活动商品
     * @param $params
     * @return array|mixed
     */
    public function addActivityGoods($params)
    {
        $insert = [
            'adventure_id'   => $params['adventure_id'],
            'store_goods_id' => $params['store_goods_id'],
            'status'         => $params['status'],
            'sort'           => $params['sort'],
        ];

        !empty($params['pic_url']) && $insert['pic_url'] = $params['pic_url'];

        (new AdventureGoodsModel())->addData($insert);

        return [];
    }

    /**
     * 修改活动商品
     * @param $params
     * @return array|mixed
     */
    public function updateActivityGoods($params)
    {
        $insert = [
            'adventure_id'   => $params['adventure_id'],
            'store_goods_id' => $params['store_goods_id'],
            'status'         => $params['status'],
            'sort'           => $params['sort'],
        ];

        !empty($params['pic_url']) && $insert['pic_url'] = $params['pic_url'];

        (new AdventureGoodsModel())->updateDataKV(['id' => $params['id']], $insert);

        return [];
    }

    /**
     * 商店商品列表
     * @param array $params
     * @return array
     */
    public function storeGoodsItems(array $params)
    {
        $filter = [];

        !empty($params['title']) && $filter['title'] = $params['title'];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new AdventureStoreModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 基础商品详情
     * @param $id
     * @return array|mixed
     */
    public function storeGoodsItem($id)
    {
        $item = (new AdventureStoreModel())->first(['id' => $id]);

        return $item ? object2array($item) : [];
    }


    /**
     * 添加基础商品
     * @param $params
     * @return array|mixed
     */
    public function addStoreGoods($params)
    {
        $insert = [
            'title'      => $params['title'],
            'type'       => $params['type'],
            'source_num' => $params['source_num'],
            'pic_url'    => $params['pic_url']
        ];

        !empty($params['quantity']) && $insert['quantity'] = $params['quantity'];
        !empty($params['source_id']) && $insert['source_id'] = $params['source_id'];

        (new AdventureStoreModel())->addData($insert);

        return [];
    }

    /**
     * 修改基础商品
     * @param $params
     * @return array|mixed
     */
    public function updateStoreGoods($params)
    {
        $insert = [
            'title'      => $params['title'],
            'type'       => $params['type'],
            'source_num' => $params['source_num'],
            'pic_url'    => $params['pic_url']
        ];

        !empty($params['quantity']) && $insert['quantity'] = $params['quantity'];
        !empty($params['source_id']) && $insert['source_id'] = $params['source_id'];

        (new AdventureStoreModel())->updateDataKV(['id' => $params['id']], $insert);

        return [];
    }


    /**
     * 优惠券列表
     * @param array $params
     * @return array
     */
    public function couponItems(array $params)
    {
        $filter = [];

        !empty($params['batch_number']) && $filter['batch_number'] = $params['batch_number'];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new AdventureCouponModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 优惠券品详情
     * @param $id
     * @return array|mixed
     */
    public function couponItem($id)
    {
        $item = (new AdventureCouponModel())->first(['id' => $id]);

        return $item ? object2array($item) : [];
    }

    /**
     * 添加优惠券
     * @param $params
     * @return array|mixed
     */
    public function addCoupon($params)
    {
        $insert = [
            'batch_number' => $params['batch_number'],
            'code'         => $params['code'],
            'status'       => $params['status']
        ];

        !empty($params['remark']) && $insert['remark'] = $params['remark'];

        (new AdventureCouponModel())->addData($insert);

        return [];
    }

    /**
     * 修改优惠券
     * @param $params
     * @return array|mixed
     */
    public function updateCoupon($params)
    {
        $insert = [
            'batch_number' => $params['title'],
            'code'         => $params['type'],
            'status'       => $params['source_num']
        ];

        !empty($params['remark']) && $insert['remark'] = $params['remark'];

        (new AdventureCouponModel())->updateDataKV(['id' => $params['id']], $insert);

        return [];
    }


    /**
     * 参加某次活动
     */
    public function attendActivity()
    {

        $a   = array_fill(0, 50, 1);
        $b   = array_fill(0, 36, 2);
        $c   = array_fill(0, 13, 3);
        $d   = array_fill(0, 1, 4);
        $arr = array_merge($a, $b, $c, $d);
        $num = 0;
        while (TRUE) {
            $num++;
            $d = mt_rand(0, 99);
            if ($arr[$d] == 4) {
                echo $num;
                exit();
            };
        }
    }
}