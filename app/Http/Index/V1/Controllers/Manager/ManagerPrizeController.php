<?php
/**
 * User: Sean
 * Date: 2020/8/5
 * Time: 16:27
 */

namespace App\Http\Index\V1\Controllers\Manager;


use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;

class ManagerPrizeController extends BaseController
{
    /**
     * 添加奖品
     * @param Request $request
     * @throws \Illuminate\Validation\ValidationException
     */
    public function create(Request $request)
    {
        $params = $this->validate($request, [
            'title'      => 'required|string|max:255',
            'describe'   => 'string|max:255',
            'brand'      => 'string|max:100',
            'pic_url'    => 'string|max:255',
            'detail_url' => 'string|max:255',
            'goods_id'   => 'int',
            'num'        => 'int',
            'sort'       => 'int',
            'type'       => 'int|in:1,2,3,4'
        ]);
    }

    /**
     * 编辑奖品
     * @param Request $request
     * @throws \Illuminate\Validation\ValidationException
     */
    public function save(Request $request)
    {
        $params = $this->validate($request, [
            'title'      => 'required|string|max:255',
            'describe'   => 'string|max:255',
            'brand'      => 'string|max:100',
            'pic_url'    => 'string|max:255',
            'detail_url' => 'string|max:255',
            'goods_id'   => 'int',
            'num'        => 'int',
            'sort'       => 'int',
            'type'       => 'int|in:1,2,3,4',
            'status'     => 'int|in:1,2'
        ]);
    }

    /**
     * 奖品列表
     * @param Request $request
     * @throws \Illuminate\Validation\ValidationException
     */
    public function search(Request $request)
    {
        $params = $this->validate($request, [
            'title'     => 'required|string|max:255',
            'type'      => 'int|in:1,2,3,4',
            'status'    => 'int|in:1,2',
            'page'      => 'int',
            'page_size' => 'int',
            'total'     => 'int',
        ]);
    }

    /**
     * 奖品详情
     * @param Request $request
     * @param int $id
     */
    public function detail(Request $request, int $id)
    {

    }

    /**
     * 分发奖品
     * @param Request $request
     * @throws \Illuminate\Validation\ValidationException
     */
    public function distribute(Request $request)
    {
        $params = $this->validate($request, [
            'id'        => 'required|int',
            'source'    => 'required|string|in:sign_in',
            'unique_id' => 'required|string',
            'num'       => 'required|int|min:1',
            'remark'    => 'string',
            'operator'  => 'string',
        ]);
    }

    /**
     * 归还奖品
     * @param Request $request
     * @throws \Illuminate\Validation\ValidationException
     */
    public function returned(Request $request)
    {
        $params = $this->validate($request, [
            'id'        => 'required|int',
            'source'    => 'required|string|in:sign_in',
            'unique_id' => 'required|string',
            'num'       => 'required|int|min:1',
            'remark'    => 'string',
            'operator'  => 'string',
        ]);

    }
}
