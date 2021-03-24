<?php
/**
 * User: Sean
 * Date: 2020/9/15
 * Time: 14:10
 */

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Index\V1\Models\Market\MallBannerModel;
use App\Http\Index\V1\Models\Market\MallTagModel;
use App\Http\Index\V1\Models\Market\MallTagCategoryModel;
use App\Utils\ToolsUtil;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use App\Http\Index\V1\Services\YouZanService;

class MallController extends ManagerBaseController
{
    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function tagSearch(Request $request)
    {
        $params = $this->validate($request, [
            'tagId'      => 'int',
            'name'       => 'string|max:255',
            'status'     => 'int|in:1,2',
            'categoryId' => 'int'
        ]);

        $params['page']     = $request->get('page', 1);
        $params['pageSize'] = $request->get('page_size', 10);

        $service = new MarketingAssistantService();
        $data    = $service->getTagItems($params);

        return $this->response($data);
    }

    /**
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function tagDetail(int $id)
    {
        return $this->response((new MallTagModel())->first(['id' => $id]));
    }

    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function tagCreate(Request $request)
    {
        $params = $this->validate($request, [
            'tagId'      => 'required|int',
            'categoryId' => 'required|int',
            'name'       => 'string|max:50',
            'status'     => 'int|in:1,2,3',
            'sort'       => 'int',
        ]);
        $result = (new MallTagModel())->addData(ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }

        return $this->response($params, '添加失败', 500);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function tagSave(Request $request, int $id)
    {
        $params              = $this->validate($request, [
            'tagId'      => 'required|int',
            'categoryId' => 'required|int',
            'name'       => 'string|max:50',
            'status'     => 'int|in:1,2',
            'sort'       => 'int',
        ]);
        $data                = ToolsUtil::unCamelize($params);
        $data['update_time'] = date("Y-m-d H:i:s");
        $result              = (new MallTagModel())->updateData([['id', $id]], $data);

        if ($result) {
            return $this->response();
        }

        return $this->response([], '保存失败', 500);
    }

    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     * @throws \Exception
     */
    public function bannerSearch(Request $request)
    {
        $params   = $this->validate($request, [
            'bannerId' => 'int',
            'name'     => 'string|max:100',
            'status'   => 'int|in:1,2'
        ]);
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('page_size', 10);

        $request->get('bannerId') && $where['banner_id'] = $params['bannerId'];
        $request->get('name') && $where['name'] = $params['name'];
        $request->get('status') && $where['status'] = $params['status'];

        $model  = new MallBannerModel();
        $result = $model->search($where, ['offset' => $page, 'limit' => $pageSize], 'sort');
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
    public function bannerDetail(int $id)
    {
        return $this->response((new MallBannerModel())->first(['id' => $id]));
    }

    /**
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function bannerCreate(Request $request)
    {
        $params = $this->validate($request, [
            'bannerId' => 'required|int',
            'name'     => 'required|string|max:100',
            'src'      => 'string|max:255',
            'target'   => 'string|max:255',
            'keyword'  => 'string|max:255',
            'status'   => 'int|in:1,2',
            'sort'     => 'int',
        ]);

        $result = (new MallBannerModel())->addData(ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }

        return $this->response($params, '添加失败', 500);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function bannerSave(Request $request, int $id)
    {
        $params = $this->validate($request, [
            'bannerId' => 'int',
            'name'     => 'string|max:100',
            'src'      => 'string|max:255',
            'target'   => 'string|max:255',
            'keyword'  => 'string|max:255',
            'status'   => 'int|in:1,2',
            'sort'     => 'int',
        ]);
        $result = (new MallBannerModel())->updateData([['id', $id]], ToolsUtil::unCamelize($params));
        if ($result) {
            return $this->response();
        }

        return $this->response([], '保存失败', 500);
    }

    /**
     * 对外查询接口
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function getTags(Request $request)
    {
        $params   = $this->validate($request, [
            'tagId'  => 'int',
            'name'   => 'string|max:255',
            'status' => 'int|in:1,2'
        ]);
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('page_size', 10);

        $request->get('tagId') && $where['tag_id'] = $params['tagId'];
        $request->get('name') && $where['name'] = $params['name'];
        $request->get('status') && $where['status'] = $params['status'];

        $model  = new MallTagModel();
        $result = $model->search($where, ['offset' => $page, 'limit' => $pageSize], 'sort');
        $total  = $model->count();

        return $this->response([
            'list'     => $result,
            'page'     => $page,
            'count'    => $total,
            'pageSize' => $pageSize,
        ]);
    }

    /**
     * 获取分类列表
     *
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     */
    public function getTagsCategory(Request $request)
    {
        $params = $this->validate($request, [
            'title'    => 'string|max:255',
            'is_all'   => 'string|int',
            'status'   => 'int',
            'page'     => 'int',
            'pageSize' => 'int',
        ]);

        $model = new MallTagCategoryModel();
        $data  = $model->getItems($params);

        return $this->response($data);
    }


    /**
     * 添加标签分类
     * @param Request $request
     * @return \App\Http\Base\Controllers\json|\Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function storeCategory(Request $request)
    {
        $params = $this->validate($request, [
            'title'  => 'required|max:50',
            'status' => 'int|in:1,2,3',
            'sort'   => 'required|int',
        ]);
        $result = (new MallTagCategoryModel())->addData(ToolsUtil::unCamelize($params));

        if ($result) {
            return $this->response();
        }

        return $this->response($params, '添加失败', 500);
    }

    /**
     * 修改标签分类
     */
    public function updateCategory(Request $request)
    {
        $params = $this->validate($request, [
            'title'  => 'required|max:50',
            'status' => 'required|int|in:1,2,3',
            'sort'   => 'required|int',
            'id'     => 'required|int',
        ]);

        $data = [
            'title'       => $params['title'],
            'status'      => $params['status'],
            'sort'        => $params['sort'],
            'update_time' => date("Y-m-d H:i:s"),
        ];

        $result = (new MallTagCategoryModel())->updateData([['id', $params['id']]], $data);
        if ($result) {
            return $this->response();
        }

        return $this->response([], '保存失败', 500);
    }

    /**
     * 获取有赞在售商品
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getYZgoods(Request $request)
    {
        $params   = $request->input();
        $page     = !empty($params['page']) ? $params['page'] : 1;
        $pageSize = !empty($params['pageSize']) ? $params['pageSize'] : 10;

        $filter['page_no']   = $page;
        $filter['page_size'] = $pageSize;

        if ( !empty($params['title'])) {
            $filter['q'] = trim($params['title']);
        }

        $data = (new YouZanService())->getYouzanGoodsList($filter);

        $res = [
            'list'     => $data['items'],
            'count'    => $data['count'],
            'page'     => $page,
            'pageSize' => $pageSize,
        ];

        return $this->camelResponse($res);
    }

    /**
     * 添加商品分组
     */
    public function storeCLWO(Request $request)
    {
        $valida = $this->validateCheck($params = $request->json()->all(),
            [
                'itemId' => 'int|required',
                'type'   => 'required',
                'title'  => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        (new MarketingAssistantService())->createGoodsGroup($params);

        return $this->camelResponse();
    }


    /**
     * 修改商品分组
     */
    public function updateCLWO(Request $request)
    {
        $params = $this->validate($request, [
            'id'       => 'required|int',
            'type'     => 'string',
            'isDelete' => 'int'
        ]);

        $data = (new MarketingAssistantService())->saveGoodsGroup($params);

        return $this->camelResponse($data);
    }

    /**
     * 获取商品分组列表
     */
    public function CLWOItems(Request $request)
    {
        $params = $request->input();
        $data   = (new MarketingAssistantService())->getGoodsGroupItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 获取商品分组详情
     */
    public function CLWOItem(Request $request)
    {
        $params = $this->validate($request, [
            'id' => 'required|int'
        ]);

        $data = (new MarketingAssistantService())->getGoodsGroupItem($params['id']);

        return $this->camelResponse($data);
    }

    /**
     * 查询优惠券/码活动列表
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \Illuminate\Validation\ValidationException
     */
    public function getCouponList(Request $request)
    {
        $params = $this->validate($request, [
            'page_no'    => 'int|min:1',
            'page_size'  => 'int|min:1,max:100',
            'group_type' => '',
            'status'     => '',
        ]);

        $data = (new YouZanService())->getCouponList($params);

        return $this->camelResponse($data);
    }


}
