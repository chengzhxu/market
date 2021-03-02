<?php

namespace App\Http\Index\V1\Controllers\H5Editor;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Models\H5\MarketH5Form;
use App\Http\Index\V1\Models\H5\MarketH5Page;
use App\Http\Index\V1\Models\H5\MarketH5TplCategory;
use App\Http\Index\V1\Models\H5\MarketH5TplPage;
use App\Http\Index\V1\Services\H5\H5EditorService;
use Illuminate\Http\Request;

class PageController extends BaseController
{
    /**
     * 获取H5页面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function getInfo(Request $request)
    {
        $params = $this->validate($request, [
            'tid' => 'required|string',
        ]);

        $where['tid'] = $params['tid'];
        if ( !$request->isMobile) {
            $where['user_id'] = $request->saberUser['user_id'];
        }

        $data = (new H5EditorService())->getH5Data($where, ['page_config as pageConfig', 'tpl']);

        return $this->response($data ?? []);
    }

    /**
     * 获取我的H5列表
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getList(Request $request)
    {
        return $this->response((new H5EditorService())->getH5ListAll([
            'user_id' => $request->saberUser['user_id']
        ]));
    }

    /**
     * 保存H5页面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function save(Request $request)
    {
        $params = $this->validate($request, [
            'pageConfig' => 'required|array',
            'tid'        => 'required|string',
            'tpl'        => 'required|array',
        ]);

        $params['user_id']     = $request->saberUser['user_id'];
        $params['page_config'] = json_encode($params['pageConfig']);
        $params['tpl']         = json_encode($params['tpl']);
        unset($params['pageConfig']);

        (new H5EditorService())->saveH5Data($params);

        return $this->response(['tid' => $params['tid']]);
    }

    /**
     * 获取模板库分类
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getTplCate(Request $request)
    {
        $data = (new MarketH5TplCategory)->getListAll(['status' => 1], ['id', 'title']);

        return $this->response($data ?? []);
    }

    /**
     * 获取模板库列表
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getTplList(Request $request)
    {
        $data = (new MarketH5TplPage())->getListAll(['is_delete' => 0], ['cid', 'tid', 'name', 'img']);

        return $this->response($data ?? []);
    }

    /**
     * 获取模板页面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getTplPage(Request $request)
    {
        $params = $this->validate($request, [
            'tid' => 'required|string',
        ]);

        $where['tid'] = $params['tid'];

        $data = (new H5EditorService())->getTplH5Data($where, ['page_config as pageConfig', 'tpl', 'name']);

        return $this->response($data ?? []);
    }

    /**
     * 保存模板页面
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function saveTPL(Request $request)
    {
        $params = $this->validate($request, [
            'img'        => '',
            'cid'        => 'required|int',
            'name'       => 'required|string',
            'tid'        => 'required|string',
            'pageConfig' => 'required|array',
            'tpl'        => 'required|array',
        ]);

//        $params['user_id']     = $request->saberUser['user_id'];
        $params['page_config'] = json_encode($params['pageConfig']);
        $params['page_config'] = json_encode($params['pageConfig']);
        $params['tpl']         = json_encode($params['tpl']);
        unset($params['pageConfig']);

        $result = (new MarketH5TplPage())->saveData($params);
        if ( !$result) {
            return $this->response([], '保存失败或重复保存', 400);
        }

        return $this->response(['tid' => $params['tid']]);
    }

    /**
     * 保存表单数据
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function saveForm(Request $request)
    {
        $params = $this->validate($request, [
            'tid'     => 'required|string',
            'content' => 'array',
        ]);

        $params['content'] = json_encode($params['content']);

        $result = (new MarketH5Form())->addData($params);

        return $this->response($result);
    }
}
