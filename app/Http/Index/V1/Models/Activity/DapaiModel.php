<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DapaiModel.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 11:58
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Models\Activity;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DapaiModel extends BaseModel
{

    private $attendUserTable = 'market.market_activity_attend_user';
    private $subActivityTable = 'market.market_activity_periods';
    private $activityPrizesTable = 'market.market_prizes';
    private $activityWinningTable = 'market.market_activity_winning_log';
    private $subActivityGoodsTable = 'market.market_activity_goods';
    private $activityUserTable = 'market.market_activity_user';

    /**
     * 获取子活动
     *
     * @param array $filter
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getSubActivity(array $filter)
    {
        return DB::connection('db_conf')
            ->table($this->subActivityTable)
            ->where($filter)
            ->first();
    }

    /**
     * 获取活动商品列表
     *
     * @params array $filter
     * @params array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getGoodsList(array $filter,$userId, $page = 1, $pageSize = 10, $fields=[])
    {
        $fields = [
            'goods.*', 'prizes.title', 'prizes.content',
            'prizes.pic_url', 'prizes.brand_logo',
            'prizes.brand','prizes.describe','attend.create_time as attendTime'
        ];

        $count = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'goods.goods_id')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'goods.goods_id')
            ->leftJoin($this->attendUserTable . ' as attend', function ($join) use ($userId){
                $join->on('attend.periods_id', '=', 'goods.periods_id')
                    ->on('attend.prizes_id', '=', 'goods.goods_id')
                    ->where('attend.user_id', '=', $userId);
            })
            ->where($filter)
            ->select($fields)
            ->orderBy('goods.sort')
            ->orderBy('goods.lottery_status')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }



    /**
     * 管理后台获取活动商品列表
     *
     * @params array $filter
     * @params array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getManagerGoodsList(array $filter, $page = 1, $pageSize = 10, $fields = ['goods.*', 'prizes.title', 'prizes.content', 'prizes.pic_url'])
    {
        $count = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'goods.goods_id')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'goods.goods_id')
            ->where($filter)
            ->select($fields)
            ->orderBy('goods.sort')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }

    /**
     * 查询是否参加某次抽奖
     *
     * @param array $filter
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function attendItem(array $filter)
    {
        return DB::connection('db_conf')
            ->table($this->attendUserTable)
            ->where($filter)
            ->first();
    }

    /**
     * 抽奖记录入库
     *
     * @param array $data
     * @return int
     */
    public function attendActivity(array $data)
    {
        return DB::connection('db_conf')
            ->table($this->attendUserTable)
            ->insertGetId($data);
    }

    /**
     * 抽奖记录
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function attendLog(array $filter, $page, $pageSize,
      $fields = ['prizes.*', 'log.*', 'goods.lottery_time', 'goods.id','goods.lottery_status'])
    {
        $count = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as log')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as log')
            ->leftJoin($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'log.prizes_id')
            ->leftJoin($this->subActivityGoodsTable . ' as goods', function ($join) {
                $join->on('log.periods_id', '=', 'goods.periods_id')
                    ->on('prizes.id', '=', 'goods.goods_id');
            })
            ->where($filter)
            ->select($fields)
            ->orderBy('log.id', 'desc')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }

    /**
     * 中奖记录
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function winningLog(array $filter, $page, $pageSize, $fields = ['prizes.*', 'log.*', 'goods.lottery_time', 'goods.id','goods.lottery_status'])
    {
        $count = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as log')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as log')
            ->leftJoin($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'log.prizes_id')
            ->leftJoin($this->subActivityGoodsTable . ' as goods', function ($join) {
                $join->on('log.periods_id', '=', 'goods.periods_id')
                    ->on('prizes.id', '=', 'goods.goods_id');
            })
            ->where($filter)
            ->select($fields)
            ->orderBy('log.id', 'desc')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }


    /**
     * 抽奖详情
     *
     * @param array $filter
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function lotteryItem(array $filter, $userId, $fields = [])
    {
        $fields = [
            'prizes.*','goods.*',
            'attend.create_time as attendTime',
            'win.id as winId', 'win.receive_status', 'win.order_sn',
            'win.give_time', 'win.promocard_id'
        ];

        $item = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'prizes.id', '=', 'goods.goods_id')
            ->leftJoin($this->attendUserTable . ' as attend', function ($join) use ($userId){
                $join->on('attend.periods_id', '=', 'goods.periods_id')
                    ->on('attend.prizes_id', '=', 'goods.goods_id')
                    ->where('attend.user_id', '=', $userId);
            })
            ->leftJoin($this->activityWinningTable . ' as win', function ($join) use ($userId){
                $join->on('win.periods_id', '=', 'goods.periods_id')
                    ->on('win.prizes_id', '=', 'goods.goods_id')
                    ->where('win.user_id', '=', $userId);
            })
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }

    /**
     * 抽奖详情
     *
     * @param array $filter
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function winItem(array $filter, $fields = ['*'])
    {
        $item = DB::connection('db_conf')
            ->table($this->activityWinningTable)
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }

    /**
     * 参与某次抽奖的用户
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function attendUsers(array $filter, $page, $pageSize, $fields = ['attUser.*', 'user.*'])
    {
        $count = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as attUser')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as attUser')
            ->join($this->activityUserTable . ' as user', 'attUser.user_id', '=', 'user.id')
            ->where($filter)
            ->select($fields)
            ->orderBy('attUser.id', 'desc')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }


    /**
     * 中奖用户
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function winningUsers(array $filter, $page, $pageSize, $fields = ['winUser.*', 'user.*'])
    {
        $count = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as winUser')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as winUser')
            ->join($this->activityUserTable . ' as user', 'winUser.user_id', '=', 'user.id')
            ->where($filter)
            ->select($fields)
            ->orderBy('winUser.id', 'desc')
            ->forPage($page, $pageSize)
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count, 'page' => $page, 'pageSize' => $pageSize];
    }


    /**
     * 奖品详情
     *
     * @param array $filter
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function prizesItem(array $filter, $fields = ['*'])
    {
        $item = DB::connection('db_conf')
            ->table($this->activityPrizesTable)
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }

    public function subActivityItem(array $filter, $fields = ['goods.*', 'prizes.title', 'prizes.content', 'prizes.pic_url'])
    {
        $item = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->activityPrizesTable . ' as prizes', 'goods.goods_id', '=', 'prizes.id')
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }

    public function increment($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->subActivityGoodsTable)
            ->where($where)
            ->increment($field, $value);
    }


    public function decrement($where, $field, $value = 1)
    {
        return DB::connection()
            ->table($this->subActivityGoodsTable)
            ->where($where)
            ->decrement($field, $value);
    }

    public function getSubGoodsInfo($filter,$fields = ['*'])
    {
        $item = DB::connection('db_conf')
            ->table($this->subActivityGoodsTable)
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }

    /**
     * 活动汇总
     * @param $periodsId
     * @return int
     */
    public function activitySummary($periodsId)
    {
        return DB::connection('db_conf')
            ->table($this->subActivityGoodsTable)
            ->where(['periods_id' => $periodsId, 'status' => 1, 'lottery_status' => 1])
            ->count();
    }

    /**
     * 用户参与活动汇总
     * @param $periodsId
     * @param $userId
     * @return int
     */
    public function userActivitySummary($periodsId, $userId)
    {
        return DB::connection('db_conf')
            ->table($this->subActivityGoodsTable . ' as goods')
            ->join($this->attendUserTable . ' as user', 'goods.goods_id', '=', 'user.prizes_id')
            ->where(['goods.periods_id' => $periodsId, 'goods.status' => 1, 'goods.lottery_status' => 1, 'user.user_id' => $userId])
            ->count();
    }
}
