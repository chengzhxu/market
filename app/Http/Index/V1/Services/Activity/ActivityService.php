<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  ActivityService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 13:08
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use App\Http\Index\V1\Models\Market\PartnerQrcodeModel;
use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use App\Utils\ToolsUtil;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Services\YouZanService;
use App\Http\Index\V1\Models\Activity\DapaiModel;
use App\Http\Index\V1\Models\Activity\ActivityUserModel;
use App\Http\Index\V1\Services\Asset\BuguhuaService;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Redis;

class ActivityService
{
    private $dapaiModel;

    public function __construct()
    {
        $this->dapaiModel = new DapaiModel();
    }

    /**
     * 获取单次活动商品列表
     *
     * @param $params
     * @return array
     */
    public function getMyactivityItems($params)
    {
        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $params['periodsId']]);

        if ( !$subActivityItem) {
            return ['code' => 62015, 'msg' => '活动不存在', 'data' => []];
        }

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;
        $filter   = [
            ['goods.periods_id', '=', $subActivityItem->id],
            ['goods.status', '=', 1],
            ['goods.is_delete', '=', 0]
        ];

        $data = $this->dapaiModel->getGoodsList($filter, $params['userId'], $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
                $v['lotteryStatus'] = strtotime($v['lotteryTime']) > time() ? 1 : 2;
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    /**
     * 消耗布谷花进行抽奖
     *
     * @param $params
     * @return array
     */
    public function attendActivity($params)
    {
        $user = (new ActivityUserModel())->userInfo(['id' => $params['userId']]);

        if ( !$user) {
            return ['code' => 62016, 'msg' => '用户不存在', 'data' => []];
        }

        $goods = $this->dapaiModel->subActivityItem(['goods.id' => $params['subGoodsId']]);

        if ( !$goods) {
            return ['code' => 62019, 'msg' => '商品不存在', 'data' => []];
        }

        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $goods->periods_id]);

        if ( !$subActivityItem || time() < strtotime($subActivityItem->start_time)
            || time() > strtotime($subActivityItem->end_time)) {
            return ['code' => 62017, 'msg' => '活动不存在或已结束', 'data' => []];
        }

        $buguhuaService = new BuguhuaService();
        $userbuguhua    = $buguhuaService->getBuguhua(['mobile' => $user->mobile, 'user_role' => 3]);

        if ($userbuguhua['data']['totalNum'] < $goods->asset_number) {
            return ['code' => 62020, 'msg' => '布谷花数量不足', 'data' => []];
        }

        $filter = [
            'user_id'    => $params['userId'],
            'periods_id' => $goods->periods_id,
            'prizes_id'  => $goods->goods_id
        ];

        $attendLog = $this->dapaiModel->attendItem($filter);

        if ($attendLog) {
            return ['code' => 62018, 'msg' => '您已参加此活动', 'data' => []];
        }

        $data = [
            'user_id'        => $params['userId'],
            'periods_id'     => $goods->periods_id,
            'prizes_id'      => $goods->goods_id,
            'activity_id'    => $subActivityItem->activity_id,
            'activity_goods' => $params['subGoodsId']
        ];

        $id = $this->dapaiModel->attendActivity($data);

        if ($id) {
            $minus = [
                'mobile'    => $user->mobile,
                'origin'    => 1,
                'scenario'  => 6,
                'num'       => $goods->asset_number,
                'uniqueId'  => randomKeys() . time(),
                'user_role' => 3
            ];

            $buguhuaService->minusBuguhua($minus);
            $this->dapaiModel->increment(['id' => $goods->id], 'attend_users');

            (new MiddleService())->pushEvent([
                'accountType' => 'mobile',
                'accountId'   => (string)$user->mobile,
                'lotteryId'   => (string)$goods->id,
                'finishTime'  => date('Y-m-d H:i:s'),
            ], 'ACTIVITY', 'FINISH_LOTTERY');

        }

        return ['code' => 200, 'msg' => "参与成功\n {$goods->lottery_time}开奖", 'data' => []];
    }


    public function getAttendHistory($params)
    {
        $filter = [
            'log.user_id'    => $params['userId'],
            'log.periods_id' => $params['periodsId'],
        ];

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;
        $data     = $this->dapaiModel->attendLog($filter, $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function getWinningHistory($params)
    {
        $filter = [
            'log.user_id'    => $params['userId'],
            'log.periods_id' => $params['periodsId'],
        ];

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;
        $data     = $this->dapaiModel->winningLog($filter, $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    /**
     * 抽奖详情
     *
     * @params $params
     * @return array $attendStatus 1.未抽奖，2.已抽奖未中奖，3.已中奖，4已领取
     */
    public function getAttendItem($params)
    {
        $goods = $this->dapaiModel->subActivityItem(['goods.id' => $params['subGoodsId']]);

        if ( !$goods) {
            return ['code' => 62021, 'msg' => '活动商品不存在', 'data' => []];
        }

        $filter = [
            'goods.goods_id'   => $goods->goods_id,
            'goods.periods_id' => $goods->periods_id,
        ];

        $lotteryItem = $this->dapaiModel->lotteryItem($filter, $params['userId']);

        if (empty($lotteryItem)) {
            return ['code' => 60022, 'msg' => '抽奖详情不存在', 'data' => []];
        }

        $data = object2array($lotteryItem);
        transformToCameKeys($data);
        $data['attendStatus'] = 1;

        if ($data['attendTime'] > 0) {
            $data['attendStatus'] = 2;
        }

        if ($data['attendTime'] > 0 && !empty($data['winId'])) {
            $data['attendStatus'] = 3;
        }

        if ($data['giveTime'] > 0 && !empty($data['promocardId']) && empty($data['orderSn'])) {

            $userCoupon = (new YouZanService())->youzanUserumpPromocardGet($data['promocardId']);
            $userCoupon = json_decode($userCoupon, TRUE);
            if ( !empty($userCoupon['data']) && $userCoupon['data']['is_used'] == 1) {
                $updateData = [
                    'order_sn'       => $userCoupon['data']['used_in_order_no'],
                    'receive_status' => 2
                ];
                $this->dapaiModel->updateDataKV(['id' => $data['winId']], $updateData, 'market.market_activity_winning_log');
                $data['attendStatus'] = 4;
                $data['orderSn']      = $userCoupon['data']['used_in_order_no'];
            }
        }

        if ($data['receiveStatus'] == 2) {
            $data['attendStatus'] = 4;
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }


    public function getAttendUserList($params)
    {
        $filter = [
            'attUser.periods_id' => $params['periodsId']
        ];

        !empty($params['prizesId']) && $filter['attUser.activity_goods'] = $params['prizesId'];

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;
        $data     = $this->dapaiModel->attendUsers($filter, $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
                if ( !empty($v['headimgurl'])) {
                    $v['headimgurl'] = $v['headimgurl'];
                } else if ( !empty($v['appHeadimgurl'])) {
                    $v['headimgurl'] = $v['appHeadimgurl'];
                } else {
                    $v['headimgurl'] = 'https://101onlinetest.doctopia.com.cn/defaultheader.png';
                }

                if ( !empty($v['nickname'])) {
                    $v['nickname'] = $v['nickname'];
                } else if ( !empty($v['appNickname'])) {
                    $v['nickname'] = $v['appNickname'];
                } else {
                    $v['nickname'] = '布谷妈妈';
                }
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function getWinningUserList($params)
    {
        $filter = [
            'winUser.periods_id' => $params['periodsId']
        ];

        if ( !empty($params['prizesId'])) {
            $item                        = $this->dapaiModel->getSubGoodsInfo(['id' => $params['prizesId']]);
            $filter['winUser.prizes_id'] = $item->goods_id;
        }

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;
        $data     = $this->dapaiModel->winningUsers($filter, $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
                if ( !empty($v['headimgurl'])) {
                    $v['headimgurl'] = $v['headimgurl'];
                } else if ( !empty($v['appHeadimgurl'])) {
                    $v['headimgurl'] = $v['appHeadimgurl'];
                } else {
                    $v['headimgurl'] = 'https://101onlinetest.doctopia.com.cn/defaultheader.png';
                }

                if ( !empty($v['nickname'])) {
                    $v['nickname'] = $v['nickname'];
                } else if ( !empty($v['appNickname'])) {
                    $v['nickname'] = $v['appNickname'];
                } else {
                    $v['nickname'] = '布谷妈妈';
                }
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }


    public function getUserExpressInfo($params)
    {
        if (empty($params['mobile']) || empty($params['winId'])) {
            return ['code' => 62019, 'msg' => '订单不存在', 'data' => []];
        }

        $filter = ['id' => $params['winId']];

        $item = $this->dapaiModel->winItem($filter);

        if (empty($item->order_sn)) {
            return ['code' => 62020, 'msg' => '暂无物流信息', 'data' => []];
        }

        $data = [
            'orderDetail' => "https://h5.youzan.com/wsctrade/order/detail?order_no={$item->order_sn}&kdt_id=43184604"
        ];

        return ['code' => 200, 'msg' => 'success', 'data' => $data];

    }


    public function receiveAward($params)
    {
        if (empty($params['mobile']) || empty($params['winId'])) {
            return ['code' => 62021, 'msg' => 'params error', 'data' => []];
        }

        $filter = ['id' => $params['winId']];
        $item   = $this->dapaiModel->winItem($filter);

        if (empty($item)) {
            return ['code' => 62022, 'msg' => '中奖记录不存在', 'data' => []];
        }

        $goods = $this->dapaiModel->prizesItem(['id' => $item->prizes_id]);
        if ( !empty($goods->detail_url)) {
            $url = $goods->detail_url;
        } else {
            if (empty($item->promocard_id)) {

                $data = (new YouZanService())->youzanCouponTake(['mobile' => $params['mobile'], 'coupon_group_id' => $goods->couponid]);

                if (empty($data)) {
                    return ['code' => 62030, 'msg' => '奖品优惠券发放失败', 'data' => []];
                }

                $res = json_decode($data, TRUE);
                if ($res['success'] != 'true' || $res['code'] != '200') {
                    return ['code' => 62031, 'msg' => '您的中奖记录已过期,请参与其他抽奖活动吧', 'data' => []];
                }

                $this->dapaiModel->updateDataKV(['id' => $item->id], ['promocard_id' => $res['data']['promocard']['promocard_id']],
                    'market.market_activity_winning_log');
            }

            $kdt_id      = config('yly.youzan.kdtId');
            $billgoodurl = (new YouZanService())->youzanTradeBillGoodUrlGet($goods->goods_id);
            $billgoodurl = json_decode($billgoodurl, TRUE);
            $url         = !empty($billgoodurl['data']['url']) ? $billgoodurl['data']['url'] . "&kdt_id={$kdt_id}" : '';
        }

        return ['code' => 200, 'msg' => 'success', 'data' => ['saveOrderUrl' => $url]];

    }


    public function storeActivityGoods($params)
    {
        $goods = $this->dapaiModel->prizesItem(['id' => $params['goodsId']]);

        if ( !$goods) {
            return ['code' => 62023, 'msg' => '奖品不存在'];
        }

        $filter = [
            'goods.periods_id' => $params['periodsId'],
            'goods.goods_id'   => $params['goodsId'],
        ];

        $subGoods = $this->dapaiModel->subActivityItem($filter);

        if ($subGoods) {
            return ['code' => 62025, 'msg' => '活动商品已存在'];
        }

        $data = [
            'periods_id'      => $params['periodsId'],
            'goods_id'        => $params['goodsId'],
            'lottery_time'    => $params['lotteryTime'],
            'lottery_type'    => $params['lotteryType'],
            'lottery_asset'   => $params['lotteryAsset'],
            'asset_number'    => $params['assetNumber'],
            'sort'            => $params['sort'],
            'receive_endtime' => $params['receiveEndtime'],
            'lottery_amount'  => $params['lotteryAmount']
        ];

        $data['status'] = !empty($params['status']) ? $params['status'] : 2;
        $id             = $this->dapaiModel->addDataGetId($data, 'market.market_activity_goods');

        if ( !$id) {
            return ['code' => 62024, 'msg' => '添加失败请检查数据'];
        }

        if ($params['title'] && $params['content'] && $params['picUrl']) {
            $filter = ['id' => $params['goodsId']];

            $data = [
                'title'   => $params['title'],
                'content' => $params['content'],
                'pic_url' => $params['picUrl'],
            ];

            $this->dapaiModel->updateDataKV($filter, $data, 'market.market_prizes');
        }

        return ['code' => 200, 'msg' => 'success'];

    }

    public function getActivityGoods($params)
    {
        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $params['periodsId']]);

        if ( !$subActivityItem) {
            return ['code' => 62015, 'msg' => '活动不存在', 'data' => []];
        }

        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;

        $filter = [
            ['goods.periods_id', $subActivityItem->id],
            ['goods.is_delete', '0']
        ];

        if ( !empty($params['keywords'])) {
            $keywords = trim($params['keywords']);

            $filter[] = ['prizes.title', 'like', "%$keywords%"];
        }

        $data = $this->dapaiModel->getManagerGoodsList($filter, $page, $pageSize);

        if ( !empty($data['items'])) {
            $data['items'] = object2array($data['items']);
            foreach ($data['items'] as &$v) {
                transformToCameKeys($v);
            }
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function getActivityGoodsInfo($params)
    {

        $filter = ['goods.id' => $params['subGoodsId']];

        $data = $this->dapaiModel->subActivityItem($filter);
        $data = object2array($data);
        transformToCameKeys($data);

        return ['code' => 200, 'msg' => 'success', 'data' => $data];
    }

    public function updateActivityGoods($params)
    {
        $filter = ['id' => $params['subGoodsId']];

        $data = [
            'periods_id'      => $params['periodsId'],
            'goods_id'        => $params['goodsId'],
            'lottery_time'    => $params['lotteryTime'],
            'lottery_type'    => $params['lotteryType'],
            'lottery_asset'   => $params['lotteryAsset'],
            'asset_number'    => $params['assetNumber'],
            'sort'            => $params['sort'],
            'receive_endtime' => $params['receiveEndtime'],
            'lottery_amount'  => $params['lotteryAmount'],
            'status'          => $params['status']
        ];

        $data['update_time'] = date("Y-m-d H:i:s");

        $id = $this->dapaiModel->updateDataKV($filter, $data, 'market.market_activity_goods');

        if ( !$id) {
            return ['code' => 62024, 'msg' => '修改失败请检查数据'];
        }

        if ($params['title'] && $params['content'] && $params['picUrl']) {
            $filter = ['id' => $params['goodsId']];

            $data = [
                'title'   => $params['title'],
                'content' => $params['content'],
                'pic_url' => $params['picUrl'],
            ];

            $this->dapaiModel->updateDataKV($filter, $data, 'market.market_prizes');
        }

        return ['code' => 200, 'msg' => 'success'];

    }

    public function updateGoodsStatus($params)
    {
        $filter = ['id' => $params['subGoodsId']];

        $data = [
            'update_time' => date("Y-m-d H:i:s")
        ];

        !empty($params['status']) && $data['status'] = $params['status'];
        !empty($params['isDelete']) && $data['is_delete'] = $params['isDelete'];

        $id = $this->dapaiModel->updateDataKV($filter, $data, 'market.market_activity_goods');

        if ( !$id) {
            return ['code' => 62024, 'msg' => '修改失败请检查数据'];
        }

        return ['code' => 200, 'msg' => 'success'];

    }


    public function getSubGoodsId($params)
    {
        $filter = [
            'periods_id' => $params['periodsId'],
            'goods_id'   => $params['prizesId']
        ];

        $item = $this->dapaiModel->getSubGoodsInfo($filter);

        return $item ? $item->id : 0;
    }

    /**
     * 活动汇总
     * @param $params
     * @return array
     */
    public function activitySummary($params)
    {
        $subActivityItem = $this->dapaiModel->getSubActivity(['id' => $params['periodsId']]);
        if ( !$subActivityItem) {
            return ToolsUtil::result(62015, '活动不存在');
        }

        // 查询正在进行中的活动
        $activityNum     = $this->dapaiModel->activitySummary($params['periodsId']);
        $userActivityNum = $this->dapaiModel->userActivitySummary($params['periodsId'], $params['userId']);

        return ToolsUtil::result(200, '', [
            'activityNum'     => $activityNum, // 活动总数
            'userActivityNum' => $activityNum - $userActivityNum, // 未参加活动数量
        ]);
    }


    public function getCampaignList($params)
    {
        $channel = !empty($params['from']) ? $params['from'] : '';      //渠道来源
        $userId  = !empty($params['userId']) ? $params['userId'] : '';      //用户ID

        $result = [];

        if ($channel !== 'xibao') {           //喜宝不展示
            $hippRes = (new MarketingAssistantService())->getRate(['type' => 1, 'accountId' => $params['accountId']]);

            if ($hippRes['data']['status'] == 2) {
                $result['xibao']['posterUrl'] = 'https://appimg.doctopia.com.cn/pregnant/hcpcampaign/03.png';
                $result['xibao']['type']      = 'img';
                $result['xibao']['url']       = $hippRes['data']['posterUrl'];
                $result['xibao']['params']    = ['path' => ''];
            }

            $config  = config('yly.wxconfig.vaccinationMini');
            $niniRes = (new PartnerQrcodeModel())->first(['account_id' => $params['accountId'], 'type' => 3]);

            if ( !empty($niniRes)) {
                $result['vaccine']['posterUrl'] = 'https://appimg.doctopia.com.cn/pregnant/hcpcampaign/04.png';
                $result['vaccine']['type']      = 'miniProgram';
                $result['vaccine']['url']       = $niniRes->poster_url;
                $result['vaccine']['params']    = [
                    'appId'      => $config['appId'],
                    'path'       => $config['page'] . "?code={$niniRes->qrcode_id}",
                    'envVersion' => $config['envVersion']
                ];
            }

            if (empty($result)) {
                $result = [
                    'xibao' => [
                        'posterUrl' => 'https://appimg.doctopia.com.cn/pregnant/hcpcampaign/01.png',
                        'type'      => 'webView',
                        'url'       => 'http://mp.weixin.qq.com/s?__biz=MzU0NjgzMDg2NQ==&mid=100032753&idx=1&sn=676647ff9624e53001bf2ecb50f122e1&chksm=7b556f8f4c22e6992bb36804020acdcc32cc3ee26f583be5df552ee68aaa3a24c4f11e62981d#rd',
                        'params'    => [
                            'path' => ''
                        ],
                    ],

                    'vaccine' => [
                        'posterUrl' => 'https://appimg.doctopia.com.cn/pregnant/hcpcampaign/02.png',
                        'type'      => 'webView',
                        'url'       => 'http://mp.weixin.qq.com/s?__biz=MzU0NjgzMDg2NQ==&mid=100034272&idx=1&sn=18fbaf65a59bbfd0fdc900883fcf3460&chksm=7b55699e4c22e088896bdf6f27444b90e17eb4c015248cb9ac9a9b6d4e02089b1f3c768b2d76#rd',
                        'params'    => [
                            'path' => ''
                        ],
                    ]
                ];
            }
        } else {
            $result['xibao']   = [];
            $result['vaccine'] = [];
        }

        //获取 banner 信息
        $middleService      = new MiddleService();
        $banner             = [];
        $kindType           = $channel == 'xibao' ? 41 : 42;
        $operateActivityArr = $middleService->selectOperateActivity($kindType);
        foreach ($operateActivityArr as $row) {
            if ($row['imageUrl']) {
                $banner[] = [
                    'imgUrl' => $row['imageUrl'],
                    'link'   => $row['forwardUrl']
                ];
            }
        }

        $babyId     = 0;
        $babyStatus = -1;
        if ($userId) {
            $baby = $middleService->getUserCurrentBaby($userId);
            if ( !empty($baby)) {
                $babyId     = $baby['id'];
                $babyStatus = $baby['babyStatus'];
            }
        }
        $toolsList = $this->getToolList($babyId, $babyStatus, $channel);      //获取相关工具
        $banner    = array_merge($banner, $toolsList);

        $result['banner'] = $banner;

        return $result;
    }

    //获取相关工具
    private function getToolList($babyId, $babyStatus, $channel)
    {
        $host    = config('yly.officetmpapp.host') ?? '';          //APP host
        $appList = config('app');

        $tools        = [];
        $pregnantList = [];         //孕妈工具
        $babyList     = [];         //宝宝工具

        $paramsArr = $babyId ? ['babyId=' . $babyId] : [];
        $isHipp    = $channel == 'xibao';
        $paramsStr = implode('&', $paramsArr);

        if ($host) {
            //宝宝发育
            $imgUrl = $isHipp ? $appList['hippBabyGrowthImgUrl'] : $appList['babyGrowthImgUrl'];
            if ( !empty($appList['babyGrowthHttpUrl']) && $imgUrl) {
                $babyList[] = [
                    'imgUrl' => $imgUrl,
                    'link'   => $host . $appList['babyGrowthHttpUrl'] . '?' . $paramsStr
                ];
            }
            //宝宝喂养
            $imgUrl = $isHipp ? $appList['hippBabyFeedImgUrl'] : $appList['babyFeedImgUrl'];
            if ( !empty($appList['babyFeedHttpUrl']) && $imgUrl) {
                $babyList[] = [
                    'imgUrl' => $imgUrl,
                    'link'   => $host . $appList['babyFeedHttpUrl'] . '?' . $paramsStr
                ];
            }
            //孕期营养测评
            $imgUrl = $isHipp ? $appList['hippQuestionnaireImgUrl'] : $appList['questionnaireImgUrl'];
            if ( !empty($appList['questionnaireHttpUrl']) && $imgUrl) {
                $pregnantList[] = [
                    'imgUrl' => $imgUrl,
                    'link'   => $host . $appList['questionnaireHttpUrl'] . '&' . $paramsStr
                ];
            }
            //孕期体重
            $imgUrl = $isHipp ? $appList['hippPregnantWeightImgUrl'] : $appList['pregnantWeightImgUrl'];
            if ( !empty($appList['pregnantWeightHttpUrl']) && $imgUrl) {
                $pregnantList[] = [
                    'imgUrl' => $imgUrl,
                    'link'   => $host . $appList['pregnantWeightHttpUrl'] . '?' . $paramsStr
                ];
            }

            if ($babyStatus == 1) {           //已出生 - 宝宝工具
                $tools = array_merge($tools, $babyList);
            } else if ($babyStatus == 0) {     //未出生 - 孕妈工具
                $tools = array_merge($tools, $pregnantList);
            } else {                            //全部工具
                $tools = array_merge($tools, $pregnantList);
                $tools = array_merge($tools, $babyList);
            }
        }

        return $tools;
    }


    public function getHcpMiniPoster($params)
    {
        if (empty($params['accountId'] || empty($params['type']))) {
            return ['data' => [], 'code' => 62016, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $middleService = new MiddleService();
        $qrcodeModel   = new PartnerQrcodeModel();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['accountId']);

        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
            return ['data' => [], 'code' => 76003, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $config = config('yly.wxconfig.' . trim($params['type']));

        if (empty($config)) {
            return ['data' => [], 'code' => 62017, 'msg' => '活动暂未开启'];
        }

        $item = $qrcodeModel->first(['account_id' => $params['accountId'], 'type' => $config['qrcodeType']]);

        if ( !empty($item) && !empty($item->poster_url)) {
            return ['data' => ['poster_url' => $item->poster_url], 'code' => 200, 'msg' => 'success'];
        }

        $miniData = [
            'appId'         => $config['appId'],
            'inviterId'     => $params['accountId'],
            'inviterRole'   => 'HCP',
            'inviteChannel' => $config['channel'],
            'page'          => $config['page']
        ];

        $miniData['sceneExtendJson'] = ['showType' => 1];
        $miniQrcode                  = $middleService->getMiniQRCode($miniData);

        if (empty($miniQrcode)) {
            return ['data' => [], 'code' => 62018, 'msg' => '系统繁忙请稍后再试'];
        }

        $userInfo = <<<EOF
{$middleDocInfo['departmentName']} | {$middleDocInfo['positionName']}
{$middleDocInfo['hospitalName']}
EOF;

        $imgFilter = [
            'masterImg' => 'https://appimg.doctopia.com.cn/pregnant/chanjianyimiao/masterimg.png',
            'avatar'    => $middleDocInfo['avatar'],
            'nickName'  => $middleDocInfo['realName'],
            'userInfo'  => $userInfo,
            'qrcode'    => $miniQrcode['qrCodeUrl']
        ];

        if (empty($item)) {

            $data = [
                'account_id'  => $params['accountId'],
                'mobile'      => $params['mobile'],
                'user_name'   => $middleDocInfo['realName'],
                'qr_code'     => $miniQrcode['qrCodeUrl'],
                'qrcode_id'   => $miniQrcode['businessCode'],
                'type'        => $config['qrcodeType'],
                'attend_time' => date("Y-m-d H:i:s"),
            ];

            $id = $qrcodeModel->addDataGetId($data);

            if ($id) {

                $url = (new ImageHelperService())->getMiniPosterImage($imgFilter);

                if (empty($url) || $url['code'] != 200) {
                    return ['data' => [], 'code' => 62019, 'msg' => '系统繁忙请稍后再试'];
                }

                $qrcodeModel->updateDataKV(['id' => $id], ['poster_url' => $url['data']['posterUrl']]);

                return ['data' => ['poster_url' => $url['data']['posterUrl']], 'code' => 200, 'msg' => 'success'];
            }

        } else {

            $url = (new ImageHelperService())->getMiniPosterImage($imgFilter);

            if (empty($url) || $url['code'] != 200) {
                return ['data' => [], 'code' => 62022, 'msg' => '系统繁忙请稍后再试'];
            }

            $qrcodeModel->updateDataKV(['id' => $item->id], ['poster_url' => $url['data']['posterUrl']]);

            return ['data' => ['poster_url' => $url['data']['posterUrl']], 'code' => 200, 'msg' => 'success'];
        }

        return ['data' => [], 'code' => 62023, 'msg' => 'success'];

    }

    public function createGoodsPoster(array $params)
    {
        if (empty($params['accountId']) || (empty($params['itemId']) && empty($params['targetUrl']))) {
            return ['data' => [], 'code' => 62024, 'msg' => '数据错误，暂不能参加此活动'];
        }

        if (empty($params['itemId']) && !empty($params['targetUrl'])) {
            $goodsItemId = $this->analysisGoodsItemId($params['targetUrl']);
            if ($goodsItemId == FALSE) {
                return ['data' => [], 'code' => 62027, 'msg' => '数据错误，暂不能参加此活动'];
            }

            $params['itemId'] = $goodsItemId;
        }

        $cacheKey = 'market:createGoodsPoster:' . $params['accountId'] . '-' . $params['itemId'];
        if (Redis::exists($cacheKey)) {
            return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => Redis::get($cacheKey)]];
        }

        $middleService = new MiddleService();
        $middleDocInfo = $middleService->getMiddleDocInfo($params['accountId']);

        if (empty($middleDocInfo)) {
            return ['data' => [], 'code' => 62025, 'msg' => '您还未注册布谷医生，暂不能参加此活动'];
        }

        $goodsDetail = $middleService->getMarketSalesGoodsItem($params['itemId']);

        if (empty($goodsDetail)) {
            return ['data' => [], 'code' => 62026, 'msg' => '未找到相关商品请重试'];
        }

        $target_url = config('yly.consumer.web_host');
        $target_url .= "/v1/MarketSales/skipShoping?account_id={$params['accountId']}";
        !empty($goodsDetail['detailUrl']) && $target_url .= "&itemId=" . $goodsDetail['itemId'];

        $title[0] = mb_substr($goodsDetail['title'], 0, 16, 'utf-8');
        $title[1] = mb_substr($goodsDetail['title'], 16, 15, 'utf-8');
        $title[2] = mb_substr($goodsDetail['title'], 31, 14, 'utf-8');

        if ( !empty($title[2])) {
            $title = <<<EOF
{$title[0]}
{$title[1]}
{$title[2]}...
EOF;
        } else {
            $title = <<<EOF
{$title[0]}
{$title[1]}...
EOF;
        }

        $summary    = mb_substr($goodsDetail['summary'], 0, 12, 'utf-8');
        $summaryTwo = mb_substr($goodsDetail['summary'], 12, 17, 'utf-8');

        $data = [
            'targetUrl'   => $target_url,
            'goodsImg'    => $goodsDetail['picUrl'],
            'price'       => $goodsDetail['price'],
            'originPrice' => $goodsDetail['originPrice'],
            'goodsTitle'  => $title,
            'summary'     => $summary,
            'summaryTwo'  => $summaryTwo,
            'avatar'      => $middleDocInfo['avatar'],
            'nickName'    => $middleDocInfo['realName'] . '医生向您推荐',
            'masterImg'   => 'https://appimg.doctopia.com.cn/goodsposter/posterMaster.png',
            'accountId'   => $params['accountId'],
            'itemId'      => $params['itemId'],
        ];

        $res = (new ImageHelperService())->createGoodsPoster($data);

        if ($res['code'] != 200) {
            return ['code' => 62026, 'msg' => '系统繁忙请稍后再试', 'data' => []];
        }

        Redis::setex($cacheKey, 604800, $res['data']['posterUrl']);

        return ['code' => 200, 'msg' => 'success', 'data' => ['posterUrl' => $res['data']['posterUrl']]];
    }


    public function analysisGoodsItemId($targetUrl)
    {
        $pathArr = parse_url($targetUrl);
        parse_str($pathArr['query'], $querrArray);

        if ( !empty($querrArray['alias'])) {
            $goods = (new YouZanService())->getGoodsDetailAlias(trim($querrArray['alias']));

            if ( !empty($goods)) {
                return $goods['data']['goods']['id'];
            }
        }

        return FALSE;
    }
}
