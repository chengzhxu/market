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
            'sourceCode'   => 'required|string',
            'prizeId'      => 'int',
            // 规则参数
            'periodTime'   => 'required|int',
            'periodType'   => 'int|in:1,2',
            'prizeType'    => 'required|int|in:1,2,3,4',
            'isRepairSign' => 'int|in:1,2',
            'rule'         => 'required|string',
        ]);

        $result = (new MarketSignInActivityModel())->createActivity(ToolsUtil::unCamelize($params));
        if ($result['code'] != 200) {
            return $this->response([], $result['msg'], $result['code']);
        }
        return $this->response($result['data']);
    }

    /**
     * 编辑签到活动
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function save(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'title'        => 'string|max:255',
            'describe'     => 'string|max:500',
            'startTime'    => 'date',
            'endTime'      => 'date',
            'sourceCode'   => 'string',
            'prizeId'      => 'int',
            // 规则参数
            'periodTime'   => 'int',
            'periodType'   => 'int|in:1,2',
            'prizeType'    => 'int|in:1,2,3,4',
            'isRepairSign' => 'int|in:1,2',
            'rule'         => 'string',
        ]);
        $result = (new MarketSignInActivityModel())->updateActivity($id, ToolsUtil::unCamelize($params));
        if ($result['code'] != 200) {
            return $this->response([], $result['msg'], $result['code']);
        }
        return $this->response();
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
            'title'      => 'string|max:255',
            'sourceCode' => 'int|in:1,2,3,4',
            'status'     => 'int|in:1,2',
            'page'       => 'int',
            'pageSize'   => 'int',
        ]);
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('pageSize', 10);

        $request->get('title') && $where[] = ['title', 'like', '%' . $params['title'] . '%'];
        $request->get('sourceCode') && $where[] = ['source_code', '=', $params['sourceCode']];
        $request->get('status') && $where[] = ['status', '=', $params['status']];

        $model  = new MarketSignInActivityModel();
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
        return $this->response((new MarketSignInActivityModel())->first(['id' => $id]));
    }
}
