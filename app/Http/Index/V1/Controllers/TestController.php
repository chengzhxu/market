<?php
/**
 * User: Sean
 * Date: 2020/12/11
 * Time: 17:47
 */

namespace App\Http\Index\V1\Controllers;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Support\Facades\Log;


class TestController extends BaseController
{
    public function index()
    {
        $data   = $this->content();
        $url    = 'https://market.doctopia.com.cn/v1/new-customer/register/member/mj';
        $header = ['m-token: a3c207BFFF986B451956DB85A7C8D3e0'];
        // $data   = [
        //     "mobile"     => "13036810113",
        //     "nickname"   => "惠",
        //     "babyStatus" => 2,
        //     "babybirth"  => "2017/12/28"
        // ];
        $date = '2020-1-10';
        foreach ($data as $key => $val) {
            $d                = rand(1, 5);
            $date             = date('Y-m-d', strtotime("+$d day", strtotime($date)));
            $val['babybirth'] = $date;
            $result           = httpPostJson($url, $val, $header);
            Log::info(($key + 1) . '>>>>>>>>>' . $val['mobile'], ['result' => $result, 'val' => $val]);
        }
        // $result = httpPostJson($url, $data, $header);
        //
        // return $this->response(json_decode($result, true));
        return $this->response([]);
    }

    public function content()
    {
        $content = "
19977175893	无	2
19994579302	无	2
";

        $content = str_replace(['	', "\r\n", "\n"], [',', ';', ';'], $content);
        $tmp     = explode(';', $content);
        $arr     = [];
        foreach ($tmp as $value) {
            if (empty($value)) continue;
            $info  = explode(',', $value);
            $arr[] = [
                'mobile'     => $info[0] ?? null,
                'nickname'   => $info[1] ?? null,
                // 'babybirth'  => $info[2] ?? null,
                'babyStatus' => $info[2] ?? null
            ];
        }
        return $arr;
    }
}