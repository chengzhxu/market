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
    private $activityGoodsTable = 'market.market_prizes';
    private $activityWinningTable = 'market.market_activity_winning_log';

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
     * @param array $filter
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getGoodsList(array $filter, $fields = ['*'])
    {

        return DB::connection('db_conf')
            ->table($this->activityGoodsTable)
            ->whereIn('id', $filter['id'])
            ->where('status', '=', 1)
            ->select($fields)
            ->orderBy('sort')
            ->get()
            ->toArray();
    }

    /**
     * 查询是否参加某次抽奖
     *
     * @param array $filter
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function getAttendItem(array $filter)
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
    public function attendLog(array $filter, array $forpage, $fields = ['prizes.*', 'log.*'])
    {
        $count = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as log')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as log')
            ->join($this->activityGoodsTable . ' as prizes', 'prizes.id', '=', 'log.prizes_id')
            ->where($filter)
            ->select($fields)
            ->orderBy('log.id', 'desc')
            ->forPage($forpage['page'], $forpage['page_size'])
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count];
    }

    /**
     * 中奖记录
     *
     * @param array $filter
     * @param array $forpage
     * @param array $fields
     * @return array
     */
    public function winningLog(array $filter, array $forpage, $fields = ['prizes.*', 'log.*'])
    {
        $count = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as log')
            ->where($filter)->count();

        $items = DB::connection('db_conf')
            ->table($this->activityWinningTable . ' as log')
            ->join($this->activityGoodsTable . ' as prizes', 'prizes.id', '=', 'log.prizes_id')
            ->where($filter)
            ->select($fields)
            ->orderBy('log.id', 'desc')
            ->forPage($forpage['page'], $forpage['page_size'])
            ->get()
            ->toArray();

        return ['items' => $items, 'count' => $count];
    }


    /**
     * 抽奖详情
     *
     * @param array $filter
     * @param array $fields
     * @return \Illuminate\Database\Eloquent\Model|null|object|static
     */
    public function attendItem(array $filter, $fields = [])
    {
        $fields = [
            'log.*',
            'prizes.*',
            'win.id as winid','win.receive_status'
        ];

        $item = DB::connection('db_conf')
            ->table($this->attendUserTable . ' as log')
            ->join($this->activityGoodsTable . ' as prizes', 'prizes.id', '=', 'log.prizes_id')
            ->leftJoin($this->activityWinningTable . ' as win', function ($join) {
                $join->on('win.periods_id', '=', 'log.periods_id')
                    ->on('win.prizes_id', '=', 'log.prizes_id');
            })
            ->where($filter)
            ->select($fields)
            ->first();

        return $item;
    }



}