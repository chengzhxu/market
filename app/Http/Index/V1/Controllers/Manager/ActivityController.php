<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  Activity.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2020/8/11 10:16
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;


class ActivityController extends BaseController
{

    public function createActivity(Request $Request)
    {
        return $this->response([], '');
    }

    public function activityItems(Request $Request)
    {
        return $this->response([], '');
    }

    public function activityItem(Request $Request)
    {
        return $this->response([], '');
    }

    public function subActivity(Request $Request)
    {
        return $this->response([], '');
    }

}