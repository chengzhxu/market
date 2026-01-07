<?php

namespace App\Http\Index\V1\Controllers\H5Editor;

use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Models\H5\MarketH5Image;
use App\Http\Index\V1\Models\H5\MarketH5ImageCategory;
use Illuminate\Http\Request;

class ImageController extends BaseController
{
    /**
     * 获取图床分类
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getCategory()
    {
        $data = (new MarketH5ImageCategory())->getListAll(['status' => 1], ['id', 'name', 'title']);

        return $this->response($data ?? []);
    }

    /**
     * 获取图片
     * @return \App\Http\Base\Controllers\json
     * @throws \Exception
     */
    public function getImages()
    {
        $data = (new MarketH5Image())->getListAll([], ['url'])->toArray();

        if ($data) {
            $data = array_column($data, 'url');
        }

        return $this->response(['custom' => $data ?? []]);
    }

    /**
     * 保存图床
     * @param Request $request
     * @return \App\Http\Base\Controllers\json
     * @throws \Illuminate\Validation\ValidationException
     */
    public function saveImage(Request $request)
    {
        $params = $this->validate($request, [
//            'cid' => 'required|int',
            'url' => 'required|string',
        ]);

        (new MarketH5Image())->addData($params);

        return $this->response();
    }
}
