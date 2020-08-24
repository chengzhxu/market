<?php
/**
 * User: Sean
 * Date: 2020/8/21
 * Time: 15:39
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Index\V1\Models\Activity\MarketActivityWelfare;
use App\Utils\ToolsUtil;
use Illuminate\Http\Request;

class ManagerWelfareController extends ManagerBaseController
{
    /**
     * 创建福利限时领
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function create(Request $request)
    {
        $params = $this->validate($request, [
            'name'    => 'required|string',
            'picUrl'  => 'string',
            'content' => 'string',
            'type'    => 'int|in:1,2',
            'status'  => 'int|in:1,2'
        ]);
        $result = (new MarketActivityWelfare())->addData(ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }
        return $this->response([], '创建福利限时领失败', 500);
    }

    /**
     * 编辑福利限时领
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function save(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'name'    => 'string',
            'picUrl'  => 'string',
            'content' => 'string',
            'type'    => 'int|in:1,2',
            'status'  => 'int|in:1,2'
        ]);
        if (empty($params)) {
            return $this->response([], '未发现更新数据', 200);
        }
        $result = (new MarketActivityWelfare())->updateData([['id', $id]], ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }
        return $this->response([], '编辑福利限时领失败', 500);
    }

    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function search(Request $request)
    {
        $params   = $this->validate($request, [
            'name'   => 'string|max:255',
            'status' => 'int|in:1,2'
        ]);
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('page_size', 10);

        $model              = new MarketActivityWelfare();
        $where['is_delete'] = $model::DELETE_NOT;
        $request->get('name') && $where['name'] = $params['name'];
        $request->get('status') && $where['status'] = $params['status'];


        $result = $model->search($where, ['offset' => $page, 'limit' => $pageSize], 'id');
        $total  = $model->count($where);
        return $this->response([
            'list' => $result,
            'page' => [
                'page'  => $page,
                'total' => $total,
            ],
        ]);
    }

    /**
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function detail(int $id)
    {
        return $this->response((new MarketActivityWelfare())->first(['id' => $id]), '', 200);
    }

    /**
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function delete(int $id)
    {
        $model = new MarketActivityWelfare();
        return $this->response($model->updateData([['id', $id]], ['is_delete' => $model::DELETE_YES]));
    }
}
