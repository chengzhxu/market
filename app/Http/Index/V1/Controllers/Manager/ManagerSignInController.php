<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:26
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Index\V1\Models\Activity\MarketSignInActivityModel;
use App\Http\Index\V1\Models\Activity\MarketSourceModel;
use App\Utils\ToolsUtil;
use Illuminate\Http\Request;

class ManagerSignInController extends ManagerBaseController
{
    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function create(Request $request)
    {
        $params = $this->validate($request, [
            'title'        => 'required|string|max:255',
            'describe'     => 'string|max:500',
            'startTime'    => 'date',
            'endTime'      => 'date',
            'sourceCode'   => 'string',
            'prizeId'      => 'int',
            // 规则参数
            'periodTime'   => 'required|int',
            'periodType'   => 'int|in:1,2',
            'prizeType'    => 'required|int|in:1,2,3,4',
            'isRepairSign' => 'int|in:1,2',
            'rule'         => 'required|string',
        ]);

        $result = (new MarketSignInActivityModel())->createActivity(ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }
        return $this->response([], '添加签到活动失败', 500);
    }

    /**
     * 编辑来源
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function save(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'name'     => 'required|string|max:50',
            'code'     => 'required|string|max:50',
            'actuator' => 'required|string|max:100',
            'describe' => 'string|max:255',
            'status'   => 'int|in:1,2'
        ]);
        $result = (new MarketSourceModel())->updateData([['id', $id]], $params);
        if ($result) {
            return $this->response();
        }
        return $this->response([], '添加活动来源失败', 500);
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
            'code'   => 'int|in:1,2,3,4',
            'status' => 'int|in:1,2'
        ]);
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('page_size', 10);

        $request->get('name') && $where['name'] = $params['name'];
        $request->get('code') && $where['code'] = $params['code'];
        $request->get('status') && $where['status'] = $params['status'];

        $model  = new MarketSourceModel();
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
        return $this->response((new MarketSourceModel())->first(['id' => $id]));
    }
}
