<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:27
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Index\V1\Models\Activity\MarketPrizesModel;
use App\Http\Index\V1\Services\Activity\PrizeService;
use App\Utils\ToolsUtil;
use Illuminate\Http\Request;

class ManagerPrizeController extends ManagerBaseController
{
    /**
     * 添加奖品
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function create(Request $request)
    {
        $params = $this->validate($request, [
            'title'     => 'required|string|max:255',
            'describe'  => 'string|max:255',
            'brand'     => 'string|max:100',
            'brandLogo' => 'string|max:255',
            'picUrl'    => 'string|max:255',
            'detailUrl' => 'string|max:255',
            'content'   => 'string',
            'goodsId'   => 'int',
            'couponid'  => 'string',
            'num'       => 'required|int|min:1',
            'sort'      => 'int',
            'type'      => 'int|in:1,2,3,4'
        ]);

        $result = (new PrizeService())->createPrize(ToolsUtil::unCamelize($params));
        return $this->response($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 编辑奖品
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function save(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'title'     => 'string|max:255',
            'describe'  => 'string|max:255',
            'brand'     => 'string|max:100',
            'brandLogo' => 'string|max:255',
            'picUrl'    => 'string|max:255',
            'detailUrl' => 'string|max:255',
            'content'   => 'string',
            'goodsId'   => 'int',
            'couponid'  => 'string',
            'num'       => 'int|min:1',
            'sort'      => 'int',
            'type'      => 'int|in:1,2,3,4',
            'status'    => 'int|in:1,2'
        ]);
        if(empty($params)){
            return $this->response([], '', 200);
        }

        $result = (new PrizeService())->editPrize($id, ToolsUtil::unCamelize($params));
        return $this->response($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 奖品列表
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function search(Request $request)
    {
        $params   = $this->validate($request, [
            'title'    => 'string|max:255',
            'type'     => 'int|in:1,2,3,4',
            'status'   => 'int|in:1,2',
            'page'     => 'int',
            'pageSize' => 'int',
        ]);
        $where    = [];
        $page     = $request->post('page', 1);
        $pageSize = $request->post('pageSize', 10);

        $request->post('title') && $where[] = ['title', 'like', '%' . $params['title'] . '%'];
        $request->post('type') && $where[] = ['type', '=', $params['type']];
        $request->post('status') && $where[] = ['status', '=', $params['status']];

        $marketModel = new MarketPrizesModel();
        $result      = $marketModel->search($where, ['offset' => $page, 'limit' => $pageSize], 'sort');
        $total       = $marketModel->count($where);
        return $this->response([
            'list' => $result,
            'page' => [
                'page'  => $page,
                'total' => $total,
            ],
        ]);
    }

    /**
     * 奖品详情
     * @param int $id
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function detail(int $id)
    {
        return $this->response((new MarketPrizesModel())->first(['id' => $id]));
    }

    /**
     * 库存变更
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function stockChange(Request $request)
    {
        $params     = $this->validate($request, [
            'id'        => 'required|int',
            'source'    => 'required|string',
            'unique_id' => 'required|string|max:32',
            'num'       => 'required|int|min:1',
            'type'      => 'required|int|in:1,2',
            'remark'    => 'string',
            'operator'  => 'string',
        ]);
        $id         = $params['id'];
        $num        = $params['num'];
        $recordData = [
            'unique_id' => $params['unique_id'],
            'source'    => $params['source'],
            'remark'    => $params['remark'] ?? null,
            'operator'  => $params['operator'] ?? null,
        ];

        $result = (new PrizeService())->stockChange($id, $num, $recordData, $params['type']);
        return $this->response($result['data'], $result['msg'], $result['code']);
    }
}
