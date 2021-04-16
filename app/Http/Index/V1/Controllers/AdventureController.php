<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 18:43
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\AdventureService;
use App\Http\Index\V1\Services\Common\MiddleService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class AdventureController extends BaseController
{
    private $request;
    private $adventureService;

    public function __construct(Request $Request, AdventureService $adventureService)
    {
        $this->request          = $Request;
        $this->adventureService = $adventureService;
    }

    /**
     * 活动入口
     * @return \Laravel\Lumen\Http\Redirector
     */
    public function index()
    {
        $params      = $this->request->input();
        $adventureId = $params['adventureId'] ?? 1;

        $item = $this->adventureService->item($adventureId);

        $url = config('yly.officetmpapp.host') . '/user-activity/#/luck-draw?adventureId=' . $adventureId;

        if ( !empty($item) && $item['type'] == 4) {
            $url = config('yly.officetmpapp.host') . '/user-activity/#/';
        }

        return redirect($url);
    }

    /**
     * 活动详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['adventureId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['accountId']  = $this->request->ylyAuthUser['accountId'];
        $data                 = $this->adventureService->item($params['adventureId']);
        $residue_num          = $this->adventureService->getUserResidueNum($params);
        $data['residue_num']  = $residue_num < 0 ? 0 : $residue_num;
        $data['material']     = $this->adventureService->materialItems($params);
        $data['adventureUrl'] = $this->request->root() . "/v1/adventure/index?adventureId={$params['adventureId']}";

        return $this->camelResponse($data);
    }

    /**
     * 获取用户详情
     * @return \App\Http\Base\Controllers\json
     */
    public function getUserInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user = $this->request->ylyAuthUser;

        return $this->camelResponse($user);
    }

    /**
     * 获取活动商品
     * @return \App\Http\Base\Controllers\json
     */
    public function getGoodsItems()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['is_mobile'] = 1;
        $params['status']    = 1;
        $data                = $this->adventureService->activityGoodsItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 参加活动
     * @return \App\Http\Base\Controllers\json
     */
    public function playing()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }
        $user = $this->request->ylyAuthUser;
        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 63001);
        }
        $user['nickname'] = (isset($user['nickName']) && !empty($user['nickName'])) ? $user['nickName'] : ($user['nickname'] ?? '');

        if (empty($user['nickname']) || empty($user['headimgurl'])) {
            $middleUser = (new MiddleService())->getMiddleUserByCache($user['accountId']);
            if ( !empty($middleUser) && !empty($middleUser['nickName'])) {
                $user['nickname']   = $middleUser['nickName'];
                $user['headimgurl'] = $middleUser['avatar'];
            }
        }

        $params['accountId']  = $user['accountId'];
        $params['mobile']     = $user['phone'];
        $params['nickname']   = $user['nickname'];
        $params['headimgurl'] = !empty($user['headimgurl']) ? $user['headimgurl'] : '';

        $res = $this->adventureService->adventure(intval($params['adventureId']), $params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 参加抢购提供给JAVA的接口
     * @return \App\Http\Base\Controllers\json
     */
    public function panicBuying()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'adventureId,goodsId,accountId,nickname'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $res = $this->adventureService->adventure(intval($params['adventureId']), $params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 获取用户参加的活动记录
     * @return \App\Http\Base\Controllers\json
     */
    public function getAdventrueLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user                = $this->request->ylyAuthUser;
        $params['accountId'] = $user['accountId'];
        $params['is_mobile'] = 1;

        $data = $this->adventureService->adventureLog($params);

        return $this->camelResponse($data);
    }

    /**
     * 获取广播记录
     * @return \App\Http\Base\Controllers\json
     */
    public function getBroadcastLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['is_mobile'] = 1;
        $params['isLucky']   = 1;
        $params['pageSize']  = 50;
        $data                = $this->adventureService->adventureLog($params);

        if ( !empty($data['list'])) {
            foreach ($data['list'] as &$v) {
                $v->nickname = confusedNickname($v->nickname);
            }
        }

        return $this->camelResponse($data);
    }

    /**
     * 查看我的第三方优惠券详情
     */
    public function myCouponInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'storeId,couponCode'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->getothersCoupon($params);

        return $this->camelResponse($data);
    }

    /**
     * 我的抽奖码
     */
    public function mySpecialno()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }
        $user                = $this->request->ylyAuthUser;
        $params['accountId'] = $user['accountId'];

        $result               = [];
        $result['specialNos'] = $this->adventureService->specialno($params);
        $result['statistics'] = $this->adventureService->adventureStatistics($params);
        $result['attendType'] = $this->adventureService->attendType($params);

        return $this->camelResponse($result);
    }

    /**
     * 大牌已参与的活动
     */
    public function dapaiAttendLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'type'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user                = $this->request->ylyAuthUser;
        $params['accountId'] = $user['accountId'];
        $data                = $this->adventureService->dapaiAttendLog($params);

        return $this->camelResponse($data);
    }

    /**
     * 大牌未参与的活动
     */
    public function dapainotAttendLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'type'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user                = $this->request->ylyAuthUser;
        $params['accountId'] = $user['accountId'];
        $data                = $this->adventureService->notAttendLog($params);

        return $this->camelResponse($data);
    }

    /**
     * 用户主动领取奖励
     */
    public function receiveAward()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['id' => 'required|int']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user                = $this->request->ylyAuthUser;
        $params['accountId'] = $user['accountId'];
        $res                 = $this->adventureService->receiveLottery($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 根据活动类型获取所有活动
     */
    public function adventureList()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'type'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user                 = $this->request->ylyAuthUser;
        $params['accountId']  = $user['accountId'];
        $params['is_mobile']  = 1;
        $params['start_time'] = date("Y-m-d H:i:s");
        $res                  = $this->adventureService->getItems($params);

        return $this->camelResponse($res);
    }

    /**
     * 全局弹幕
     */
    public function getBarrage()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'type'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $res = $this->adventureService->barrage($params);

        return $this->camelResponse($res);
    }

    /**
     * 大牌首页
     * @return \Illuminate\Http\JsonResponse
     */
    public function dapaiIndex()
    {
        $params = $this->request->input();

        $params['user'] = $this->request->ylyAuthUser;

        $res = $this->adventureService->dapaiIndexData($params);

        return $this->camelResponse($res);
    }

    /**
     * 大牌活动详情
     * @return \Illuminate\Http\JsonResponse
     */
    public function dapaiItem()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['adventureId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['accountId'] = $this->request->ylyAuthUser['accountId'];
        $fields              = ['id', 'title', 'pic_url', 'type', 'end_time', 'rules_text', 'description',
            'asset_expend', 'asset_expend_type', 'initial_participate_num', 'run_lottery'
        ];

        $data = $this->adventureService->item($params['adventureId'], $fields);

        if ( !empty($data)) {
            $data['attendNum'] = $this->adventureService->adventureStatistics($params);

            $params['page']      = 1;
            $params['pageSize']  = 4;
            $data['attendUsers'] = $this->adventureService->adventureUsers($params);

            $params['page']              = 0;
            $data['luckUsers']           = $this->adventureService->luckUsers($params);
            $data['convertibilityGoods'] = $this->adventureService->convertibilityGoods($params);
        }

        return $this->camelResponse($data);
    }

    /**
     * 好友助力接口
     * @return \Illuminate\Http\JsonResponse
     */
    public function assistance()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['adventureId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->item($params['adventureId']);

        if (empty($data)) {
            return $this->camelResponse([], '活动不存在', 40010);
        }

        $expire   = strtotime($data['end_time']) - time();
        $user     = $this->request->ylyAuthUser;
        $cacheKey = 'market:adventureassistance:' . $params['adventureId'] . ':' . $user['accountId'];
        Redis::setex($cacheKey, $expire, 1);

        return $this->camelResponse();
    }

    /**
     * 获取分享素材
     * @return \Illuminate\Http\JsonResponse
     */
    public function getShareData()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            ['adventureId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $fields = ['id', 'title', 'share_thumbimg', 'share_desc', 'pic_url', 'type'];

        $data = $this->adventureService->item(intval($params['adventureId']), $fields);

        return $this->camelResponse($data);
    }

    public function activityInfoEntrance()
    {
        $params      = $this->request->input();
        $adventureId = $params['adventureId'] ?? 1;

        $item = $this->adventureService->item($adventureId);

        $url = config('yly.officetmpapp.host') . '/user-activity/#/luck-draw?adventureId=' . $adventureId;

        if ( !empty($item) && $item['type'] == 4) {
            $url = config('yly.officetmpapp.host') . '/user-activity/#/hole/prize-detail?adventureId=' . $adventureId;
        }

        return redirect($url);
    }

    /**
     * 大牌免费拿
     * @return \Illuminate\Http\JsonResponse
     */
    public function dapaiConvertibility()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['adventureId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $user = $this->request->ylyAuthUser;
        if (empty($user) || empty($user['accountId']) || empty($user['phone'])) {
            return $this->camelResponse([], '用户未登陆', 63001);
        }
        $user['nickname'] = (isset($user['nickName']) && !empty($user['nickName'])) ? $user['nickName'] : ($user['nickname'] ?? '');

        if (empty($user['nickname']) || empty($user['headimgurl'])) {
            $middleUser = (new MiddleService())->getMiddleUserByCache($user['accountId']);
            if ( !empty($middleUser) && !empty($middleUser['nickName'])) {
                $user['nickname']   = $middleUser['nickName'];
                $user['headimgurl'] = $middleUser['avatar'];
            }
        }

        $params['accountId']  = $user['accountId'];
        $params['mobile']     = $user['phone'];
        $params['nickname']   = $user['nickname'];
        $params['headimgurl'] = !empty($user['headimgurl']) ? $user['headimgurl'] : '';

        $res = $this->adventureService->dapaiConversion($params['adventureId'], $params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);

    }

    /**
     * 开奖 XXL JOB 调度
     * @return \Illuminate\Http\JsonResponse
     */
    public function lottery()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'type'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        ini_set('max_execution_time', 300);
        $res = $this->adventureService->adventureLottery($params);

        Log::info('adventureLotteryEnd', ['date' => date("Y-m-d H:i:s")]);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }
}