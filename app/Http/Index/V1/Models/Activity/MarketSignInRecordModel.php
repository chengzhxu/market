<?php
/**
 * User: Sean
 * Date: 2020/8/11
 * Time: 20:08
 */

namespace App\Http\Index\V1\Models\Activity;


use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class MarketSignInRecordModel extends BaseModel
{
    protected $tableName = 'market_sign_in_records';

    const STATUS_NORMAL = 1;
    const STATUS_OTHER = 3;

    /**
     * 查询列表数据
     * @param $where
     * @param array $whereIn
     * @param string|array $orderBy
     * @param array $columns
     * @return mixed
     */
    public function getList($where, $whereIn = [], $orderBy = '', $columns = ['*'])
    {
        $db = DB::connection();
        $db = $db->table($this->tableName);
        $db = $db->where($where);
        if ($whereIn) {
            $db = $db->whereIn($whereIn['column'], $whereIn['value']);
        }
        if ($orderBy) {
            $db = $db->orderBy($orderBy['column'] ?? $orderBy, $orderBy['direction'] ?? 'desc');
        }
        return $db->get($columns);
    }

    /**
     * 获取缓存key
     * @param $userId
     * @param string $source
     * @return string
     */
    public function getCacheSignDayKey($userId, $source = 'APP_SIGN'){
        return 'market:countSignDay:' . $source . ':' . $userId . ':' . date('Ymd');
    }

    /**
     * @param $userId
     * @param $days
     * @param string $source
     * @return mixed
     */
    public function setCacheSignDay($userId, $days, $source = 'APP_SIGN')
    {
        return Redis::setex($this->getCacheSignDayKey($userId, $source), 3600, $days);
    }

    /**
     * @param $userId
     * @param string $source
     * @return bool|int
     */
    public function getCacheSignDay($userId, $source = 'APP_SIGN')
    {
        $redisKey = $this->getCacheSignDayKey($userId, $source);
        // Redis::del($redisKey);
        if (Redis::exists($redisKey)) {
            return intval(Redis::get($redisKey));
        }
        return false;
    }

    /**
     * 删除key
     * @param $userId
     * @param string $source
     */
    public function delCacheSignDay($userId, $source = 'APP_SIGN')
    {
        Redis::del($this->getCacheSignDayKey($userId, $source));
    }

    /**
     * 统计某一来源的累计签到天数
     * @param $userId
     * @param string $source
     * @return int
     */
    public function countSignDay($userId, $source = 'APP_SIGN')
    {
        $redisResult = $this->getCacheSignDay($userId, $source);
        if ($redisResult) {
            return $redisResult;
        }

        $where            = [];
        $where['user_id'] = $userId;
        if (!empty($source)) {
            $where['source'] = $source;
        }

        $db   = DB::connection();
        $db   = $db->table($this->tableName);
        $days = $db->where($where)->distinct()->count(['sign_in_date']);

        $this->setCacheSignDay($userId, $days, $source);

        return $days;
    }

    /**
     * 获取签到奖品数量
     * @param $recordData
     * @param string $signInDate
     * @return int
     * @throws \Exception
     */
    public function signPrizeNum($recordData, $signInDate = '')
    {
        $redisKey = 'market:signPrizeNum:' . $recordData['user_id'] . ':' . date('Ymd');
        Redis::del($redisKey);
        if (Redis::exists($redisKey)) {
            return intval(Redis::get($redisKey));
        }

        $data = $this->first([
            'user_id'             => $recordData['user_id'],
            'status'              => self::STATUS_NORMAL,
            'sign_in_date'        => $signInDate,
            'sign_in_activity_id' => $recordData['sign_in_activity_id'],
            'source'              => $recordData['source'],
        ]);

        $buguhua = $data ? $data->buguhua : 0;

        Redis::setex($redisKey, 3600, $buguhua);

        return $buguhua;
    }
}
