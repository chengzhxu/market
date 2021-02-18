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

class YlyxuefenService
{

    /**
     * 添加医学分
     *
     * @param array $params
     * @return void
     */
    public function addXuefen($params)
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

        !empty($params['operator']) &&  $data['operator']= $params['operator'];
        !empty($params['orderno']) &&  $data['orderno']= $params['orderno'];
        !empty($params['uniqueId']) &&  $data['uniqueId']= $params['uniqueId'];
        !empty($params['consumerid']) &&  $data['consumerid']= $params['consumerid'];

        $config = config("app.ylyJiFen");

        $data['sign'] = $this->xueFenSign($data, $config['keySecret']['yly_consumer']);
        $resJson      = httpPostJson($config['host'] . $config['storeRecord'], $data);
        $res          = json_decode($resJson, TRUE);

        if (empty($res['code']) || $res['code'] != 200) {
            Log::error(['msg' => '添加学分失败', 'param' => $data, 'res' => $res]);
            return [];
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