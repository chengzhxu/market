<?php
/**
 * This is not a free software, can not be copied and/or distributed.
 * @copyright   翎医信息科技（上海）有限公司 ( http://www.doctopia.com.cn/)
 * @filename：  CreditsService.php
 * @author：    Clien <clien.chen@doctopia.com.cn>
 * @datetime：  2021/7/3 19:01
 * @license    http://www.doctopia.com.cn/
 * @since      Version 1.0.0
 */

namespace App\Http\Index\V1\Services\SFE;

use App\Http\Index\V1\Models\SFE\CreditsModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;

class CreditsService
{
    public function getMyCredits(array $params, $getList = FALSE)
    {
        $userInfo = (new UsersModel())->findUser(['account_id' => $params['accountId'], 'is_lock' => 0]);

        if (empty($userInfo)) {
            return ['data' => [], 'code' => 71001, 'msg' => '用户不存在或已关闭'];
        }

        $xfParams = [
            'account_id' => $userInfo->account_id,
            'mchid'      => $userInfo->role,
        ];

        if ($getList) {
            $xfParams['page'] = $params['page'];
            $xfParams['size'] = $params['pageSize'];

            $credits = (new YlyxuefenService())->queryXuefenList($xfParams);
        } else {
            $credits = (new YlyxuefenService())->queryTotalXuefen($xfParams);
        }

        if ($credits['code'] != 200) {
            return ['data' => [], 'code' => 71003, 'msg' => '查询失败'];
        }

        return ['data' => $credits['data'], 'code' => 200, 'msg' => 'success'];
    }


    /**
     * 获取商品佣金积分配置
     * @param int $itemId
     *
     * @return array
     */
    public function getCreditsByItem($itemId = 0)
    {
        if ( !$itemId) {
            return [];
        }

        return (new CreditsModel())->getCreditsByItem($itemId);
    }

    /**
     * 新增商品佣金积分配置
     * @param int $params
     *
     * @return array
     */
    public function addItemCredits($params = [])
    {
        if ( !$params || !$params['itemId'] || !$params['scoreArr']) {
            return ['code' => 310020, 'msg' => '参数传入失败'];
        }

        DB::beginTransaction();
        try {
            $creditsModel = new CreditsModel();
            $data         = [];

            foreach ($params['scoreArr'] as $row) {
                if ( !isset($row['type']) || !isset($row['roleId']) || !isset($row['score']) || !isset($row['percent'])) {
                    return ['code' => 310021, 'msg' => '角色积分格式错误'];
                } else {
                    $data[] = [
                        'item_id' => $params['itemId'],
                        'type'    => $row['type'],
                        'role_id' => $row['roleId'],
                        'score'   => $row['score'],
                        'percent' => $row['percent']
                    ];
                }
            }

            if ( !$data) {
                return ['code' => 310022, 'msg' => '积分配置信息解析失败'];
            }

            // 删除旧的配置信息
            $creditsModel->delCredit(['item_id' => $params['itemId']]);

            if ( !$creditsModel->addCredits($data)) {
                return ['code' => 310022, 'msg' => '积分配置信息添加失败'];
            }

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }

    /**
     * 获取佣金配置列表
     * @param array $params
     *
     * @return array
     */
    public function getCreditsList($params = [])
    {
        $result = [];

        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $counts     = (new CreditsModel())->getCreditsCounts([]);
        $creditsArr = (new CreditsModel())->getCreditsList([], $page, $pageSize);

        foreach ($creditsArr as $credit) {
            $scoreArr = [
                'roleId'    => $credit->roleId,
                'type'      => $credit->type,
                'score'     => $credit->score,
                'percent'   => $credit->percent,
                'roleTitle' => $credit->roleTitle,
            ];

            if ( !isset($result[$credit->itemId])) {
                $result[$credit->itemId] = [
                    'itemId'   => $credit->itemId,
                    'scoreArr' => [$scoreArr]
                ];
            } else {
                $result[$credit->itemId]['scoreArr'][] = $scoreArr;
            }
        }

        return [
            'list'      => array_values($result),
            'page'      => $page,
            'pageSize'  => $pageSize,
            'total'     => $counts,
            'totalPage' => ceil($counts / $pageSize)
        ];
    }
}