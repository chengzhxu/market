<?php

namespace App\Http\Index\V1\Models;

use App\Http\Base\Models\BaseModel;
use Illuminate\Support\Facades\DB;

class NewCustomerModel extends BaseModel
{
    /**
     * 新增是否惠氏新客的查询记录明细
     *
     * @params  string $mobile 手机号
     * @params  int $new_customer 是否新客，1=新客，其他为非新客
     * @return mixed
     */
    public function addYlyHaMobileList($data)
    {
        return DB::connection('db_conf')
            ->table('market.market_newcustomer_log')
            ->insertGetId($data);
    }

    public function getConsumerInfo(array $filter, $filed = ['account_id', 'nickname', 'confinement_date'])
    {
        return DB::connection('db_conf')
            ->table('ylydatabase.t_wx_consumer_info')
            ->where($filter)
            ->first($filed);
    }

    public function saveTemVisitLog($data)
    {
        return DB::connection('db_conf')
            ->table('market.market_temporary_visit_log')
            ->insertGetId($data);
    }

}
