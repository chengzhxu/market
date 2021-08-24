<?php
/**
 * User: Sean
 * Date: 2020/12/11
 * Time: 17:47
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Http\Index\V1\Services\Common\MiddleService;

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
//        $date = '2020-1-10';
//        dump($data);exit;
        foreach ($data as $key => $val) {
//            $d                = rand(1, 5);
//            $date             = date('Y-m-d', strtotime("+$d day", strtotime($date)));
//            $val['babybirth'] = $date;
            $val['babybirth'] = date('Y-m-d', strtotime($val['babybirth']));

            $result = httpPostJson($url, $val, $header);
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
13012999311	小鱼	2020/6/7	2
13197715820	湘湘	2020/6/1	2
13437656182	娟姐姐	2020/7/2	2
15006356631	胖胖	2020/5/26	2
15270700897	健康幸福	2020/4/26	2
15602626138	吖连	2020/7/23	2
18379745439	快乐	2020/6/28	2
18759825110	娟	2020/11/6	2
";

        $content = str_replace(['	', "\r\n", "\n"], [',', ';', ';'], $content);
        $tmp     = explode(';', $content);
        $arr     = [];
        foreach ($tmp as $value) {
            if (empty($value)) continue;
            $info  = explode(',', $value);
            $arr[] = [
                'mobile'     => $info[0] ?? NULL,
                'nickname'   => $info[1] ?? NULL,
                'babybirth'  => $info[2] ?? NULL,
                'babyStatus' => $info[3] ?? NULL
            ];
        }

        return $arr;
    }

    public function testScore()
    {
        $db    = DB::connection('db_conf');
        $items = $db->table('test_score')->where(['take' => 1, 'account_id' => 0])->limit(50)->get()->toArray();

        foreach ($items as $v) {
            $middleUser = (new MiddleService())->getMiddleUserByMobile($v->mobile);
            $middleUser = json_decode($middleUser, TRUE);

            if ( !empty($middleUser['code']) && $middleUser['code'] == 200 && !empty($middleUser['data']['id'])) {
                $account_id = $middleUser['data']['id'];
                $db->table('test_score')->where(['mobile' => $v->mobile])->update(['account_id' => $account_id]);

            }
        }

        echo 11;
    }
}
