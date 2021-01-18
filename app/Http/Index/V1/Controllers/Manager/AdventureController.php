<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  AdventureController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/14 18:43
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Controllers\Manager;

use App\Http\Base\Controllers\BaseController;
use Illuminate\Http\Request;
use App\Http\Index\V1\Services\Activity\AdventureService;

class AdventureController extends BaseController
{
    private $request;
    private $adventureService;

    public function __construct(Request $Request, AdventureService $adventureService)
    {
        $this->request          = $Request;
        $this->adventureService = $adventureService;
    }

    /**
     * 活动列表
     * @return \App\Http\Base\Controllers\json
     */
    public function activityItems()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->getItems($params);

        return $this->response($data);
    }

    /**
     * 活动详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->item($params['adventure_id']);

        return $this->response($data);
    }

    /**
     * 添加活动
     * @return \App\Http\Base\Controllers\json
     */
    public function storeActivity()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'title,description,type,start_time,end_time,rules_text,status,asset_expend_type,asset_expend'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->addActivity($params);

        return $this->response($data);
    }

    /**
     * 修改活动
     * @return \App\Http\Base\Controllers\json
     */
    public function updateActivity($id)
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            'title,description,type,start_time,end_time,rules_text,status,asset_expend_type,asset_expend'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        if ( !$this->adventureService->item($id)) {
            return $this->response([], '活动不存在', 64001);
        }

        $params['adventure_id'] = $id;
        $this->adventureService->saveActivity($params);

        return $this->response();
    }

    /**
     * 活动奖品列表
     * @return \App\Http\Base\Controllers\json
     */
    public function activityGoodsItems()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->activityGoodsItems($params);

        return $this->response($data);
    }

    /**
     * 活动奖品详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityGoodsInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'goods_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->activityGoodsItem($params['goods_id']);

        return $this->response($data);
    }

    /**
     * 添加活动奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function storeActivityGoods()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'adventure_id'   => 'int|required',
                'store_goods_id' => 'int|required',
                'status'         => 'int|required',
                'sort'           => 'int|required',
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->addActivityGoods($params);

        return $this->response($data);
    }


    /**
     * 修改活动奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function updateActivityGoods($id)
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            [
                'store_goods_id' => 'int|required',
                'status'         => 'int|required',
                'sort'           => 'int|required',
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['id'] = $id;
        $data         = $this->adventureService->updateActivityGoods($params);

        return $this->response($data);
    }

    /**
     * 奖品池列表
     * @return \App\Http\Base\Controllers\json
     */
    public function goodsItems()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->storeGoodsItems($params);

        return $this->response($data);
    }

    /**
     * 奖品详情
     * @return \App\Http\Base\Controllers\json
     */
    public function goodsInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'store_goods_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->storeGoodsItem($params['store_goods_id']);

        return $this->response($data);
    }

    /**
     * 添加奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function storeGoods()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['title'      => 'required',
             'type'       => 'int|required',
             'source_num' => 'int|required',
             'pic_url'    => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $this->adventureService->addStoreGoods($params);

        return $this->response();
    }

    /**
     * 修改奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function updateGoods($id)
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['title'      => 'required',
             'type'       => 'int|required',
             'source_num' => 'int|required',
             'pic_url'    => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['id'] = $id;
        $this->adventureService->updateStoreGoods($params);

        return $this->response();
    }


    /**
     * 优惠券列表
     * @return \App\Http\Base\Controllers\json
     */
    public function couponItems()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->couponItems($params);

        return $this->response($data);
    }

    /**
     * 优惠券详情
     * @return \App\Http\Base\Controllers\json
     */
    public function couponInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'coupon_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $data = $this->adventureService->couponItem($params['coupon_id']);

        return $this->response($data);
    }

    /**
     * 添加优惠券
     * @return \App\Http\Base\Controllers\json
     */
    public function storeCoupon()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['batch_number' => 'required',
             'code'         => 'required',
             'status'       => 'int|required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $this->adventureService->addCoupon($params);

        return $this->response();
    }

    /**
     * 修改优惠券
     * @return \App\Http\Base\Controllers\json
     */
    public function updateCoupon($id)
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['batch_number' => 'required',
             'code'         => 'required',
             'status'       => 'int|required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        $params['id'] = $id;
        $this->adventureService->updateCoupon($params);

        return $this->response();
    }


    /**
     * 抽奖记录
     * @return \App\Http\Base\Controllers\json
     */
    public function adventrueLog()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventure_id'
        );

        if ($valida !== TRUE) {
            return $this->response([], $valida, 63001);
        }

        return $this->response();
    }
}