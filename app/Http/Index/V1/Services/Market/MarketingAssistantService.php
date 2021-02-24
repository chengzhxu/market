<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MarketingAssistantSe.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/8 11:34
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Market;

use App\Http\Index\V1\Models\Market\MallTagCategoryModel;
use App\Http\Index\V1\Models\Market\MallTagModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Redis;

class MarketingAssistantService
{
    public function getMalltags(array $params, $user = [])
    {
        $filter = [];

        !empty($params['status']) && $filter['tags.status'] = $params['status'];
        !empty($params['status']) && $filter['category.status'] = $params['status'];

        $items = (new MallTagModel())->getItems($filter);

        $data = [];
        if ( !empty($items)) {
            foreach ($items as $v) {
                $data[$v->category_id]['category_title']   = $v->title;
                $data[$v->category_id]['tags'][$v->tag_id] = $v->name;
                $data[$v->category_id]['category_id']      = $v->category_id;
            }

            if ( !empty($user) && !empty($user['accountId'])) {
                $recommendGoods = (new MarketingAssistantService())->getMyRecommend(['accountId' => $user['accountId']]);
                if ( !empty($recommendGoods)) {
                    $recommend = [
                        'category_title' => '最近推荐商品',
                        'category_id'    => 0,
                        'tags'           => [
                            '00000' => '全部'
                        ],
                    ];
                    array_unshift($data, $recommend);
                }
            }
        }

        return array_values($data);
    }

    public function getTagItems(array $params)
    {
        $filter = [];

        !empty($params['tagId']) && $filter['tags.tag_id'] = $params['tagId'];
        !empty($params['name']) && $filter['tags.name'] = $params['name'];
        !empty($params['status']) && $filter['tags.status'] = $params['status'];
        !empty($params['categoryId']) && $filter['tags.category_id'] = $params['categoryId'];

        $page     = !empty($params['page']) ? $params['page'] : 0;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $items = (new MallTagModel())->getItems($filter, $page, $pageSize);
        $count = (new MallTagModel())->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * 获取带货商品列表
     * @param $filter
     * @return array
     */
    public function getFenxiaoGoos(array $filter, $user = [])
    {
        $redisKey = 'market:fxGoods:' . md5(json_encode($filter));
        !empty($user['accountId']) && $redisKey .= $user['accountId'];

        if (Redis::exists($redisKey)) {
            return json_decode(Redis::get($redisKey), TRUE);
        }

        $items = (new MiddleService())->getMarketSalesGoods($filter);

        if ( !$items) {
            return [];
        }

        foreach ($items['data']['records'] as $k => $v) {
            if ( !empty($v['activityPrice']) && $v['activityPrice'] > 0 && $v['activityPrice'] < $v['price']) {
                $v['price']                            = $v['activityPrice'];
                $items['data']['records'][$k]['price'] = $v['activityPrice'];
            }

            Redis::hMset('market:fxGoods:' . $v['itemId'], $v);
        }

        Redis::setex($redisKey, 600, json_encode($items['data']));

        return $items['data'];
    }

    public function createRecommendLog(array $params)
    {
        $data = [
            'referrer_id' => $params['docAccountId'],
            'goods_id'    => $params['itemId'],
            'source'      => $params['source']
        ];
        !empty($params['conAccountId']) && $data['consumer_id'] = $params['conAccountId'];
        $model = new MallTagModel();
        $id    = $model->addRecommendLog($data, 'market_mall_recommend_log');

        if ($id) {
            $item = $model->getRecommendanalyseItem(['referrer_id' => $params['docAccountId'], 'goods_id' => $params['itemId']]);

            if ($item) {
                $model->save(['id' => $item->id], 'rec_number');
            } else {
                $model->addRecommendLog(
                    ['referrer_id' => $params['docAccountId'], 'goods_id' => $params['itemId']], 'market_mall_recommend_analyse'
                );
            }
        }

        return [];
    }

    public function getMyRecommend(array $params)
    {
        $filter = [
            'referrer_id' => $params['accountId']
        ];

        $items     = (new MallTagModel())->getAnalyseItems($filter, 1, 30, ['goods_id']);
        $goodsList = [];
        if (empty($items)) {
            return $goodsList;
        }

        foreach ($items as $v) {
            $goodsList[] = $v->goods_id;
        }

        return $goodsList;
    }
}