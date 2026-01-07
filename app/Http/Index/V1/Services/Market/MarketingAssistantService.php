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
use App\Http\Index\V1\Models\Market\GoodsGroupModel;
use App\Http\Index\V1\Models\Market\PartnerQrcodeModel;
use App\Http\Index\V1\Models\Market\PartnerInviteLogModel;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Redis;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use Ylyphp\Middle\Log;

class MarketingAssistantService
{
    /**
     * 获取分类导航
     * @param array $params
     * @param array $user
     * @return array
     */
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

    /**
     * 获取分类导航
     * @param array $params
     * @param array $user
     * @return array
     */
    public function getMalltagsV2(array $params, $user = [])
    {
        $filter = [];

        !empty($params['status']) && $filter['tags.status'] = $params['status'];
        !empty($params['status']) && $filter['category.status'] = $params['status'];

        $items = (new MallTagModel())->getItems($filter);

        $data = [];
        if ( !empty($items)) {
            foreach ($items as $v) {
                $data[$v->category_id]['category_title'] = $v->title;
                $data[$v->category_id]['tags'][]         = ['tagId' => $v->tag_id, 'tagName' => $v->name];
                $data[$v->category_id]['category_id']    = $v->category_id;
            }

            if ( !empty($user) && !empty($user['accountId'])) {
                $recommendGoods = (new MarketingAssistantService())->getMyRecommend(['accountId' => $user['accountId']]);
                if ( !empty($recommendGoods)) {
                    $recommend = [
                        'category_title' => '最近推荐商品',
                        'category_id'    => 0,
                        'tags'           => [
                            [
                                'tagId'   => '00000',
                                'tagName' => '全部'
                            ]
                        ]
                    ];
                    array_unshift($data, $recommend);
                }
            }
        }

        return array_values($data);
    }

    /**
     * 获取二级分类列表
     * @param array $params
     * @return array
     */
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

    /**
     * 记录最近推荐商品
     * @param array $params
     * @return array
     */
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

    /**
     * 获取我的最近推荐
     * @param array $params
     * @return array
     */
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

    /**
     * 获取壹零医自定义商品分组
     * @param array $filter
     * @return array
     */
    public function getYlyGoodsGroup($filter = [])
    {
        //@TODO 等后台做好之后添加缓存
        if (empty($filter)) {
            $filter = ['is_delete' => 0];
        }

        $data = (new GoodsGroupModel())->getItems($filter);

        if (empty($data)) {
            return [];
        }

        $goods = [];
        foreach ($data as $v) {
            $goods[$v->item_id] = $v->type;
        }

        return $goods;
    }

    public function getGoodsGroupItems($params)
    {
        $filter = [];

        !empty($params['type']) && $filter[] = ['type', '=', $params['type']];
        !empty($params['title']) && $filter[] = ['title', 'like', '%' . $params['title'] . '%'];
        !empty($params['itemId']) && $filter[] = ['item_id', '=', $params['itemId']];

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new GoodsGroupModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'id');
        $count = $model->count($filter);

        return [
            'list'     => $items,
            'count'    => $count,
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    public function getGoodsGroupItem($id)
    {
        return (new GoodsGroupModel())->first(['id' => $id]);
    }

    public function createGoodsGroup($params)
    {
        $data = [
            'type'    => $params['type'],
            'title'   => $params['title'],
            'item_id' => $params['itemId']
        ];
        isset($params['itemId']) && $data['is_newcustomer'] = intval($params['isNewcustomer']);

        return (new GoodsGroupModel())->addData($data);
    }

    public function saveGoodsGroup($params)
    {
        $data = [
            'type'      => $params['type'],
            'is_delete' => $params['isDelete'],
        ];

        return (new GoodsGroupModel())->updateDataKV(['id' => $params['id']], $data);
    }


    /**
     * 获取参与状态
     * @param $params
     * @return array $status 1.未参加 2.已参加 3.已结束
     */
    public function getRate($params)
    {
        if (empty($params['type']) || empty($params['accountId'])) {
            return ['data' => ['status' => 3], 'code' => 76001, 'msg' => '参数错误'];
        }

        $userPoster = (new PartnerQrcodeModel())->first([
            'type'       => $params['type'],
            'account_id' => $params['accountId'],
        ]);

        if ( !empty($userPoster)) {
            return ['data' => ['status' => 2, 'posterUrl' => $userPoster->poster_url], 'code' => 200, 'msg' => 'success'];
        }

        $count = (new PartnerQrcodeModel())->count(['type' => $params['type'], 'account_id' => NULL]);

        if ($count == 0) {
            return ['data' => ['status' => 3], 'code' => 200, 'msg' => '活动已结束'];
        }

        return ['data' => ['status' => 1], 'code' => 200, 'msg' => 'success'];
    }


    /**
     * 获取喜宝招募海报
     * @param $params
     * @return array
     */
    public function getPosterUrl($params)
    {
        if (empty($params['type']) || empty($params['accountId'])) {
            return ['data' => [], 'code' => 76002, 'msg' => '暂无可用海报资源'];
        }

        $middleDocInfo = (new MiddleService())->getMiddleDocInfo($params['accountId']);

        if (empty($middleDocInfo) || $middleDocInfo['appVerifyStatus'] != 3) {
            return ['data' => [], 'code' => 76003, 'msg' => '您还未审核认证，暂不能参加此活动'];
        }

        $userPoster = (new PartnerQrcodeModel())->first([
            'type'       => $params['type'],
            'account_id' => $params['accountId'],
        ]);

        if ( !empty($userPoster)) {
            return ['data' => ['posterUrl' => $userPoster->poster_url], 'code' => 200, 'msg' => 'success'];
        }

        $filter = [
            'type'       => $params['type'],
            'is_enbaled' => 1,
            'account_id' => NULL,
        ];

        $item = (new PartnerQrcodeModel())->first($filter);

        if (empty($item)) {
            return ['data' => [], 'code' => 76004, 'msg' => '暂无可用海报资源'];
        }

        $picUrl = !empty($item->pic_url) ? $item->pic_url : 'https://appimg.doctopia.com.cn/xibaoqrcode/20210420/picUrl.jpg';
        $qrCode = str_replace('https://appimg.doctopia.com.cn/', '', $item->qr_code) . '?x-oss-process=image/resize,p_44';
        $qrCode = base64_encode($qrCode);

        $posterUrl = $picUrl . '?x-oss-process=image/auto-orient,1/quality,q_90/format,jpg/watermark,image_' . $qrCode;
        $posterUrl .= ',t_100,g_sw,x_144,y_57';

        $data = [
            'account_id'  => $params['accountId'],
            'mobile'      => $params['mobile'],
            'user_name'   => $middleDocInfo['realName'],
            'poster_url'  => $posterUrl,
            'attend_time' => date("Y-m-d H:i:s"),
        ];

        (new PartnerQrcodeModel())->updateDataKV(['id' => $item->id], $data);

        return ['data' => ['posterUrl' => $posterUrl], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 喜宝活动二维码列表
     * @param $params
     * @return array
     */
    public function qrcodeItems($params)
    {
        $filter = [];

        !empty($params['accountId']) && $filter[] = ['account_id', '=', $params['accountId']];
        !empty($params['userName']) && $filter[] = ['user_name', 'like', '%' . $params['userName'] . '%'];
        !empty($params['mobile']) && $filter[] = ['mobile', '=', $params['mobile']];
        !empty($params['qrcodeId']) && $filter[] = ['qrcode_id', '=', $params['qrcodeId']];
        !empty($params['status']) && $filter[] = ['status', '=', $params['status']];
        !empty($params['type']) && $filter[] = ['type', '=', $params['type']];

        if ( !empty($params['attendTime'])) {
            $filter[] = ['attend_time', '>=', $params['attendTime'][0]];
            $filter[] = ['attend_time', '<=', $params['attendTime'][1]];
        }

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $model = new PartnerQrcodeModel();
        $items = $model->search($filter, ['offset' => $page, 'limit' => $pageSize], 'attend_time');
        $count = $model->count($filter);

        if ( !empty($items)) {
            foreach ($items as &$item) {
                $item->account_id = (string)$item->account_id;
            }
        }

        return [
            'list'     => $items,
            'count'    => $count,
            'checkNum' => $model->count(['status' => 2]),
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }

    public function hippLogItems($params)
    {
        $filter = [];

        if ( !empty($params['userName'])) {
            $hcpinfo = (new PartnerQrcodeModel())->first(['user_name' => $params['userName']]);
            if ( !empty($hcpinfo)) {
                $filter[] = ['xbcode.qrcode_id', '=', $hcpinfo->qrcode_id];
            }
        }

        if ( !empty($params['mobile'])) {
            $hcpinfo = (new PartnerQrcodeModel())->first(['mobile' => $params['mobile']]);
            if ( !empty($hcpinfo)) {
                $filter[] = ['xbcode.qrcode_id', '=', $hcpinfo->qrcode_id];
            }
        }

        !empty($params['qrcodeId']) && $filter[] = ['xbcode.qrcode_id', '=', $params['qrcodeId']];
        !empty($params['jifenStatus']) && $filter[] = ['log.jifen_status', '=', $params['jifenStatus']];
        isset($params['isEffective']) && $filter[] = ['log.is_effective', '=', $params['isEffective']];
        isset($params['isEarlyPregnancy']) && $filter[] = ['log.is_early_pregnancy', '=', $params['isEarlyPregnancy']];

        if ( !empty($params['recruitTime'])) {
            $filter[] = ['recruit_time', '>=', $params['recruitTime'][0]];
            $filter[] = ['recruit_time', '<=', $params['recruitTime'][1]];
        }

        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $fields = ['log.*', 'xbcode.qrcode_id', 'ucode.account_id', 'ucode.user_name', 'ucode.mobile'];

        $logModel = new PartnerInviteLogModel();
        $result   = $logModel->getXibaoInviteLog($filter, $fields, $page, $pageSize, TRUE);

        return [
            'list'     => $result['data'],
            'count'    => $result['count'],
            'page'     => $page,
            'pageSize' => $pageSize,
        ];

    }

    /**
     * 渠道码审核
     * @param $params
     * @return array
     */
    public function checkQrcode($params)
    {
        if (empty($params['id'])) {
            return ['data' => [], 'code' => 82010, 'msg' => '处理数据为空'];
        }

        $model = new PartnerQrcodeModel();
        $item  = $model->first(['id' => $params['id']]);

        if (empty($item)) {
            return ['data' => [], 'code' => 82010, 'msg' => '处理数据为空'];
        }

        $model->updateDataKV(['id' => $params['id']], ['status' => 1]);

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 审核喜宝招募记录
     */
    public function checkHippLog($params)
    {
        if (empty($params['ids']) || !is_array($params['ids'])) {
            return ['data' => [], 'code' => 82010, 'msg' => '处理数据为空'];
        }

        $logModel = new PartnerInviteLogModel();

        foreach ($params['ids'] as $id) {
            $item = $logModel->getLogInfo(['log.id' => $id, 'log.jifen_status' => 5]);
            if (empty($item)) {
                return ['data' => [], 'code' => 82011, 'msg' => '请选择待审核数据进行处理'];
            }

            if ($params['type'] == 1) {
                if (empty($item->account_id)) {
                    $logModel->updateDataKV(['id' => $id], ['jifen_status' => 4]);
                    continue;
                }

                $res = $this->takeHippXufen($item->account_id, $item->user_id);

                if ($res['code'] == 200) {
                    $logModel->updateDataKV(['id' => $id], ['jifen_status' => 3]);
                } else {
                    $logModel->updateDataKV(['id' => $id], ['jifen_status' => 2]);
                }
            } else {
                $logModel->updateDataKV(['id' => $id], ['jifen_status' => 6]);
            }
        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 获取喜宝招募记录
     */
    public function getHippInviteLog($params)
    {
        $url    = config('yly.hipp.base_url') . "/yly-daily";
        $Apikey = config('yly.hipp.apikey');

        $data = [
            'date'   => !empty($params['date']) ? $params['date'] : date("Y-m-d"),
            'apikey' => $Apikey
        ];

        $data['sign'] = $this->getHippSign($data);

        $result = json_decode(httpPostJson($url, $data, [], 60), TRUE);

        if (empty($result) || $result['status'] == FALSE) {
            return ['data' => [], 'code' => 82001, 'msg' => '喜宝接口错误'];
        }

        $this->hippInviteFilePut($result['fileUrl']);

        return ['data' => $result, 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 喜宝招募学分发放
     * @params jifen_status 1. 未发放， 2. 发放中,  3. 已发放,
     * 4. 未找到关联医生不发放, 5. 待审核, 6.已忽略
     * @params status 1.正常 2.待审核
     */
    public function hippJifenGrant()
    {
        $filter = [
            'log.jifen_status'       => 1,
            'log.is_early_pregnancy' => 1
        ];

        $fields = ['log.*', 'xbcode.qrcode_id'];

        $logModel    = new PartnerInviteLogModel();
        $qrcodeModel = new PartnerQrcodeModel();

        $list = $logModel->getXibaoInviteLog($filter, $fields, 1, 50);

        if (empty($list) || empty($list['data'])) {
            return ['data' => [], 'code' => 82002, 'msg' => '暂无待处理数据'];
        }

        $fkDaysNum    = env('HIPP_FKDAYSNUM');
        $fkMinutesNum = env('HIPP_FKMINUTESNUM');

        $minusCheck = $logModel->hippMinutesCheck(date("Y-m-d"), date("Y-m-d 23:59:59"), $fkMinutesNum);

        if ( !empty($minusCheck)) {
            foreach ($minusCheck as $v) {
                $remark = "渠道码{$v->qrcode_id}由于一分钟内招募超过{$fkMinutesNum}个被系统锁定";
                $qrcodeModel->updateDataKV(['qrcode_id' => $v->qrcode_id], ['status' => 2, 'remark' => $remark]);
            }
        }

        $cacheKey = "market:hipp:" . date("Y-m-d");

        if ( !Redis::exists($cacheKey)) {
            Redis::hSet($cacheKey, 'hippJifenGrant', $cacheKey);
            Redis::expire($cacheKey, strtotime(date("Y-m-d 23:59:59")) - time());
        }

        foreach ($list['data'] as $v) {
            if (empty($v->qrcode_id)) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 4]);
                continue;
            }

            $item = $qrcodeModel->first(['qrcode_id' => $v->qrcode_id]);
            if (empty($item)) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 4]);
                continue;
            }

            if ($item->status == 2) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 5]);
                continue;
            }

            $daysNum = Redis::hIncrBy($cacheKey, $v->qrcode_id, 1);
            if ($daysNum >= $fkDaysNum) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 5]);
                $remark = "渠道码{$v->qrcode_id}由于一天内招募超过{$fkDaysNum}个被系统锁定";
                $qrcodeModel->updateDataKV(['qrcode_id' => $v->qrcode_id], ['status' => 2, 'remark' => $remark]);
                continue;
            }

            if (empty($item->account_id)) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 4]);
                continue;
            }

            $res = $this->takeHippXufen($item->account_id, $v->user_id);

            if ($res['code'] == 200) {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 3]);
            } else {
                $logModel->updateDataKV(['id' => $v->id], ['jifen_status' => 2]);
            }

        }

        return ['data' => [], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 喜宝学分发放
     * @param $accountId
     * @param $userId
     */
    private function takeHippXufen($accountId, $userId)
    {
        $addParams = [
            'account_id'         => $accountId,
            'store_id'           => 70,
            'module'             => '101',
            'remark'             => "喜宝邀请患者,user_id:" . $userId,
            'uniqueId'           => $userId,
            'score'              => 40,
            'effectiveStartTime' => date("Y-m-d 23:59:00", time() + 518400)
        ];

        return (new YlyxuefenService())->addXuefen($addParams);
    }

    /**
     * 喜宝文件转换成数据入库
     * @param $url
     */
    private function hippInviteFilePut($url)
    {
        $fileContents = file_get_contents($url);
        $content      = str_replace("\r\n", ";", $fileContents);
        $content      = explode(";", $content);

        $model       = new PartnerInviteLogModel();
        $qrcodeModel = new PartnerQrcodeModel();

        foreach ($content as $v) {

            if (empty($v)) {
                continue;
            }

            $tmp = explode(',', $v);

            $insertData = [
                'user_id'            => trim($tmp[0]),
                'qrscene'            => trim($tmp[1]),
                'qrcode'             => explode('_', trim($tmp[1]))[1],
                'recruit_time'       => date("Y-m-d H:i:s", intval(trim($tmp[2]) / 1000)),
                'is_effective'       => trim($tmp[3]),
                'is_early_pregnancy' => trim($tmp[4])
            ];

            if (empty($model->first(['user_id' => $insertData['user_id']]))) {
                $qrcode = $model->findXibaoQrcode(['qrcode' => $insertData['qrcode']]);

                if ( !empty($qrcode)) {
                    $effective_num = $insertData['is_early_pregnancy'] == 1 ? 1 : 0;
                    $qrcodeModel->incrementInviteNum(1, $effective_num, $qrcode->qrcode_id);
                }

                $model->addData($insertData);
            }

        }

    }

    /**
     * 获取喜宝签名
     * @param $params
     * @return string
     */
    private function getHippSign($params)
    {
        unset($params['apikey']);

        $tmp = [];
        foreach ($params as $k => $v) {
            $tmp[] = $v;
        }

        asort($tmp);
        $str = '';
        foreach ($tmp as $v) {
            $str .= $v;
        }

        $str .= config('yly.hipp.apisecret');

        return md5($str);
    }

}