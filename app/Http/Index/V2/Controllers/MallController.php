<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MallController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/11 19:05
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V2\Controllers;

use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use Illuminate\Http\Request;
use App\Http\Base\Controllers\BaseController;

class MallController extends BaseController
{
    public function getTags(Request $request)
    {
        $params   = $this->validate($request, [
            'tagId'  => 'int',
            'name'   => 'string|max:255',
            'status' => 'int|in:1,2'
        ]);
        $where    = [];

        $where['status'] = !empty($params['status']) ? $params['status'] : 1;

        $data = (new MarketingAssistantService())->getMalltags($where);

        return $this->camelResponse($data);
    }
}