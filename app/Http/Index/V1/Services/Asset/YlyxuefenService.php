<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  YlyxuefenService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/8 15:06
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Asset;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Constraint\ExceptionMessage;

class YlyxuefenService
{
    const STORERECORD_URL = 'index/ylycredits/storeRecord';
    const REFUNDRECORD_URL = 'index/ylycredits/refundRecord';
    const GETOWNEDCREDITS_URL = 'index/ylycredits/getOwnedCredits';
    const GETCREDITSLIST_URL = 'index/ylycredits/getCreditsList';
    const USERBALANCE_URL = 'index/balance/balance';
    const SETUPWITHDRAWAL_URL = '/index/balance/setupWithdrawal';
    const BALANCEDETAIL_URL = '/index/balance/balanceDetail';
    const COMPLETEWITHDRAWAL_URL = '/index/balance/completeWithdrawal';
    const BACKWITHDRAWAL_URL = '/index/balance/backWithdrawal';

    private $config;

    public function __construct()
    {
        $this->config = config('app.ylyJiFen');
    }


    /**
     * 添加/扣除医学分
     *
     * @param array $params
     * @return void
     */
    public function addXuefen($params, $isAdd = 1)
    {
        $data = [
            'key'        => 'yly_consumer',
            'nonce_str'  => randomKeys(6),
            'account_id' => $params['account_id'],
            'store_id'   => $params['store_id'],
            'score'      => $params['score'],
            'module'     => $params['module'],
            'remark'     => $params['remark']
        ];

        !empty($params['operator']) && $data['operator'] = $params['operator'];
        !empty($params['orderno']) && $data['orderno'] = $params['orderno'];
        !empty($params['uniqueId']) && $data['uniqueId'] = $params['uniqueId'];
        !empty($params['consumerid']) && $data['consumerid'] = $params['consumerid'];
        !empty($params['effectiveStartTime']) && $data['effectiveStartTime'] = $params['effectiveStartTime'];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);

        $url     = $isAdd == 1 ? self::STORERECORD_URL : self::REFUNDRECORD_URL;
        $resJson = httpPostJson($this->config['host'] . $url, $data);
        $res     = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error('添加学分失败', ['param' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '请求学分服务失败'];
        }

        if ($res['code'] != 200) {
            Log::error('添加学分失败', ['param' => $data, 'res' => $res]);
        }

        return $res;
    }

    /**
     * 查询总学分
     * @param $params
     * @return array|mixed
     */
    public function queryTotalXuefen($params)
    {
        if (empty($params['mchid']) || empty($params['account_id'])) {
            return ['code' => 400, 'msg' => '参数错误'];
        }

        $data = [
            'mchid'      => $params['mchid'],
            'account_id' => $params['account_id'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::GETOWNEDCREDITS_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '查询学分失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '请求学分服务失败'];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '查询学分失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }

    public function queryXuefenList($params)
    {
        if (empty($params['mchid']) || empty($params['accountId'])) {
            return ['code' => 400, 'msg' => '参数错误'];
        }

        $data = [
            'mchid'      => $params['mchid'],
            'account_id' => $params['accountId'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer',
            'page'       => isset($params['page']) ? intval($params['page']) : 1,
            'size'       => isset($params['pageSize']) ? intval($params['pageSize']) : 10
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::GETCREDITSLIST_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '查询学分失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '请求学分服务失败'];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '查询学分失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }

    /**
     * 获取用户余额
     * @param $accountId
     * @param string $mchid
     * @return array|mixed
     */
    public function getUserBalance($accountId, $mchid = 'hcp')
    {
        $data = [
            'mchid'      => $mchid,
            'account_id' => $accountId,
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::USERBALANCE_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '查询余额失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '请求学分服务失败', 'data' => ['balance' => 0]];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '查询余额失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }


    /**
     * 发起提现
     * @return mixed
     */
    public function applyWithdraw(array $params)
    {
        $data = [
            'mchid'      => $params['mchid'],
            'account_id' => $params['accountId'],
            'money'      => $params['withdrawMoney'],
            'batch'      => $params['orderSn'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::SETUPWITHDRAWAL_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '发起提现失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '发起提现失败', 'data' => ['balance' => 0]];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '发起提现失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }


    /**
     * 完成提现
     * @return mixed
     */
    public function completeWithdraw(array $params)
    {
        $data = [
            'mchid'      => $params['mchid'],
            'account_id' => $params['accountId'],
            'batch'      => $params['orderSn'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::COMPLETEWITHDRAWAL_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '完成提现失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '完成提现失败', 'data' => ['balance' => 0]];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '完成提现失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }


    /**
     * 提现失败回滚冻结金额
     * @return mixed
     */
    public function backWithdrawal(array $params)
    {
        $data = [
            'is_remit'   => $params['is_remit'],
            'mchid'      => $params['mchid'],
            'account_id' => $params['accountId'],
            'batch'      => $params['orderSn'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::BACKWITHDRAWAL_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '提现回滚失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '提现回滚失败', 'data' => ['balance' => 0]];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '提现回滚失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }


    /**
     * 余额明细
     * @param array $params
     * @return array|mixed
     */
    public function userBalanceDetail(array $params)
    {
        $data = [
            'mchid'      => $params['mchid'],
            'account_id' => $params['accountId'],
            'page'       => $params['page'],
            'pageSize'   => $params['pageSize'],
            'nonce_str'  => randomKeys(6),
            'key'        => 'yly_consumer'
        ];
        !empty($params['balanceType']) && $data['balance_type'] = $params['balanceType'];

        $data['sign'] = $this->xueFenSign($data, $this->config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($this->config['host'] . self::BALANCEDETAIL_URL, $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res) || empty($res['code'])) {
            Log::error(['msg' => '查询余额失败', 'params' => $data, 'res' => $res]);

            return ['code' => 400, 'msg' => '请求学分服务失败', 'data' => ['balance' => 0]];
        }

        if ($res['code'] != 200) {
            Log::error(['msg' => '查询余额失败', 'params' => $data, 'res' => $res]);
        }

        return $res;
    }


    private function xueFenSign($params, $secret)
    {
        $params = array_filter($params, function ($item) {
            return (is_null($item) || $item === '') ? FALSE : TRUE;
        });

        $nonceStr = $params['nonce_str'];

        ksort($params);
        $stringA = '';
        $glue    = '';

        foreach ($params as $k => $v) {
            $stringA .= $glue . $k . '=' . $v;
            $glue    = '&';
        }

        $stringSignTemp = $stringA . '&secret=' . $secret;
        $stringSign     = md5(md5($stringSignTemp) . $nonceStr);

        return $stringSign;
    }
}