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

use App\Http\Index\V1\Models\Activity\AdventureMaterialModel;
use App\Http\Index\V1\Services\Asset\PrivilegeService;
use App\Http\Index\V1\Services\YouZanService;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\AdventureModel;
use App\Http\Index\V1\Models\Activity\AdventureGoodsModel;
use App\Http\Index\V1\Models\Activity\AdventureStoreModel;
use App\Http\Index\V1\Models\Activity\AdventureCouponModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Models\Activity\MarketSignInRecordModel;
use App\Http\Index\V1\Models\Activity\ActivityUserModel;
use App\Http\Index\V1\Services\MsgService;

class AdventureService
{
    const CHECK_ASSET_FUNC = [
        1 => 'checkBuguhua',
        2 => 'checkBalance',
        3 => 'checkPrivilege',
        4 => 'checkAssistance'
    ];

    const START_ACTIVITY_METHOD = [
        1 => 'luckyDraw',
        2 => 'luckyDraw',
        3 => 'conversion',
        4 => 'dapaiDraw',
    ];

    /**
     * 活动列表
     * @param array $params
     * @return array
     */
    public function getItems(array $params)
    {
        $filter = [];
        $fields = ['*'];
        !empty($params['title']) && $filter[] = ['title', 'like', '%' . $params['title'] . '%'];
        !empty($params['type']) && $filter[] = ['type', '=', $params['type']];
        !empty($params['runLottery']) && $filter[] = ['run_lottery', '=', $params['runLottery']];
        !empty($params['start_time']) && $filter[] = ['start_time', '<', $params['start_time']];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        if ( !empty($params['is_mobile'])) {
            $fields = ['id', 'title', 'pic_url', 'run_lottery', 'asset_expend', 'share_thumbimg',
                'initial_participate_num', 'asset_expend_type', 'initial_lucky_num'
            ];
        }

        $model = new AdventureModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id', $fields);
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
     * @param $fields
     * @return array|mixed
     * @throws \Exception
     */
    public function item($id, $fields = ['*'])
    {
        $item = (new AdventureModel())->first(['id' => $id], $fields);

        if ($item) {
            $item->activityUrl = '';
            if (isset($item->type) && $item->type == 1) {
                $item->activityUrl = config('yly.officetmpapp.host') . '/user-activity/#/luck-draw?adventureId=' . $id;
            }

            if (isset($item->type) && $item->type == 4) {
                $item->activityUrl = env('APP_URL') . '/v1/adventure/infoentrance?adventureId=' . $id;
            }
        }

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
        !empty($params['share_desc']) && $insert['share_desc'] = $params['share_desc'];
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
        $fields = [
            'title', 'description', 'type', 'start_time', 'end_time', 'rules_text', 'status', 'asset_expend_type', 'asset_expend',
            'pic_url', 'share_thumbimg', 'share_desc', 'participant_setting', 'initial_participate_num', 'initial_lucky_num', 'accelerated_num',
            'days_max', 'total_max', 'lucky_max', 'sku_max'
        ];

        $insert = ToolsUtil::getData($fields, $params);

        (new AdventureModel())->updateDataKV(['id' => $params['adventure_id']], $insert);

        return [];
    }

    /**
     * 活动商品列表
     * @param array $params
     * @return array
     * @throws \Exception
     */
    public function activityGoodsItems(array $params)
    {
        $filter   = [];
        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;
        $sort     = ['sort', 'desc'];

        if ( !empty($params['adventureId'])) {
            $filter[]  = ['goods.adventure_id', '=', $params['adventureId']];
            $adventure = $this->item($params['adventureId']);
            if (empty($adventure)) {
                return ['list' => [], 'count' => 0, 'page' => $page, 'pageSize' => $pageSize];
            }

            if ($adventure['type'] == 3 && !empty($params['is_mobile'])) {
                if ($adventure['status'] != 1 || time() > strtotime($adventure['end_time']) || time() < strtotime($adventure['start_time'])) {
                    return ['list' => [], 'count' => 0, 'page' => $page, 'pageSize' => $pageSize];
                }
                $filter[] = ['goods.end_time', '>', date("Y-m-d H:i:s")];
                $sort     = ['start_time', 'asc'];
            }
        }

        if (isset($params['status']) && $params['status'] >= 0) {
            $filter[] = ['goods.status', '=', $params['status']];
        }

        if (isset($params['isConvertibility'])) {
            $filter[] = ['goods.is_convertibility', '=', $params['isConvertibility']];
        }

        $model  = new AdventureGoodsModel();
        $fields = '';

        if ( !empty($params['is_mobile'])) {
            $fields = ['store.title', 'store.pic_url', 'store.thum_url', 'store.detail_url', 'goods.img_url',
                'goods.id', 'goods.start_time', 'goods.end_time', 'goods.asset_expend_type', 'goods.asset_expend',
                'goods.fictitious_num', 'goods.lucky_num'
            ];
        }

        $items = $model->getAdventureGoods($filter, $fields, $page, $pageSize, $sort);
        $count = $model->count($filter);

        if ( !empty($params['is_mobile']) && !empty($items)) {
            foreach ($items as &$v) {
                !empty($v->img_url) && $v->pic_url = $v->img_url;
            }
        }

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
     * @throws \Exception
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
        $fields = ['adventure_id', 'store_goods_id', 'status', 'sort', 'lucky_num', 'fictitious_num', 'lucky_level', 'is_special', 'img_url', 'probability', 'special_probability', 'start_time', 'end_time', 'asset_expend', 'asset_expend_type', 'waiting_time', 'is_convertibility'];

        $insert = ToolsUtil::getData($fields, $params);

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
        $fields = ['adventure_id', 'store_goods_id', 'status', 'sort', 'lucky_num', 'fictitious_num', 'lucky_level', 'is_special', 'img_url', 'probability', 'special_probability', 'start_time', 'end_time', 'asset_expend', 'asset_expend_type', 'waiting_time', 'is_convertibility'];

        $insert = ToolsUtil::getData($fields, $params);

        (new AdventureGoodsModel())->updateDataKV(['id' => $params['id']], $insert);

        return [];
    }

    /**
     * 商店商品列表
     * @param array $params
     * @return array
     * @throws \Exception
     */
    public function storeGoodsItems(array $params)
    {
        $filter = [];

        !empty($params['title']) && $filter[] = ['title', 'like', '%' . $params['title'] . '%'];
        !empty($params['type']) && $filter[] = ['type', '=', $params['type']];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $model = new AdventureStoreModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        foreach ($items as &$value) {
            $used             = $model->stockSummary($value->id); // 已被用户领取的奖品
            $value->used      = $used;
            $value->available = $value->quantity - $used; // 剩余的库存

            if ($value->type === 'balance') {
                $value->source_num = $value->source_num / 100;
            }
        }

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
        $fields = ['title', 'type', 'source_num', 'detail_url', 'pic_url', 'thum_url', 'quantity', 'source_id'];
        $insert = ToolsUtil::getData($fields, $params);

        if ($insert['type'] === 'balance') {
            $insert['source_num'] = $insert['source_num'] * 100;
        }

        if ($insert['type'] === 'youzanCoupon' && !empty($insert['source_id'])) {
            $couponInfo = (new YouZanService())->youzanCouponDetail($insert['source_id'], FALSE);

            if (isset($couponInfo['data']['stock_qty'])) {
                if (intval($couponInfo['data']['stock_qty']) < $insert['quantity']) {
                    return ['code' => 66007, 'msg' => '有赞优惠券库存不足，请检查数据', 'data' => []];
                }
            }
        }

        (new AdventureStoreModel())->addData($insert);

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }

    /**
     * 修改基础商品
     * @param $params
     * @return array|mixed
     */
    public function updateStoreGoods($params)
    {
        $fields = ['title', 'type', 'source_num', 'detail_url', 'pic_url', 'thum_url', 'quantity', 'source_id', 'piiic'];

        $data = ToolsUtil::getData($fields, $params);

        if ($data['type'] === 'balance') {
            $data['source_num'] = $data['source_num'] * 100;
        }

        $item = $this->storeGoodsItem($params['id']);

        if ( !$item) {
            return ['code' => 66008, 'msg' => '商品不存在', 'data' => []];
        }

        if ($item['type'] === 'youzanCoupon') {
            $couponInfo = (new YouZanService())->youzanCouponDetail(intval($data['source_id']), FALSE);

            if (isset($couponInfo['data']['stock_qty'])) {
                if (intval($couponInfo['data']['stock_qty']) < $data['quantity']) {
                    return ['code' => 66009, 'msg' => '有赞优惠券库存不足，请检查数据', 'data' => []];
                }
            } else {
                return ['code' => 66010, 'msg' => '有赞优惠券不存在，请检查数据', 'data' => []];
            }
        }

        (new AdventureStoreModel())->updateDataKV(['id' => $params['id']], $data);

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }


    /**
     * 优惠券列表
     * @param array $params
     * @return array
     * @throws \Exception
     */
    public function couponItems(array $params)
    {
        $filter = [];

        !empty($params['batchNumber']) && $filter['batch_number'] = $params['batchNumber'];
        !empty($params['code']) && $filter['code'] = $params['code'];
        if (isset($params['status']) && $params['status'] >= 0) {
            $filter[] = ['status', '=', $params['status']];
        }

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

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
        $insert   = [];
        $code     = str_replace(['，', "\r\n", "\n"], [',', ',', ','], trim($params['code']));
        $codeList = explode(',', $code);

        foreach ($codeList as $value) {
            if ( !$value) continue;
            $insert[] = [
                'batch_number' => $params['batch_number'],
                'code'         => $value,
                'status'       => $params['status'],
                'remark'       => $params['remark'] ?? NULL
            ];
        }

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
            'batch_number' => $params['batch_number'],
            'code'         => $params['code'],
            'status'       => $params['status']
        ];

        !empty($params['remark']) && $insert['remark'] = $params['remark'];

        (new AdventureCouponModel())->updateDataKV(['id' => $params['id']], $insert);

        return [];
    }


    /**
     * 活动日志列表
     * @param $params
     * @return array|mixed
     */
    public function adventureLog($params)
    {
        $filter = [];

        !empty($params['adventureId']) && $filter[] = ['log.adventure_id', '=', $params['adventureId']];
        !empty($params['accountId']) && $filter[] = ['log.account_id', '=', $params['accountId']];
        !empty($params['nickname']) && $filter[] = ['log.nickname', 'like', '%' . $params['nickname'] . '%'];

        if (isset($params['adventureTitle']) && !empty($params['adventureTitle'])) {
            $filter[] = ['adventure.title', '=', $params['adventureTitle']];
        }

        if (isset($params['title']) && !empty($params['title'])) {
            $filter[] = ['store.title', '=', $params['title']];
        }

        if (isset($params['isLucky']) && $params['isLucky'] >= 0) {
            $filter[] = ['log.is_lucky', '=', intval($params['isLucky'])];
        }

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;
        $fields   = ['log.*', 'store.title', 'adventure.title as adventureTitle', 'adventure.run_lottery'];

        if ( !empty($params['is_mobile'])) {
            $fields = ['log.is_lucky', 'log.create_time', 'store.title', 'store.detail_url', 'log.nickname', 'log.account_id'];
        }

        $result = (new AdventureModel())->getAdventrueLog($filter, $fields, $page, $pageSize);

        foreach ($result['data'] as &$item) {
            $item->account_id = $item->account_id . '';
        }

        return [
            'list'     => $result['data'],
            'count'    => $result['count'],
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     *
     * 获取用户剩余抽奖次数
     */
    public function getUserResidueNum($params)
    {
        $num = 0;
        if (empty($params['accountId']) || empty($params['adventureId'])) {
            return 0;
        }

        $adventureItem = $this->item($params['adventureId']);

        $totalLogCount = (new AdventureModel())->adventrueLogCount([
            'adventure_id' => $params['adventureId'], 'account_id' => $params['accountId']
        ]);

        $daysLogCount = (new AdventureModel())->adventrueLogCount(
            [
                ['adventure_id', '=', $params['adventureId']],
                ['account_id', '=', $params['accountId']],
                ['create_time', '>', date("Y-m-d")],
            ]
        );

        if ($adventureItem['total_max'] > 0) {
            $num = $adventureItem['total_max'] - $totalLogCount;

            if ($adventureItem['days_max'] > 0) {
                return $adventureItem['days_max'] - $daysLogCount < $num ? $adventureItem['days_max'] - $daysLogCount : $num;
            } else {
                return $num;
            }
        }

        if ($adventureItem['days_max'] > 0) {
            return $adventureItem['days_max'] - $daysLogCount;
        }

        return $num;
    }

    /**
     * 活动素材列表
     * @param array $params
     * @return array
     */
    public function materialItems(array $params)
    {
        $filter = [];

        !empty($params['adventureId']) && $filter['adventure_id'] = $params['adventureId'];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 20;

        $model = new AdventureMaterialModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');

        $material = [];

        foreach ($items as $v) {
            $material[$v->key] = $v->content;
        }

        return $material;
    }


    /**
     * 获取第三方券码详情
     * @param array $params
     * @return array
     */
    public function getothersCoupon(array $params)
    {

        $goods  = $this->storeGoodsItem($params['storeId']);
        $coupon = (new AdventureCouponModel())->first(['code' => $params['couponCode']]);

        if ( !empty($coupon)) {
            $goods['remark']     = $coupon->remark;
            $goods['couponCode'] = $coupon->code;
        }

        return $goods;
    }

    /***
     * 获取活动参与记录详情
     * @param $filter
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function adventureLogItem(array $filter)
    {
        return (new AdventureModel())->getItem($filter);
    }

    /**
     * 参加活动
     */
    public function adventure($adventureId, $params)
    {
        $cacheKey = 'market:luckyDrawNum' . $adventureId . ':' . $params['accountId'];

        if ( !Redis::setnx($cacheKey, 1)) {
            return ['data' => [], 'msg' => '请求太快了,请稍后再试哦', 'code' => 66005];
        } else {
            Redis::expire($cacheKey, 2);
        }

        $adventureItem = $this->item($adventureId);

        if (empty($adventureItem) || $adventureItem['status'] != 1 || time() > strtotime($adventureItem['end_time']) || time() < strtotime($adventureItem['start_time'])) {
            return ['data' => [], 'msg' => '活动已结束', 'code' => 65001];
        }

        if ($adventureItem['total_max'] > 0) {
            $totalLogCount = (new AdventureModel())->adventrueLogCount(['adventure_id' => $adventureId, 'account_id' => $params['accountId']]);
            if ($totalLogCount >= $adventureItem['total_max']) {
                return ['data' => [], 'msg' => '已超过参与活动次数上限，请明天再来', 'code' => 65002];
            }
        }

        if ($adventureItem['days_max'] > 0) {
            $daysLogCount = (new AdventureModel())->adventrueLogCount(
                [
                    ['adventure_id', '=', $adventureId],
                    ['account_id', '=', $params['accountId']],
                    ['create_time', '>', date("Y-m-d")],
                ]
            );

            if ($daysLogCount >= $adventureItem['days_max']) {
                return ['data' => [], 'msg' => '今日次数已用完，请明天再来', 'code' => 65002];
            }
        }

        if ($adventureItem['sku_max'] > 0 && !empty($params['goodsId'])) {
            $activityGoods = $this->activityGoodsItem(intval($params['goodsId']));
            $totalLogCount = (new AdventureModel())->adventrueLogCount(['goods_id' => $activityGoods['id'], 'account_id' => $params['accountId'], 'store_goods_id' => $activityGoods['store_goods_id']]);
            if ($totalLogCount >= $adventureItem['sku_max']) {
                return ['data' => [], 'msg' => '已超过该商品参与次数上限,请持续关注', 'code' => 65002];
            }
        }

        if ( !empty($adventureItem['participant_setting'])) {
            $participantRes = $this->{$adventureItem['participant_setting']}($params);

            if ($participantRes['code'] != 200) {
                return ['data' => [], 'msg' => $participantRes['msg'], 'code' => $participantRes['code']];
            }
        }

        if ( !isset(self::START_ACTIVITY_METHOD[$adventureItem['type']])) {
            return ['data' => [], 'msg' => '活动已结束', 'code' => 65001];
        }

        $params['adventure_item'] = $adventureItem;

        return $this->{self::START_ACTIVITY_METHOD[$adventureItem['type']]}($adventureId, $params);
    }

    /**
     * 抽奖
     * @param $adventureId
     * @param $params
     * @return array
     */
    private function luckyDraw($adventureId, $params)
    {
        $adventure  = $params['adventure_item'];
        $checkAsset = ['accountId' => $params['accountId'], 'assetNum' => $adventure['asset_expend']];
        $assetNum   = $this->{self::CHECK_ASSET_FUNC[$adventure['asset_expend_type']]}($checkAsset);

        if ($assetNum['code'] != 200) {
            return ['data' => [], 'msg' => $assetNum['msg'], 'code' => $assetNum['code']];
        }

        $filter    = ['adventure_id' => $adventureId, 'status' => 1];
        $cacheKey  = 'market:luckyDrawNum:' . $adventureId . ':' . $params['accountId'];
        $isSpecial = 0;
        $cacheNum  = Redis::incr($cacheKey);

        if ($adventure['accelerated_num'] > 0 && $cacheNum > $adventure['accelerated_num']) {
            $filter    = ['adventure_id' => $adventureId, 'status' => 1, 'is_special' => 1];
            $isSpecial = 1;
        }

        if ($adventure['lucky_max'] > 0 && (new AdventureModel())->adventrueLogCount(['adventure_id' => $adventureId, 'is_lucky' => 1, 'account_id' => $params['accountId']]) >= $adventure['lucky_max']) {
            $filter = ['store.type' => 'defultLuck'];
        }

        $goods     = (new AdventureGoodsModel())->getAdventureGoods($filter);
        $luckGoods = [];
        foreach ($goods as $k => $v) {
            if ($v->lucky_num > 0) {
                $luckGoods = array_merge($luckGoods, array_fill(0, $isSpecial == 1 ? $v->special_probability : $v->probability, $v->id));
            }
        }

        if ( !$luckGoods) {
            return ['data' => [], 'msg' => '奖品已抽完,下次早点来哦', 'code' => 65004];
        }

        $randNum      = mt_rand(0, count($luckGoods) - 1);
        $adventureRes = $luckGoods[$randNum];
        Log::info('luckyDraw-randNum', [$params['accountId'], $luckGoods, $randNum, $adventureRes]);
        $goodsItem = (new AdventureGoodsModel())->getAdventureGoodsItem(['adventure_id' => $adventureId, 'goods.id' => $adventureRes]);
        $uniqueId  = $params['accountId'] . '-luckyDraw-' . time();
        $logParams = [
            'adventure_id'   => $adventureId,
            'goods_id'       => $adventureRes,
            'account_id'     => $params['accountId'],
            'nickname'       => $params['nickname'],
            'is_lucky'       => $goodsItem->type == 'defultLuck' ? 0 : 1,
            'unique_id'      => $uniqueId,
            'store_goods_id' => $goodsItem->store_id
        ];

        if ($adventure['asset_expend_type'] == 1) {

            $minus = [
                'mobile'    => $assetNum['data']['mobile'],
                'origin'    => 1,
                'scenario'  => 10,
                'num'       => $adventure['asset_expend'],
                'uniqueId'  => $uniqueId,
                'user_role' => 3
            ];

            $userbuguhua = (new BuguhuaService())->minusBuguhua($minus);

            if ($userbuguhua['code'] == 200) {

                $addRes = (new AdventureModel())->addPlayingLog($logParams);

                if ( !$addRes) {
                    return ['data' => [], 'msg' => '系统繁忙,稍后再试吧', 'code' => 65005];
                }

                $taskDetail = [
                    'accountId'   => $params['accountId'],
                    'rewardType'  => 1,
                    'rewardValue' => -1 * $adventure['asset_expend'],
                    'title'       => '抽奖活动消费',
                    'uniqueId'    => $uniqueId,
                    'status'      => 5,
                ];

                (new MiddleService())->addTaskDetail($taskDetail);

                $welfare = [
                    'accountId'       => $params['accountId'],
                    'mobile'          => $assetNum['data']['mobile'],
                    'activityGoodsId' => $goodsItem->id,
                    'storeId'         => $goodsItem->store_id,
                    'adventureId'     => $adventureId,
                ];

                (new AdventureWelfareService())->handel($welfare);
            } else {
                return ['data' => [], 'msg' => '系统繁忙,稍后再试吧', 'code' => 65005];
            }
        }

        if ( !$logParams['is_lucky']) {
            return ['data' => ['luck_id' => $adventureRes, 'is_lucky' => $logParams['is_lucky']], 'msg' => '很遗憾，未中奖', 'code' => 200];
        }

        Redis::del($cacheKey);

        return [
            'data' => [
                'luck_id'  => $adventureRes,
                'is_lucky' => $logParams['is_lucky']
            ],
            'msg'  => "恭喜你中奖了，获得了{$goodsItem->title}",
            'code' => 200
        ];
    }

    /**
     * 兑换商品
     * @param $adventureId
     * @param $params
     * @return array
     */
    private function conversion($adventureId, $params)
    {
        $filter    = ['adventure_id' => $adventureId, 'goods.id' => !empty($params['goodsId']) ? $params['goodsId'] : 0];
        $goodsItem = (new AdventureGoodsModel())->getAdventureGoodsItem($filter);

        if ( !$goodsItem || time() > strtotime($goodsItem->end_time) || time() < strtotime($goodsItem->start_time)) {
            return ['data' => [], 'msg' => "活动已结束", 'code' => 65006];
        }

        if (time() < strtotime($goodsItem->start_time) + $goodsItem->waiting_time) {
            return ['data' => [], 'msg' => "活动太火爆了,请稍后再试", 'code' => 65006];
        }

        if ($goodsItem->lucky_num <= 0) {
            return ['data' => [], 'msg' => "很遗憾,奖品兑换已抢光,请持续关注", 'code' => 65007];
        }

        $checkAsset = ['accountId' => $params['accountId'], 'assetNum' => $goodsItem->asset_expend];
        $assetNum   = $this->{self::CHECK_ASSET_FUNC[$goodsItem->asset_expend_type]}($checkAsset);

        if ($assetNum['code'] != 200) {
            return ['data' => [], 'msg' => $assetNum['msg'], 'code' => $assetNum['code']];
        }

        $uniqueId = $params['accountId'] . '-conversion-' . time();

        $logParams = [
            'adventure_id'   => $adventureId,
            'goods_id'       => $goodsItem->id,
            'account_id'     => $params['accountId'],
            'nickname'       => $params['nickname'],
            'headimgurl'     => $params['headimgurl'],
            'is_lucky'       => 1,
            'unique_id'      => $uniqueId,
            'store_goods_id' => $goodsItem->store_id,
            'attend_way'     => $goodsItem->asset_expend_type
        ];

        $welfare = [
            'accountId'       => $params['accountId'],
            'mobile'          => $assetNum['data']['mobile'],
            'activityGoodsId' => $goodsItem->id,
            'storeId'         => $goodsItem->store_id,
            'adventureId'     => $adventureId,
        ];

        if ($goodsItem->asset_expend_type == 1) {

            $minus = [
                'mobile'    => $assetNum['data']['mobile'],
                'origin'    => 1,
                'scenario'  => 10,
                'num'       => $goodsItem->asset_expend,
                'uniqueId'  => $uniqueId,
                'user_role' => 3
            ];

            $userbuguhua = (new BuguhuaService())->minusBuguhua($minus);

            if ($userbuguhua['code'] == 200) {

                $taskDetail = [
                    'accountId'   => $params['accountId'],
                    'rewardType'  => 1,
                    'rewardValue' => -1 * $goodsItem->asset_expend,
                    'title'       => '限时抢购消费',
                    'uniqueId'    => $uniqueId,
                    'status'      => 6
                ];

                (new MiddleService())->addTaskDetail($taskDetail);

                $sendWelfare = (new AdventureWelfareService())->handel($welfare);

                if ($sendWelfare['code'] == 200) {
                    !empty($sendWelfare['data']['coupon_code']) && $logParams['coupon_code'] = $sendWelfare['data']['coupon_code'];
                    (new AdventureModel())->addPlayingLog($logParams);
                }

            }

        } else if ($goodsItem->asset_expend_type == 3) {

            $minus = [
                'account_id' => $params['accountId'],
                'origin'     => 1,
                'scenario'   => 2,
                'num'        => $goodsItem->asset_expend,
                'uniqueId'   => $uniqueId,
            ];

            $userPrivilege = (new PrivilegeService())->minusPrivilege($minus);

            if ($userPrivilege['code'] == 200) {

                $sendWelfare = (new AdventureWelfareService())->handel($welfare);

                if ($sendWelfare['code'] == 200) {
                    !empty($sendWelfare['data']['coupon_code']) && $logParams['coupon_code'] = $sendWelfare['data']['coupon_code'];
                    (new AdventureModel())->addPlayingLog($logParams);
                }

            } else {
                return ['data' => [], 'msg' => '系统繁忙,稍后再试吧', 'code' => 65015];
            }
        }

        return ['data' => [], 'msg' => "兑换成功", 'code' => 200];
    }


    /**
     * 大牌天天抽
     * @param $adventureId
     * @param $params
     * @return array
     */
    private function dapaiDraw($adventureId, $params)
    {
        if (empty($params['attendWay'])) {
            return ['data' => [], 'msg' => "请选择您要使用的抽奖方式", 'code' => 65016];
        }

        $filter = ['adventure_id' => $adventureId, 'attend_way' => $params['attendWay'], 'account_id' => $params['accountId']];

        if ($params['attendWay'] == 4 && (new AdventureModel())->adventrueLogCount($filter)) {
            return ['data' => [], 'msg' => "您已参加过此类活动了,换其他参与发方式试试吧", 'code' => 65012];
        }

        $adventure  = $params['adventure_item'];
        $checkAsset = [
            'accountId'   => $params['accountId'],
            'assetNum'    => $adventure['asset_expend'],
            'adventureId' => $adventureId
        ];

        if ($params['attendWay'] == 3) {
            $checkAsset['assetNum'] = intval($adventure['asset_expend'] / 2);
        }

        $assetNum = $this->{self::CHECK_ASSET_FUNC[$params['attendWay']]}($checkAsset);
        if ($assetNum['code'] != 200) {
            return ['data' => [], 'msg' => $assetNum['msg'], 'code' => $assetNum['code']];
        }

        $uniqueId  = $params['accountId'] . '-dapaiDraw-' . $adventure['id'] . $params['attendWay'];
        $logParams = [
            'adventure_id'   => $adventureId,
            'account_id'     => $params['accountId'],
            'nickname'       => $params['nickname'],
            'headimgurl'     => $params['headimgurl'],
            'unique_id'      => $uniqueId,
            'attend_way'     => $params['attendWay'],
            'receive_status' => 1,
            'special_no'     => randomKeys(5, TRUE) . $params['attendWay']
        ];

        switch ($params['attendWay']) {
            case 1:
                $uniqueId .= time();
                $minus    = [
                    'mobile'    => $assetNum['data']['mobile'],
                    'origin'    => 1,
                    'scenario'  => 10,
                    'num'       => $checkAsset['assetNum'],
                    'uniqueId'  => $uniqueId,
                    'user_role' => 3
                ];

                $userbuguhua = (new BuguhuaService())->minusBuguhua($minus);

                if ($userbuguhua['code'] == 200) {
                    $logParams['unique_id'] = $uniqueId;
                    (new AdventureModel())->insertDiyData($logParams);
                    (new AdventureModel())->increment('initial_participate_num', ['id' => $adventureId]);

                } else {
                    return ['data' => [], 'msg' => '系统繁忙,稍后再试吧', 'code' => 65014];
                }

                break;
            case 3:
                $uniqueId .= time();
                $minus    = [
                    'account_id' => $params['accountId'],
                    'origin'     => 1,
                    'scenario'   => 1,
                    'num'        => $checkAsset['assetNum'],
                    'uniqueId'   => $uniqueId,
                ];

                $userPrivilege = (new PrivilegeService())->minusPrivilege($minus);

                if ($userPrivilege['code'] == 200) {
                    $logParams['unique_id'] = $uniqueId;
                    (new AdventureModel())->insertDiyData($logParams);
                    (new AdventureModel())->increment('initial_participate_num', ['id' => $adventureId]);
                } else {
                    return ['data' => [], 'msg' => '系统繁忙,稍后再试吧', 'code' => 65015];
                }

                break;
            case 4:

                (new AdventureModel())->insertDiyData($logParams);
                (new AdventureModel())->increment('initial_participate_num', ['id' => $adventureId]);
                break;
        }

        return ['data' => [], 'msg' => "success", 'code' => 200];
    }

    /**
     * 活动开奖,暂定按类型开奖,后期升级
     */
    public function adventureLottery()
    {
        $lockKey = 'market:adventure:adventureLottery';

        if ( !Redis::setnx($lockKey, 1)) {
            return ['data' => [], 'msg' => '正在开奖中，请稍后再试', 'code' => 400];
        } else {
            Redis::expire($lockKey, 50);
        }

        $filter = [
            ['type', '=', 4],
            ['run_lottery', '=', 1],
            ['end_time', '<', date('Y-m-d H:i:s')],
        ];

        $adventureModel = new AdventureModel();
        $items          = $adventureModel->search($filter);

        foreach ($items as $v) {
            if (empty($v)) {
                continue;
            }

            $adventureId    = $v->id;
            $goodsFilter    = ['adventure_id' => $adventureId, 'is_special' => 0, 'is_convertibility' => 0];
            $adventureGoods = (new AdventureGoodsModel())->getAdventureGoods($goodsFilter, [], 0, 100, ['lucky_level', 'desc']);
            if (empty($adventureGoods)) {
                $adventureModel->saveData(['id' => $adventureId], ['run_lottery' => 3], 'market_adventures');
                continue;
            }

            $preferentialFilter = [
                'adventure_id' => $adventureId,
                'is_lucky'     => 0,
                'preferential' => 1,
            ];

            $preferential = $adventureModel->getRowIds($preferentialFilter);

            if ( !empty($preferential)) {
                foreach ($preferential as $v) {
                    $log      = $adventureModel->getItem(['id' => $v]);
                    $saveData = [
                        'goods_id'       => $log->goods_id,
                        'store_goods_id' => $log->store_goods_id,
                        'is_lucky'       => 1,
                    ];

                    if ($adventureModel->saveWinningStatus($log->id, $saveData)) {
                        $this->noticeLottery([
                            'accountId'   => $log->account_id,
                            'nickname'    => $log->nickname,
                            'adventureId' => $adventureId
                        ]);
                    }
                }
            }

            $users = $adventureModel->getRowIds(['adventure_id' => $adventureId, 'is_lucky' => 0]);

            if (empty($users)) {
                $adventureModel->saveData(['id' => $adventureId], ['run_lottery' => 3], 'market_adventures');
                continue;
            }

            $adventureModel->saveData(['id' => $adventureId], ['run_lottery' => 2], 'market_adventures');
            shuffle($users);
            shuffle($users);

            foreach ($adventureGoods as $goods) {
                if ($goods->lucky_num > 0) {
                    $luckUser = array_slice($users, 0, $goods->lucky_num);
                    if ( !empty($luckUser)) {
                        foreach ($luckUser as $v) {
                            $log = $adventureModel->getItem(['id' => $v]);

                            $saveData = [
                                'goods_id'       => $goods->id,
                                'store_goods_id' => $goods->store_goods_id,
                                'is_lucky'       => 1,
                            ];

                            if ($adventureModel->saveWinningStatus($log->id, $saveData)) {
                                unset($users[array_search($log->id, $users)]);
                                $this->noticeLottery([
                                    'accountId'   => $log->account_id,
                                    'nickname'    => $log->nickname,
                                    'adventureId' => $adventureId
                                ]);
                            }
                        }
                    }
                }
            }

            $adventureModel->saveData(['id' => $adventureId], ['run_lottery' => 3], 'market_adventures');
        }

        Redis::del($lockKey);

        return ['data' => [], 'msg' => "success", 'code' => 200];
    }

    /**
     * 领取奖励
     * @param $params
     * @return array
     */
    public function receiveLottery($params)
    {
        $cacheKey = 'market:receiveLottery' . $params['id'] . ':' . $params['accountId'];

        if ( !Redis::setnx($cacheKey, 1)) {
            return ['data' => [], 'msg' => '请求太快了,请稍后再试哦', 'code' => 66005];
        } else {
            Redis::expire($cacheKey, 1);
        }

        $fields = ['log.id', 'log.account_id', 'log.store_goods_id', 'log.adventure_id', 'store.type', 'adventure.end_time',
            'log.receive_status'
        ];
        $filter = ['log.id' => $params['id'], 'log.is_lucky' => 1, 'log.account_id' => $params['accountId']];
        $log    = (new AdventureModel())->attendLogItem($fields, $filter);

        if (empty($log)) {
            return ['data' => [], 'msg' => '未查询到您的待领取记录', 'code' => 65019];
        }

        if ($log->receive_status != 1) {
            return ['data' => [], 'msg' => '已领取该奖励，换一个试试呗', 'code' => 65020];
        }

        if ($log->type == 'youzanCoupon' && time() - strtotime($log->end_time) > 604800) {
            return ['data' => [], 'msg' => '您的中奖记录已过期,请参与其他抽奖活动吧', 'code' => 65022];
        }

        $welfare = [
            'accountId'   => $log->account_id,
            'storeId'     => $log->store_goods_id,
            'adventureId' => $log->adventure_id,
        ];

        $wlefareRes = (new AdventureWelfareService())->handel($welfare);

        if ($wlefareRes['code'] == 200) {
            (new AdventureModel())->saveData(['id' => $log->id], ['receive_status' => 2]);

            return ['data' => [], 'msg' => '领取成功', 'code' => 200];
        }

        return ['data' => [], 'msg' => '未查询到您的待领取记录，请稍后再试', 'code' => 65025];
    }

    /**
     * 大牌免费拿
     */
    public function dapaiConversion($adventureId, $params)
    {
        $cacheKey = 'market:dapaiConversion' . $adventureId . ':' . $params['accountId'];

        if ( !Redis::setnx($cacheKey, 1)) {
            return ['data' => [], 'msg' => '请求太快了,请稍后再试哦', 'code' => 66005];
        } else {
            Redis::expire($cacheKey, 2);
        }

        $adventureItem = $this->item($adventureId);

        if (empty($adventureItem) || $adventureItem['status'] != 1 || time() > strtotime($adventureItem['end_time']) || time() < strtotime($adventureItem['start_time'])) {
            return ['data' => [], 'msg' => '活动已结束', 'code' => 65001];
        }

        $filter = ['adventure_id' => $adventureId, 'is_convertibility' => 1, 'status' => 1];
        $goods  = (new AdventureModel())->getItem($filter, 'market_adventure_goods');

        if (empty($goods)) {
            return ['data' => [], 'msg' => '奖品已抢光,下次早点来哦', 'code' => 65002];
        }

        if ($adventureItem['sku_max'] > 0) {
            $totalLogCount = (new AdventureModel())->adventrueLogCount(['goods_id' => $goods->id, 'account_id' => $params['accountId'], 'adventure_id' => $adventureId]);

            if ($totalLogCount >= $adventureItem['sku_max']) {
                return ['data' => [], 'msg' => "已超过该商品参与次数上限,请持续关注", 'code' => 65002];
            }
        }

        $params['goodsId']        = $goods->id;
        $params['adventure_item'] = $adventureItem;

        return $this->conversion($adventureId, $params);
    }

    /**
     * 抽奖码
     * @param $params
     * @return mixed
     */
    public function specialno($params)
    {
        $filter = [
            ['log.adventure_id', '=', $params['adventureId']],
            ['log.account_id', '=', $params['accountId']],
            ['log.special_no', '<>', '']
        ];

        $fields = ['log.special_no', 'adventure.end_time'];
        $result = (new AdventureModel())->getAdventrueLog($filter, $fields);

        return $result['data'];
    }

    /**
     * 累计参与次数
     * @param $params
     * @return mixed
     */
    public function adventureStatistics($params)
    {
        $filter = [
            ['adventure_id', '=', $params['adventureId']],
            ['account_id', '=', $params['accountId']],
            ['special_no', '<>', '']
        ];

        return (new AdventureModel())->adventrueLogCount($filter);
    }


    /**
     * 参与方式
     * @param $params
     * @return mixed
     */
    public function attendType($params)
    {
        $filter = ['adventure_id' => $params['adventureId'], 'attend_way' => 4, 'account_id' => $params['accountId']];
        $num    = (new AdventureModel())->adventrueLogCount($filter);

        $item = $this->item($params['adventureId']);

        $res = [
            'checkAssistance' => $num > 0 ? FALSE : TRUE,
            'runLottery'      => $item['run_lottery']
        ];

        if ($item['asset_expend_type'] == 1) {
            $res['buguhuaNum']   = $item['asset_expend'];
            $res['privilegeNum'] = intval($item['asset_expend'] / 2);
        }

        if ($item['asset_expend_type'] == 3) {
            $res['buguhuaNum']   = $item['asset_expend'] * 2;
            $res['privilegeNum'] = $item['asset_expend'];
        }

        return $res;
    }

    /**
     * 我的参与记录
     * @param $params
     * @return array
     */
    public function dapaiAttendLog($params)
    {
        $filter = [];

        $filter[] = ['adventure.type', '=', $params['type']];
        $filter[] = ['log.account_id', '=', $params['accountId']];
        $filter[] = ['log.special_no', '<>', ''];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $fields = ['adventure.id', 'adventure.title', 'adventure.pic_url', 'adventure.end_time'];
        $items  = (new AdventureModel())->searchMyadventureLog($filter, $fields, $page, $pageSize);

        if (empty($items)) {
            return [];
        }

        $ids    = [];
        $result = [];
        foreach ($items as $v) {
            $ids[]          = $v->id;
            $v->is_lucky    = 0;
            $result[$v->id] = $v;
        }
        $fields = ['store.title', 'store.detail_url', 'log.special_no', 'log.is_lucky', 'adventure.id', 'goods.lucky_level',
            'log.receive_status', 'log.id as logId'
        ];

        $filter = [['log.special_no', '<>', ''], ['log.account_id', '=', $params['accountId']]];
        $logs   = (new AdventureModel())->attendLogs($fields, $filter, ['log.adventure_id', $ids]);

        foreach ($logs as $log) {

            if ($log->is_lucky == 1) {
                $result[$log->id]->is_lucky = 1;
            }

            $result[$log->id]->attendLog[] = $log;
        }

        return [
            'list'     => array_values($result),
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 我的未参与记录
     * @params $params
     */
    public function notAttendLog($params)
    {
        $items = (new AdventureModel())->dapaiAdventures($params['accountId']);
        $data  = [];
        foreach ($items as $v) {
            if (is_null($v->logId)) {
                $data[] = $v;
            }
        }

        return $data;
    }

    /**
     * 弹幕
     * @param $params
     * @return array
     */
    public function barrage($params)
    {
        $filter = [
            ['adventure.type', '=', $params['type']]
        ];

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 100;

        $fields = ['log.nickname', 'log.headimgurl', 'store.title as goods_title', 'adventure.title'];
        $result = (new AdventureModel())->getBarrage($filter, $fields, $page, $pageSize, FALSE);

        return $result;
    }

    /**
     * 大牌首页集合数据
     * @param $params
     * @return array
     */
    public function dapaiIndexData($params)
    {
        $result           = [];
        $result['notice'] = env('DAPAI_NOTICE');

        $buguhua              = (new BuguhuaService())->getBuguhua(['mobile' => $params['user']['phone'], 'user_role' => 3]);
        $result['buguhua']    = $buguhua['data']['totalNum'];
        $privileges           = (new PrivilegeService())->getPrivilege(['account_id' => $params['user']['accountId']]);
        $result['privileges'] = $privileges['data']['totalNum'];

        $model = new AdventureModel();

        $date   = date("Y-m-d H:i:s");
        $filter = [
            ['adventure.type', '=', 4],
            ['adventure.run_lottery', '=', 1],
            ['adventure.start_time', '<', $date],
            ['log.account_id', '=', $params['user']['accountId']]
        ];

        $num = $model->count([
            ['type', '=', 4],
            ['run_lottery', '=', 1],
            ['start_time', '<', $date]
        ]);

        $myadventureLog   = $model->searchMyadventureLog($filter, ['adventure.id']);
        $lastAdventures   = $model->userlastAdventures($params['user']['accountId']);
        $penultAdventures = $model->getpenultAdventures();

        $absentNum                = $num - count($myadventureLog);
        $result['adventuresNum']  = $num;
        $result['absentNum']      = $absentNum > 0 ? $absentNum : 0;
        $result['penultActivity'] = $penultAdventures;
        $result['latestActivity'] = $lastAdventures;
        $result['headerList']     = (new MiddleService())->selectOperateActivity();

        return $result;
    }

    /**
     * 获取参与用户
     * @param $params
     * @return array
     */
    public function adventureUsers($params)
    {
        $fields = ['log.nickname', 'log.headimgurl'];
        $filter = ['adventure.id' => $params['adventureId']];

        $page     = isset($params['page']) ? intval($params['page']) : 0;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 0;

        $logs = (new AdventureModel())->attendLogs($fields, $filter, [], $page, $pageSize);

        return $logs;
    }

    /**
     * 获取中奖用户
     * @param $params
     * @return array
     */
    public function luckUsers($params)
    {
        $fields = ['log.nickname', 'log.headimgurl', 'goods.lucky_level'];
        $filter = ['log.is_lucky' => 1, 'goods.is_convertibility' => 0];
        !empty($params['adventureId']) && $filter['adventure.id'] = $params['adventureId'];

        $page     = isset($params['page']) ? intval($params['page']) : 0;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 0;

        $logs = (new AdventureModel())->attendLogs($fields, $filter, [], $page, $pageSize);

        $data = [];
        if ( !empty($logs)) {
            foreach ($logs as $v) {
                $data[$v->lucky_level][] = $v;
            }
        }

        return $data;
    }

    public function convertibilityGoods($params)
    {
        $filter = ['adventure_id' => $params['adventureId'], 'is_convertibility' => 1];

        return (new AdventureModel())->getItem($filter, 'market_adventure_goods');

    }

    /**
     * 添加幸运名单
     * @param $params
     * @return array
     */
    public function addLuckUser($params)
    {
        $logItem = $this->adventureLogItem(['id' => $params['id']]);
        if (empty($logItem) || $logItem->is_lucky == 1) {
            return ['code' => 65021, 'msg' => '无效的id', 'data' => []];
        }

        $goodsItem = $this->activityGoodsItem($params['goodsId']);
        if (empty($goodsItem)) {
            return ['code' => 65021, 'msg' => '无效的goodsId', 'data' => []];
        }

        $data = ['goods_id' => $goodsItem['id'], 'store_goods_id' => $goodsItem['store_goods_id'], 'preferential' => 1];
        (new AdventureModel())->saveData(['id' => $params['id']], $data);

        return ['code' => 200, 'msg' => 'success', 'data' => []];
    }

    /**
     * 中奖通知
     * @param $params
     */
    private function noticeLottery($params)
    {
        //临时调整,下次迭代优化
        //$url   = env('APP_URL') . '/v1/adventure/index?adventureId=' . $params['adventureId'];
        $url     = 'http://s.doctopia.com.cn/r/18WkI9';
        $content = [
            'toUserAccountId' => $params['accountId'],
            'content'         => "{$params['nickname']}恭喜您中奖啦!\n点击中奖结果领取奖品↓\n\n中奖结果:\n{$url}",
        ];

        (new MsgService())->appMsgDiycontent($content);
    }

    /**
     * 检查用户布谷花数量是否充足
     */
    private function checkBuguhua($params)
    {
        if (empty($params['accountId']) || empty($params['assetNum'])) {
            return ['code' => 65021, 'msg' => '系统繁忙，请稍后再试', 'data' => []];
        }

        $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);
        if (empty($user) || empty($user['phone'])) {
            return ['code' => 65021, 'msg' => '您的布谷花数量不足，赶快去获取吧', 'data' => []];
        }
        $userbuguhua = (new BuguhuaService())->getBuguhua(['mobile' => $user['phone'], 'user_role' => 3]);

        if ($userbuguhua['data']['totalNum'] < $params['assetNum']) {
            return ['code' => 65021, 'msg' => '您的布谷花数量不足，赶快去获取吧', 'data' => []];
        }

        return [
            'code' => 200,
            'msg'  => 'success',
            'data' => ['mobile' => $user['phone'], 'totalNum' => $userbuguhua['data']['totalNum']]
        ];

    }

    /**
     * 检查用户余额是否充足
     * @TODO 需要调用JAVA接口查询用户余额，暂不开放
     */
    private function checkBalance($params)
    {
        return ['code' => 65021, 'msg' => '您的余额不足，试试其他方式参与吧', 'data' => []];
    }

    /**
     * 检查用户权益卡
     */
    private function checkPrivilege($params)
    {
        if (empty($params['accountId']) || empty($params['assetNum'])) {
            return ['code' => 65021, 'msg' => '系统繁忙，请稍后再试', 'data' => []];
        }

        $user = (new MiddleService())->getMiddleUserByCache($params['accountId']);
        if (empty($user) || empty($user['phone'])) {
            return ['code' => 65021, 'msg' => '您的特权卡数量不足，赶快去获取吧', 'data' => []];
        }

        $privilege = (new PrivilegeService())->getPrivilege(['account_id' => $params['accountId']]);

        if ($privilege['data']['totalNum'] < $params['assetNum']) {
            return ['code' => 65021, 'msg' => '您的特权卡数量不足，赶快去获取吧', 'data' => []];
        }

        return [
            'code' => 200,
            'msg'  => 'success',
            'data' => ['mobile' => $user['phone'], 'totalNum' => $privilege['data']['totalNum']]
        ];
    }

    /**
     * 检查用户助力次数
     * @return bool
     */
    private function checkAssistance($params)
    {
        if (empty($params['accountId'])) {
            return ['code' => 65021, 'msg' => '系统繁忙，请稍后再试', 'data' => []];
        }

        $cacheKey = 'market:adventureassistance:' . $params['adventureId'] . ':' . $params['accountId'];
        $res      = Redis::get($cacheKey);

        if (empty($res)) {
            return ['code' => 65021, 'msg' => '您还未邀请好友助力,赶快邀请吧', 'data' => []];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['accountId' => $params['accountId']]];
    }

    /**
     * 扩展方法由活动字段[participant_setting]控制,校验参加活动权限
     *
     * @param $params
     * @return array
     */
    private function accumulativeSign($params)
    {
        $record = (new ActivityUserModel())->first(['mobile' => $params['mobile']]);
        if (empty($record) || empty($record->id)) {
            return ['code' => 65009, 'msg' => '需要在APP内累计签到三天才能参加活动哦，赶快去签到吧'];
        }

        $sign = (new MarketSignInRecordModel())->countSignDay($record->id);
        if ($sign < 3) {
            return ['code' => 65010, 'msg' => '需要在APP内累计签到三天才能参加活动哦，赶快去签到吧'];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 活动商品列表
     * @param array $params
     * @return array
     * @throws \Exception
     */
    public function activityGoodsList(array $params)
    {
        $filter = [];

        !empty($params['adventureTitle']) && $filter[] = ['adventure.title', 'like', '%' . $params['adventureTitle'] . '%'];
        !empty($params['title']) && $filter[] = ['store.title', 'like', '%' . $params['title'] . '%'];
        if (isset($params['status']) && $params['status'] >= 0) {
            $filter[] = ['goods.status', '=', $params['status']];
        }

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $model = new AdventureGoodsModel();

        $fields = '';
        $items  = $model->getAdventureGoodsList($filter, $fields, $page, $pageSize);
        $count  = $model->getAdventureGoodsList($filter, $fields, $page, $pageSize, TRUE);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 新增素材
     * @param $params
     * @return array
     */
    public function storeMaterial($params)
    {
        $data = [];
        foreach ($params as $value) {
            $data[] = [
                'adventure_id' => $value['adventure_id'],
                'key'          => $value['key'],
                'content'      => $value['content'],
                'description'  => $value['description'] ?? NULL,
                'type'         => $value['type'] ?? 1,
            ];
        }

        $result = (new AdventureMaterialModel())->insert($data);
        if ($result) {
            return ToolsUtil::result();
        } else {
            return ToolsUtil::result(500, '新增素材失败');
        }
    }

    /**
     * 更新素材
     * @param $params
     * @return array
     */
    public function updateMaterial($params)
    {
        $model = new AdventureMaterialModel();

        foreach ($params as $value) {
            $data = [
                'key'         => $value['key'],
                'content'     => $value['content'],
                'description' => $value['description'] ?? NULL,
                'type'        => $value['type'] ?? 1,
            ];
            $model->updateById($data, $value['id']);
        }

        return ToolsUtil::result();
    }


    /**
     * 奖品类型选择
     */
    public function selfStoreTypeList()
    {
        return [
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_BUGUHUA,
                'val' => '布谷花'
            ],
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_YZCOUPON,
                'val' => '实物奖品'
            ],
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_BALANCE,
                'val' => '现金红包'
            ],
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_OTCOUPON,
                'val' => '第三方优惠券'
            ],
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_PRIVILEGE,
                'val' => '特权卡'
            ],
            [
                'key' => AdventureStoreModel::ADVENTURE_STORE_CREDITS,
                'val' => '壹学分'
            ]
        ];
    }
}
