<?php

namespace App\Http\Index\V1\Controllers\H5Editor;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Models\H5\MarketH5Page;
use App\Http\Index\V1\Services\H5\H5EditorService;
use Illuminate\Http\Request;

class ManagerController extends BaseController
{
    /**
     * 获取我的H5列表
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function getPageList(Request $request)
    {
        $params = $this->validate($request, [
            'tid' => ''
        ]);

        $params['user_id'] = $request->saberUser['user_id'];

        return $this->response((new H5EditorService())->getH5List($params));
    }

    /**
     * 删除H5页面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function removePage(Request $request)
    {
        $params = $this->validate($request, [
            'id' => 'required|int',
        ]);

        $result = (new MarketH5Page())->updateData([['id', $params['id']]], ['is_delete' => 1]);

        return $this->response($result);
    }

    /**
     * 获取我的H5列表
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function getTplPageList(Request $request)
    {
        $params = $this->validate($request, [
            'tid' => ''
        ]);

        $params['user_id'] = $request->saberUser['user_id'];

        return $this->response((new H5EditorService())->getH5List($params));
    }
}
