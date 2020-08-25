<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  ActivityUserService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 14:55
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\Activity;

use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\Activity\ActivityUserModel;

class ActivityUserService extends ActivityBase
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new ActivityUserModel();
    }

    public function bindMobile($params)
    {

    }

    public function checkUserInfo($wxuser)
    {
        $filter = [];

        if ( !empty($wxuser['unionid']) && !empty($wxuser['phone'])) {
            $user = $this->userModel->userInfo(['unionid' => $wxuser['unionid'], 'mobile' => $wxuser['phone']]);

            if ( !$user) {
                $user_data = [
                    'mobile'     => $wxuser['phone'],
                    'unionid'    => $wxuser['unionid'],
                    'openid'     => $wxuser['openid'],
                    'nickname'   => $wxuser['nickname'],
                    'account_id' => $wxuser['accountId'],
                ];

                $userId = $this->userModel->addDataGetId($user_data);

                $user = $this->userModel->userInfo(['id' => $userId]);

                return $user;
            }
        }

        !empty($wxuser['unionid']) && $filter['unionid'] = $wxuser['unionid'];
        !empty($wxuser['mobile']) && $filter['mobile'] = $wxuser['mobile'];
        !empty($wxuser['phone']) && $filter['mobile'] = $wxuser['phone'];

        return $this->userModel->userInfo($filter);
    }

    public function getUserInfo($filter)
    {
        return $this->userModel->userInfo($filter);
    }

    public function updateUserInfo($data,$filter)
    {
        return $this->userModel->updateUser($data,$filter);
    }

}