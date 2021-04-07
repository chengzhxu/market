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
use App\Http\Index\V1\Models\Activity\AdventureMaterialModel;
use App\Utils\ToolsUtil;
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

        return $this->camelResponse($data);
    }

    /**
     * 活动详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->item($params['adventureId']);

        return $this->camelResponse($data);
    }

    /**
     * 添加活动
     * @return \App\Http\Base\Controllers\json
     */
    public function storeActivity()
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            'title,description,type,start_time,end_time,rules_text,status,asset_expend_type,asset_expend'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->addActivity($params);

        return $this->camelResponse($data);
    }

    /**
     * 修改活动
     * @return \App\Http\Base\Controllers\json
     */
    public function updateActivity($id)
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            'title,description,type,start_time,end_time,rules_text,status,asset_expend_type,asset_expend'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        if ( !$this->adventureService->item($id)) {
            return $this->camelResponse([], '活动不存在', 64001);
        }

        $params['adventure_id'] = $id;
        $this->adventureService->saveActivity($params);

        return $this->camelResponse();
    }

    /**
     * 活动奖品相关列表
     * @return \App\Http\Base\Controllers\json
     */
    public function activityGoodsItems()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->activityGoodsItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 活动奖品列表
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function activityGoodsList()
    {
        $params = $this->request->input();

        $data = $this->adventureService->activityGoodsList($params);

        return $this->camelResponse($data);
    }

    /**
     * 活动奖品详情
     * @return \App\Http\Base\Controllers\json
     */
    public function activityGoodsInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'goodsId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->activityGoodsItem($params['goodsId']);

        return $this->camelResponse($data);
    }

    /**
     * 添加活动奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function storeActivityGoods()
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            [
                'adventure_id'   => 'int|required',
                'store_goods_id' => 'int|required',
                'status'         => 'int|required',
                'sort'           => 'int|required',
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->addActivityGoods($params);

        return $this->camelResponse($data);
    }


    /**
     * 修改活动奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function updateActivityGoods($id)
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            [
                'store_goods_id' => 'int|required',
                'status'         => 'int|required',
                'sort'           => 'int|required',
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['id'] = $id;
        $data         = $this->adventureService->updateActivityGoods($params);

        return $this->camelResponse($data);
    }

    /**
     * 奖品池列表
     * @return \App\Http\Base\Controllers\json
     */
    public function goodsItems()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->storeGoodsItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 奖品详情
     * @return \App\Http\Base\Controllers\json
     */
    public function goodsInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'storeGoodsId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->storeGoodsItem($params['storeGoodsId']);

        if($data && $data['type'] === 'balance'){
            $data['source_num'] = $data['source_num'] / 100;
        }

        return $this->camelResponse($data);
    }

    /**
     * 添加奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function storeGoods()
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            ['title'      => 'required',
             'type'       => 'string|required',
             'source_num' => 'required',
             'pic_url'    => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $res = $this->adventureService->addStoreGoods($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }

    /**
     * 修改奖品
     * @return \App\Http\Base\Controllers\json
     */
    public function updateGoods($id)
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            ['title'      => 'required',
             'type'       => 'string|required',
             'source_num' => 'required',
             'pic_url'    => 'required',
             'detail_url' => '',
             'thum_url'   => ''
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['id'] = $id;
        $res = $this->adventureService->updateStoreGoods($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }


    /**
     * 优惠券列表
     * @return \App\Http\Base\Controllers\json
     */
    public function couponItems()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->couponItems($params);

        return $this->camelResponse($data);
    }

    /**
     * 优惠券详情
     * @return \App\Http\Base\Controllers\json
     */
    public function couponInfo()
    {
        $valida = $this->validateCheck($params = $this->request->input(),
            'couponId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $data = $this->adventureService->couponItem($params['couponId']);

        return $this->camelResponse($data);
    }

    /**
     * 添加优惠券
     * @return \App\Http\Base\Controllers\json
     */
    public function storeCoupon()
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            ['batch_number' => 'required',
             'code'         => 'string|required',
             'status'       => 'int|required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $this->adventureService->addCoupon($params);

        return $this->camelResponse();
    }

    /**
     * 修改优惠券
     * @return \App\Http\Base\Controllers\json
     */
    public function updateCoupon($id)
    {
        $params = ToolsUtil::unCamelize($this->request->json()->all());

        $valida = $this->validateCheck($params,
            ['batch_number' => 'required',
             'code'         => 'required',
             'status'       => 'int|required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $params['id'] = $id;
        $this->adventureService->updateCoupon($params);

        return $this->camelResponse();
    }

    /**
     * 抽奖记录
     * @return \App\Http\Base\Controllers\json
     */
    public function adventrueLog()
    {
        $params = $this->request->input();
        $data   = $this->adventureService->adventureLog($params);

        return $this->camelResponse($data);
    }

    /**
     * 素材列表
     * @return \Illuminate\Http\JsonResponse
     */
    public function materialList(){
        $valida = $this->validateCheck($params = $this->request->input(),
            'adventureId'
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        return $this->camelResponse((new AdventureMaterialModel())->list($params['adventureId']));
    }

    /**
     * 新增素材
     * @return \Illuminate\Http\JsonResponse
     */
    public function storeMaterial()
    {
        $params = $this->request->json()->all();

        foreach ($params as $key => $val) {
            if (!$val['adventure_id'] || !$val['key'] || !$val['content']) {
                return $this->camelResponse($val, '素材参数填写不完整', 63001);
            }
        }

        $result = $this->adventureService->storeMaterial($params);

        return $this->camelResponse($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 更新素材
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateMaterial()
    {
        $params = $this->request->json()->all();

        foreach ($params as $key => $val) {
            if (!$val['adventure_id'] || !$val['key'] || !$val['content']) {
                return $this->camelResponse($val, '素材参数填写不完整', 63001);
            }
        }

        $result = $this->adventureService->updateMaterial($params);

        return $this->camelResponse($result['data'], $result['msg'], $result['code']);
    }

    /**
     * 添加幸运名单
     */
    public function appointedLuckUser()
    {
        $valida = $this->validateCheck($params = $this->request->json()->all(),
            ['id' => 'int|required', 'goodsId' => 'int|required']
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        $res = $this->adventureService->addLuckUser($params);

        return $this->camelResponse($res['data'], $res['msg'], $res['code']);
    }
}
