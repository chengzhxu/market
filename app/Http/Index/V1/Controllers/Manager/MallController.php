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
        $where    = [];
        $page     = $request->get('page', 1);
        $pageSize = $request->get('page_size', 10);

        $request->get('tagId') && $where['tag_id'] = $params['tagId'];
        $request->get('name') && $where['name'] = $params['name'];
        $request->get('status') && $where['status'] = $params['status'];
        $request->get('categoryId') && $where['category_id'] = $params['categoryId'];

        $model  = new MallTagModel();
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
        $total  = $model->count($where);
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
        $params   = $this->validate($request, [
            'title'   => 'string|max:255',
            'is_all'   => 'string|int',
            'status'=>'int'
        ]);

        $model = new MallTagCategoryModel();
        $data = $model->getItems($params);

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
            'title'   => 'required|max:50',
            'status' =>  'int|in:1,2,3',
            'sort'   =>  'required|int',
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
            'title'   => 'required|max:50',
            'status' =>  'required|int|in:1,2,3',
            'sort'   =>  'required|int',
            'id'     =>  'required|int',
        ]);

        $data = [
            'title'  => $params['title'],
            'status' => $params['status'],
            'sort'   => $params['sort'],
            'update_time'   => date("Y-m-d H:i:s"),
        ];

        $result = (new MallTagCategoryModel())->updateData([['id', $params['id']]], $data);
        if ($result) {
            return $this->response();
        }
        return $this->response([], '保存失败', 500);
    }
}
