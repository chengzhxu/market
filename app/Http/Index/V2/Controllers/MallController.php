<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  MallController.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/1/11 19:05
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V2\Controllers;

use App\Http\Index\V1\Services\Market\MarketingAssistantService;
use Illuminate\Http\Request;
use App\Http\Base\Controllers\BaseController;
use App\Http\Index\V1\Services\SFE\CreditsService;

class MallController extends BaseController
{
    public function getTags(Request $request)
    {
        $params = $this->validate($request, [
            'tagId'  => 'int',
            'name'   => 'string|max:255',
            'status' => 'int|in:1,2'
        ]);

        $where           = [];
        $where['status'] = !empty($params['status']) ? $params['status'] : 1;
        $user            = $request->ylyAuthUser;
        $data            = (new MarketingAssistantService())->getMalltags($where, $user);

        return $this->camelResponse($data);
    }


    public function fxGooosList(Request $request)
    {
        $user = $request->ylyAuthUser;

        $params   = $request->input();
        $page     = !empty($params['page']) ? intval($params['page']) : 1;
        $pageSize = !empty($params['pageSize']) ? intval($params['pageSize']) : 10;

        $filter = [
            'current' => $page,
            'size'    => $pageSize,
        ];

        !empty($params['title']) && $filter['title'] = trim($params['title']);

        if (isset($params['tagId'])) {
            if ($params['tagId'] > 0) {
                $filter['itemTagsInfo'] = intval($params['tagId']);
            } else if ($params['tagId'] == '00000' && !empty($user['accountId'])) {
                $recommendGoods = (new MarketingAssistantService())->getMyRecommend(['accountId' => $user['accountId']]);
                !empty($recommendGoods) && $filter['itemIdList'] = $recommendGoods;
            }
        }

        $list = (new MarketingAssistantService())->getFenxiaoGoos($filter, $user);

        $result = [
            'page'     => $page,
            'pageSize' => $pageSize,
            'list'     => [],
            'total'    => 0
        ];

        $creditsService = new CreditsService();
        
        if ($list) {
            foreach ($list['records'] as &$v) {
                $v['score']    = $creditsService->getHcpCredits($v['itemId'], $v['price']);
                $v['hcpScore'] = $v['score'];
            }

            $result['list']  = $list['records'];
            $result['total'] = $list['total'];
        }

        return $this->camelResponse($result);
    }


    public function introduceGoodsLog(Request $request)
    {
        $valida = $this->validateCheck($params = $request->json()->all(),
            [
                'docAccountId' => 'int|required',
                'itemId'       => 'int|required',
                'source'       => 'required'
            ]
        );

        if ($valida !== TRUE) {
            return $this->camelResponse([], $valida, 63001);
        }

        (new MarketingAssistantService())->createRecommendLog($params);

        return $this->camelResponse([]);
    }

    /**
     * 二级分类接口升级
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getTagsList(Request $request)
    {
        $params = $this->validate($request, [
            'tagId'  => 'int',
            'name'   => 'string|max:255',
            'status' => 'int|in:1,2'
        ]);

        $where           = [];
        $where['status'] = !empty($params['status']) ? $params['status'] : 1;
        $user            = $request->ylyAuthUser;
        $data            = (new MarketingAssistantService())->getMalltagsV2($where, $user);

        return $this->camelResponse($data);
    }

}