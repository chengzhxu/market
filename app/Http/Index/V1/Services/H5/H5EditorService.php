<?php

namespace App\Http\Index\V1\Services\H5;

use App\Http\Index\V1\Models\H5\MarketH5Page;
use App\Http\Index\V1\Models\H5\MarketH5TplPage;
use Illuminate\Support\Facades\Redis;

class H5EditorService
{
    /**
     * 获取读取数据的key
     * @param $tid
     * @return string
     */
    public function redisH5PageKey($tid)
    {
        return 'market:h5:page:' . $tid;
    }

    /**
     * 读取缓存数据
     * @param $tid
     * @return mixed
     */
    public function getRedisH5Page($tid)
    {
        if ( !Redis::exists($this->redisH5PageKey($tid))) {
            return [];
        }

        $result = Redis::get($this->redisH5PageKey($tid));

        return $result ? json_decode($result, TRUE) : [];
    }

    /**
     * 存储缓存key
     * @param $tid
     * @param $data
     * @param int $ttl
     * @return mixed
     */
    public function setRedisH5Page($tid, $data, $ttl = 3600)
    {
        return Redis::setex($this->redisH5PageKey($tid), $ttl, json_encode($data));
    }

    /**
     * 删除缓存key
     * @param $tid
     * @return mixed
     */
    public function delRedisH5Page($tid)
    {
        return Redis::del($this->redisH5PageKey($tid));
    }

    /**
     * 获取H5页面
     * @param $where
     * @param array $columns
     * @return array|mixed
     * @throws \Exception
     */
    public function getH5Data($where, $columns = ['*'])
    {
        $result = $this->getRedisH5Page($where['tid']);
        if (empty($result)) {
            $where['is_delete'] = 0;

            $result = (new MarketH5Page())->first($where, $columns);
            if ($result) {
                if (isset($result->pageConfig) && !empty($result->pageConfig)) {
                    $result->pageConfig = json_decode($result->pageConfig, TRUE);
                }
                if (isset($result->tpl) && !empty($result->tpl)) {
                    $result->tpl = json_decode($result->tpl, TRUE);
                }
            }
            $this->setRedisH5Page($where['tid'], $result);
        }

        return $result ?? [];
    }

    /**
     * 保存数据
     * @param $params
     * @return int
     * @throws \Exception
     */
    public function saveH5Data($params)
    {
        $model = new MarketH5Page();
        $data  = $model->first([
            'user_id' => $params['user_id'],
            'tid'     => $params['tid']
        ]);

        if ( !$data) {
            $result = $model->addData($params);
        } else {
            $result = $model->updateData([
                ['id', $data->id],
                ['is_delete', 0]
            ], $params);
        }

        // 清空缓存
        $this->delRedisH5Page($params['tid']);

        return $result;
    }

    /**
     * 获取H5模板页面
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
        $list               = [];
        $where['is_delete'] = 0;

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

        $where['is_delete'] = 0;
        $where['user_id']   = $params['user_id'];

        if (isset($params['tid']) && !empty($params['tid'])) {
            $where['tid'] = $params['tid'];
        }

        $data = $model->search($where, $page, '', $columns);
        if ($data) {
            foreach ($data as $key => $value) {
                $pageConfig = json_decode($value->page_config, TRUE);
                $list[]     = [
                    'id'         => $value->id,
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

    /**
     * 获取H5模板列表
     * @param $params
     * @param array $columns
     * @return array
     * @throws \Exception
     */
    public function getH5TplList($params, $columns = ['*'])
    {
        $where = [];
        $model = new MarketH5TplPage();

        $page     = isset($params['page']) ? intval($params['page']) : 1;
        $pageSize = isset($params['pageSize']) ? intval($params['pageSize']) : 10;

        $where['is_delete'] = 0;

        if (isset($params['cid']) && !empty($params['cid'])) {
            $where['cid'] = $params['cid'];
        }

        if (isset($params['name']) && !empty($params['name'])) {
            $where['name'] = $params['name'];
        }

        $data = $model->search($where, $page, '', $columns);

        return [
            'list'     => $data,
            'count'    => $model->count($where),
            'page'     => $page,
            'pageSize' => $pageSize,
        ];
    }
}
