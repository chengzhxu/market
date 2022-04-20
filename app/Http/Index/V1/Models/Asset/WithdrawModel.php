<?php

namespace App\Http\Index\V1\Models\Asset;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class WithdrawModel extends BaseModel
{
    protected $tableName = 'market_user_withdraw';

    public function createWithOrderSn($accountId, string $type)
    {
        $orderSn = $type . $accountId . date("Ymd") . randomKeys(3);

        if ($this->first(['order_no' => $orderSn])) {
            $this->createWithOrderSn($accountId, $type);
        }

        return $orderSn;
    }

    public function aggWithdrawNum($accountId, $type)
    {
        $filter = [
            ['account_id', '=', $accountId],
            ['create_time', '>', date("Y-m-01 00:00:00")],
            ['create_time', '<=', date("Y-m-t 23:59:59")],
            ['status', '=', 3],
            ['type', '=', $type],
        ];

        return DB::table($this->tableName)->where($filter)->count();
    }

    public function queryOrders($filter = [], $fields = ['*'], $page = 0, $pageSize = 0, $isCount = TRUE)
    {
        $db = DB::connection('db_conf')
            ->table($this->tableName)
            ->where($filter);

        $count = 0;
        if ($isCount) {
            $count = $db->count();
        }

        if ($page > 0) {
            $db->forPage($page, $pageSize);
        }

        return [
            'count' => $count,
            'list'  => $db->orderBy('id', 'desc')->get($fields)->toArray()
        ];
    }

    public function saveNoticeLog(array $data)
    {
        DB::connection('db_conf')
            ->table("market_withdraw_notice_log")
            ->insert($data);
    }

}