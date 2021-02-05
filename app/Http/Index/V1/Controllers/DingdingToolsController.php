<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  DingdingToolsController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/2/5 14:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Common\DingdingService;

class DingdingToolsController extends BaseController
{
    private $request;

    public function __construct(Request $Request)
    {
        $this->request = $Request;
    }

    /**
     * 获取钉钉后台审批实例列表入库
     */
    public function getProcessinstance()
    {
        $service = new DingdingService();

        var_dump($service->gettoken());
        exit;
    }

    /**
     * 后台发放学分接口
     */
    public function sendCredits()
    {

    }


}