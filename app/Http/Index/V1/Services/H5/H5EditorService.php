<?php

namespace App\Http\Index\V1\Services\H5;

use App\Http\Index\V1\Models\H5\MarketH5Page;
use App\Http\Index\V1\Models\H5\MarketH5TplPage;

class H5EditorService
{
    /**
     * 获取H5页面
     * @param $where
     * @param array $columns
     * @return array|mixed
     * @throws \Exception
     */
    public function getH5Data($where, $columns = ['*'])
    {
        $result = (new MarketH5Page())->first($where, $columns);
        if ($result) {
            if (isset($result->pageConfig) && !empty($result->pageConfig)) {
                $result->pageConfig = json_decode($result->pageConfig, TRUE);
            }
            if (isset($result->tpl) && !empty($result->tpl)) {
                $result->tpl = json_decode($result->tpl, TRUE);
            }
        }

        return $result ?? [];
    }

    /**
     * 获取H5页面
     * @param $where
     * @param array $columns
     * @return array|mixed
     * @throws \Exception
     */
    public function getTplH5Data($where, $columns = ['*'])
    {
        $result = (new MarketH5TplPage())->first($where, $columns);

        if ($result) {
            if (isset($result->pageConfig) && !empty($result->pageConfig)) {
                $result->pageConfig = json_decode($result->pageConfig, TRUE);
            }
            if (isset($result->tpl) && !empty($result->tpl)) {
                $result->tpl = json_decode($result->tpl, TRUE);
            }
        }

        return $result ?? [];
    }

    /**
     * 获取我的H5列表
     * @param $where
     * @param array $columns
     * @return array
     * @throws \Exception
     */
    public function getH5ListAll($where, $columns = ['*'])
    {
        $list = [];
        $data = (new MarketH5Page())->getListAll($where, $columns);
        if ($data) {
            foreach ($data as $key => $value) {
                $pageConfig = json_decode($value->page_config, TRUE);
                $list[]     = [
                    't' => $value->tid,
                    'n' => $pageConfig['title'] ?? [],
                ];
            }
        }

        return $list;
    }

    /**
     * 获取我的H5列表
     * @param $params
     * @param array $columns
     * @return array
     * @throws \Exception
     */
    public function getH5List($params, $columns = ['*'])
    {
        $list  = [];
        $where = [];
        $model = new MarketH5Page();

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        if (isset($params['tid']) && !empty($params['tid'])) {
            $where['tid'] = $params['tid'];
        }

        $data = $model->search($where);
        if ($data) {
            foreach ($data as $key => $value) {
                $pageConfig = json_decode($value->page_config, TRUE);
                $list[]     = [
                    'tid'        => $value->tid,
                    'title'      => $pageConfig['title'] ?? [],
                    'createTime' => $value->create_time,
                ];
            }
        }

        return [
            'list'     => $list,
            'count'    => $model->count($where),
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }
}
