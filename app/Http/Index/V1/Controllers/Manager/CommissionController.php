<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CommissionController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/28 13:39
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Market\CommissionService;

class CommissionController extends BaseController
{
    private $request;
    private $commissionService;

    public function __construct(Request $Request, CommissionService $commissionService)
    {
        $this->request           = $Request;
        $this->commissionService = $commissionService;
    }

    /**
     * 分销关系黑名单列表
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function blacklist()
    {
        $params = $this->request->input();

        $data = $this->commissionService->blacklistItems($params);

        return $this->response($data['data'], $data['msg'], $data['code']);
    }

    /**
     * 添加分销关系黑名单
     *
     * @return \App\Http\Base\Controllers\json
     */
    public function storeBlacklist()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params,
            'account_id,realName,mobile,creatorId'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $res = $this->commissionService->storeBlacklist($params);

        return $this->response([], $res['msg'], $res['code']);
    }


    public function updateBlacklist()
    {
        $params = $this->request->input();
        $valida = $this->validateCheck($params,
            'id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $res = $this->commissionService->updateBlacklist($params);

        return $this->response([], $res['msg'], $res['code']);
    }
}