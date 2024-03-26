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
use App\Http\Index\V1\Models\SFE\RoleCategoryCreditsModel;
use App\Http\Index\V1\Models\SFE\RoleModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Index\V1\Models\SFE\UsersModel;
use App\Http\Index\V1\Models\SFE\ReportsModel;
use App\Http\Index\V1\Services\Asset\YlyxuefenService;
use App\Http\Index\V1\Services\Common\MiddleService;

class CreditsService
{
    public function getMyCredits(array $params)
    {
        $userInfo = (new UsersModel())->findUser(['user.account_id' => $params['accountId'], 'user.is_enable' => 1]);

        if (empty($userInfo)) return ['data' => [], 'code' => 71001, 'msg' => '用户不存在或已关闭'];

        $xfParams = [
            'account_id' => $userInfo->accountId,
            'mchid'      => $userInfo->roleJifenKey,
        ];

        $credits = (new YlyxuefenService())->queryTotalXuefen($xfParams);

        if ($credits['code'] != 200) {
            return ['data' => ['totalScore' => 0], 'code' => 71003, 'msg' => '查询失败'];
        }

        return ['data' => $credits['data'], 'code' => 200, 'msg' => 'success'];
    }

    /**
     * 佣金明细
     * @param array $params
     * @return array
     */
    public function getMyCreditsLog(array $params)
    {
        $params['page']     = !empty($params['page']) ? $params['page'] : 1;
        $params['pageSize'] = !empty($params['pageSize']) ? $params['pageSize'] : 10;
        $startTime          = !empty($params['startTime']) ? $params['startTime'] : NULL;
        $endTime            = !empty($params['endTime']) ? $params['endTime'] : NULL;

        $userInfo = (new UsersModel())->first(['id' => $params['userId'], 'is_enable' => 1]);

        if (empty($userInfo)) {
            return ['data' => [], 'code' => 71001, 'msg' => '用户不存在或已关闭'];
        }

        $filter = [
            ['log.user_id', '=', $userInfo->id],
            ['log.reward_res', '=', 2],
        ];
        if ($startTime) $filter[] = ['log.create_time', '>=', $startTime];
        if ($endTime) $filter[] = ['log.create_time', '<=', $endTime];

        !empty($params['type']) && $filter[] = ['type', '=', intval($params['type'])];

        [$count, $list] = (new ReportsModel())->getUserReports($filter, $params['page'], $params['pageSize']);
        foreach ($list as &$row) {
            $row->score = number_format($row->score, 2);
        }

        $result = [
            'page'     => $params['page'],
            'pageSize' => $params['pageSize'],
            'list'     => $list,
            'count'    => $count
        ];

        $middleServie = new MiddleService();

        if ( !empty($result['list'])) {

            foreach ($result['list'] as $k => &$v) {

                $v->hcpInfo = [];
                $hcp        = $middleServie->getMiddleUserByCache($v->hcpAccountId);

                if ( !empty($hcp)) {
                    $v->hcpInfo['realName'] = $hcp['realName'];
                    $v->hcpInfo['avatar']   = $hcp['avatar'];
                }
            }
        }

        return ['data' => $result, 'code' => 200, 'msg' => 'success'];
    }

    public function statistics($params)
    {
        if (empty($params['userId'])) {
            return [];
        }

        $startTime = !empty($params['startTime']) ? $params['startTime'] : NULL;
        $endTime   = !empty($params['endTime']) ? $params['endTime'] : NULL;

        return (new ReportsModel())->getStatistics($params['userId'], $startTime, $endTime);
    }


    /**
     * 获取商品佣金积分配置
     * @param int $itemId
     *
     * @return array
     */
    public function getCreditsByItem($itemId = 0)
    {
        if ( !$itemId) return [];

        $filter     = ['item_id' => $itemId, 'type' => 'sellGoods'];
        $creditsArr = json_decode(json_encode((new CreditsModel())->getCreditsByItem($filter)), TRUE);

        $roleCategoryArr = (new RoleCategoryCreditsModel())->getRoleCategoryCreditsByItem($itemId);

        $result                             = $this->tranceCreditsDetail($creditsArr);
        $result[$itemId]['roleCategoryArr'] = $roleCategoryArr;

        return $result[$itemId];
    }


    /**
     * 获取商品佣金积分配置
     * @param int $itemId
     * @param string $type
     *
     * @return array
     */
    public function getCreditsSetting($itemId = 0, $type = 'sellGoods')
    {
        if ( !$itemId) return [];

        $fields = ['c.role_id as roleId', 'c.type', 'c.score', 'c.percent', 'r.role_jifen_key as roleKey'];
        $filter = ['item_id' => $itemId, 'type' => $type];
        $result = (new CreditsModel())->getCreditsByItem($filter, $fields);

        return $result;
    }

    /**
     * 新增商品佣金积分配置
     * @params int $params
     *
     * @return array
     */
    public function addItemCredits($params = [])
    {
        if ( !$params || !$params['itemId'] || !$params['scoreArr']) return ['code' => 310020, 'msg' => '参数传入失败'];

        DB::beginTransaction();
        try {
            $creditsModel             = new CreditsModel();
            $roleCategoryCreditsModel = new RoleCategoryCreditsModel();
            $data                     = [];
            $roleArr                  = [];

            foreach ($params['scoreArr'] as $row) {
                if ( !isset($row['roleId']) || !intval($row['roleId']) || !isset($row['score']) || !isset($row['percent'])) {
                    return ['code' => 310021, 'msg' => '角色积分格式错误'];
                }
                if (in_array($row['roleId'], $roleArr)) return ['code' => 310021, 'msg' => '角色设置重复'];

                $data[]    = [
                    'item_id'    => $params['itemId'],
                    'title'      => $params['title'],
                    'thumb_img'  => $params['thumbImg'] ?? '',
                    'detail_url' => $params['detailUrl'] ?? '',
                    'type'       => $params['type'],
                    'role_id'    => $row['roleId'],
                    'score'      => $row['score'],
                    'percent'    => $row['percent']
                ];
                $roleArr[] = $row['roleId'];
            }

            $roleCategoryData = [];
            $roleCategoryArr  = isset($params['roleCategoryArr']) ? $params['roleCategoryArr'] : [];
            foreach ($roleCategoryArr as $row) {
                if ( !isset($row['roleCategory']) || !$row['roleCategory'] || !isset($row['score']) || !isset($row['percent'])) {
                    return ['code' => 310025, 'msg' => '角色分类积分格式错误'];
                }

                $roleCategoryData[] = [
                    'item_id'       => $params['itemId'],
                    'role_category' => $row['roleCategory'],
                    'score'         => $row['score'],
                    'percent'       => $row['percent']
                ];
            }

            if ( !$data) return ['code' => 310022, 'msg' => '积分配置信息解析失败'];

            $delWhere = ['item_id' => $params['itemId']];

            // 删除旧的配置信息
            $creditsModel->delCredit($delWhere);

            if ( !$creditsModel->addCredits($data)) return ['code' => 310022, 'msg' => '积分配置信息添加失败'];

            //删除旧的角色分类配置信息
            $roleCategoryCreditsModel->delRoleCategoryCredits($delWhere);

            if ($roleCategoryData && !$roleCategoryCreditsModel->addRoleCategoryCredits($roleCategoryData)) {
                return ['code' => 310023, 'msg' => '角色分类积分配置信息添加失败'];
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
        $page     = isset($params['page']) ? $params['page'] : 1;
        $pageSize = isset($params['pageSize']) ? $params['pageSize'] : 10;

        $where = [];

        if ( !empty($params['itemId'])) {
            $where[] = ['c.item_id', 'like', '%' . $params['itemId'] . '%'];
        }

        if ( !empty($params['title'])) {
            $where[] = ['c.title', 'like', '%' . $params['title'] . '%'];
        }

        $where[] = ['c.type', '=', empty($params['type']) ? 'sellGoods' : $params['type']];

        $creditsModel = new CreditsModel();

        [$creditsItemArr, $counts] = json_decode(json_encode($creditsModel->getCreditsItemList($where, $page, $pageSize)), TRUE);

        return [
            'list'     => $creditsItemArr,
            'page'     => $page,
            'pageSize' => $pageSize,
            'count'    => $counts,
        ];
    }

    private function tranceCreditsDetail($creditsArr = [], $roleCategoryCreditsRes = [])
    {
        $result = [];

        foreach ($creditsArr as $credit) {
            $roleCategoryCreditsArr = [];
            if (isset($roleCategoryCreditsRes[$credit['itemId']])) {
                $roleCategoryCreditsArr = $roleCategoryCreditsRes[$credit['itemId']];
            }

            if ( !isset($result[$credit['itemId']])) {
                $result[$credit['itemId']] = [
                    'itemId'    => $credit['itemId'],
                    'type'      => $credit['type'],
                    'title'     => $credit['title'],
                    'thumbImg'  => $credit['thumbImg'],
                    'detailUrl' => $credit['detailUrl'] ?? '',
                    'scoreArr'  => [$credit]
                ];
            } else {
                $result[$credit['itemId']]['scoreArr'][] = $credit;
            }

            $result[$credit['itemId']]['roleCategoryArr'] = $roleCategoryCreditsArr;
        }

        return $result;
    }


    public function getHcpCredits($itemId, $price = 0, $num = 1)
    {
        $item  = (new CreditsModel())->first(['item_id' => $itemId, 'role_id' => 1], ['score', 'percent']);
        $score = 0;

        if (empty($item)) {
            return $score;
        }

        if ($item->score > 0) {
            $score = $item->score * $num;
        } else if ($item->percent > 0) {
            $score = intval($item->percent / 100 * $price);
        }

        return $score;
    }


    /**
     * 删除商品佣金配置
     */
    public function delCreditsItem(int $itemId)
    {
        if ( !$itemId) return ['code' => 410001, 'msg' => '对象ID传入失败'];

        DB::beginTransaction();
        try {
            $delWhere = ['item_id' => $itemId];

            (new CreditsModel())->delCredit($delWhere);   //删除积分配置
            (new RoleCategoryCreditsModel())->delRoleCategoryCredits($delWhere);  //删除角色配置

            DB::commit();
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            DB::rollBack();

            return ['code' => $e->getCode(), 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => ''];
    }
}
