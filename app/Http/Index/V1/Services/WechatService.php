<?php

namespace App\Http\Index\V1\Services;

use App\Http\Base\Services\BaseService;
use App\Http\Index\V1\Models\WechatTemplateModel;
use App\Http\Index\V1\Models\ConsumerModel;
use App\Http\Index\V1\Models\DoctorModel;
use App\Http\Index\V1\Models\UsercenterModel;
use App\Http\Index\V1\Models\NhcpbModel;
use App\Http\Index\V1\Services\Wechat\HandleTemplateService;
use App\Http\Index\V1\Services\Wechat\HandleTemplateParamService;
use App\Http\Index\V1\Models\MarketCampaignPushLogModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class WechatService extends BaseService
{
    public $wechats;

    private $push_msg_prefix = 'ylypush';

    public function __construct()
    {
        $this->wechats = [
            1 => [
                'wechat_app_id'    => config("app.wxAppId.doctor"),
                'wechat_origin_id' => config("app.wxAppId.doctorOrigin"),
                'origin_from'      => 'hcp',
                'origin_name'      => config("app.wxAppId.doctorOriginName")
            ],
            2 => [
                'wechat_app_id'    => config("app.wxAppId.consumer"),
                'wechat_origin_id' => config("app.wxAppId.consumerOrigin"),
                'origin_from'      => 'consumer',
                'origin_name'      => config("app.wxAppId.consumerOriginName")
            ]
        ];
    }

    public function handleEvent($param)
    {
        $eventsValue = ['subscribe' => 1, 'SCAN' => 3];
        if ( !isset($eventsValue[$param['event']])) {
            Log::info(['msg' => '不处理该类型事件', 'param' => $param]);

            return 'myself';
        }

        $scenePres = [];
        $sceneArr  = [];
        $prefix    = '';
        $sceneStr  = '';
        if ( !empty($param['eventKey'])) {
            $sceneArr = explode("_", $param['eventKey']);
            $prefix   = $scenePres[] = $sceneArr[0];
            $sceneStr = $param['eventKey'];
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $where               = [
            'msg_type'         => 'event',
            'wechat_origin_id' => $param['originId'],
            'wechat_event'     => $eventsValue[$param['event']],
        ];
        if ($prefix == $this->push_msg_prefix) {    // 微信活动推送消息
            $ruleId = end($sceneArr);    // 规则ID
            if (is_numeric($ruleId)) {
                $where     = ['id' => $ruleId];
                $scenePres = [];
            } else {
                Log::error(['param' => $param, 'msg' => '解析场景规则失败']);

                return 'myself';
            }
        }
        $rules = $wechatTemplateModel->getPushRules($where, $scenePres);

        $rule = [];
        //推送规则只匹配一条，模板可以多条
        foreach ($rules as $val) {
            //用户状态过滤
            if ($val->user_status > 0) {
                $handleUser = ucfirst($val->origin_from);
                $handleUser = 'handleUserStatus' . $handleUser;
                if (method_exists($this, $handleUser)) {
                    $userStatus = $this->{$handleUser}($param);
                    if ($val->user_status != $userStatus) {
                        continue;
                    }
                }
            }

            //过滤模板
            if ( !empty($handleTemplate = $val->get_template_function)) {
                $handleTemplateService = new HandleTemplateService();
                if (method_exists($handleTemplateService, $handleTemplate)) {
                    $res = $handleTemplateService->{$handleTemplate}($param, $val);
                    if ( !is_bool($res)) {
                        return $res;
                    }

                    if ( !$res) {
                        continue;
                    }
                }
            }

            //场景值完全匹配
            if ($sceneStr == $val->scene_pattern) {
                $rule = $val;
            }
        }

//        if(!$rule && $rules){
//            $rule = $rules[0];
//        }

        if (empty($rule)) {
            Log::error(['param' => $param, 'rules' => $rule, 'msg' => '未匹配到模板']);

            return 'myself';
        }

        return $this->handleTemplateParam($rule, $param);
    }


    public function handleLink($param)
    {
        if (empty($param['content']) || $param['content'] != 0) {
            return "myself";
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $rules               = $wechatTemplateModel->getPushRules([
            'msg_type'         => 'link',
            'wechat_origin_id' => $param['originId'],
        ]);

        $rule = [];
        //推送规则只匹配一条，模板可以多条
        foreach ($rules as $val) {
            //过滤模板
            if ( !empty($handleTemplate = $val->get_template_function)) {
                $handleTemplateService = new HandleTemplateService();
                if (method_exists($handleTemplateService, $handleTemplate)) {
                    $res = $handleTemplateService->{$handleTemplate}($param, $val);
                    if (empty($val->temp_id)) {
                        return $res;
                    }

                    if ( !$res) {
                        continue;
                    }
                }
            }

            $rule = $val;
            break;
        }

        if (empty($rule)) {
            Log::error(['param' => $param, 'rules' => $rule, 'msg' => '未匹配到模板']);

            return 'myself';
        }

        return $this->handleTemplateParam($rule, $param);
    }

    public function handleTemplateParam($rule, $param)
    {
        $data                = [];
        $handleTemplateParam = $rule->get_param_function;
        //$handleTemplateParam = 'getRelDoctor';
        $handleTemplateParamService = new HandleTemplateParamService();
        if ( !empty($handleTemplateParam) && method_exists($handleTemplateParamService, $handleTemplateParam)) {
            $data = $handleTemplateParamService->$handleTemplateParam($param);
        } else if ( !empty($rule->scene_pattern) && !empty($param['eventKey']) && strpos($rule->scene_pattern, '{scene_pre}') !== FALSE) {
            $pattern = str_replace('{scene_pre}', $rule->scene_pre, $rule->scene_pattern);
            preg_match($pattern, $param['eventKey'], $matches);
            unset($matches[0]);
            $data = $matches;
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $ids                 = explode(",", $rule->temp_id);
        $templates           = $wechatTemplateModel->getTemplatesById($ids, ['msg_content', 'msg_type']);

        if ( !empty($data)) {
            $keys = array_keys($data);
            $vals = array_values($data);
            foreach ($keys as $k => $v) {
                $keys[$k] = '{#' . $v . '}';
            }
        }

        $msgs = [];
        foreach ($templates as $k => $template) {
            $msg = $template->msg_content;
            if ( !empty($data)) {
                $msg = str_replace($keys, $vals, $msg);
            }

            if ( !empty($msg)) {
                $msg = str_replace(['{enter}', '<br />', '<div>', '</div>'], ["\n", "\n", '', ''], $msg);
            }

            if (isset($msgs[$template->msg_type])) {
                $msgs[$template->msg_type][] = [
                    'appId' => $rule->wechat_app_id,
                    'msg'   => $msg
                ];
            } else {
                $msgs[$template->msg_type] = [
                    [
                        'appId' => $rule->wechat_app_id,
                        'msg'   => $msg
                    ]
                ];
            }
        }

        return $msgs;
    }

    public function handleUserStatusConsumer($param)
    {
        static $consumerStatus;
        if (isset($consumerStatus)) {
            return $consumerStatus;
        }

        $consumer = (new ConsumerModel())->findConsumer(['openid' => $param['openid']], $fields = ['register_status']);
        if (empty($consumer)) {
            $consumerStatus = 1;

            return $consumerStatus;
        }

        $status         = [1 => 2, 0 => 1];
        $consumerStatus = isset($status[$consumer->register_status]) ? $status[$consumer->register_status] : 1;

        return $consumerStatus;
    }

    public function handleUserStatusDoctor($param)
    {
        static $doctorStatus;
        if (isset($doctorStatus)) {
            return $doctorStatus;
        }

        $doctor = (new DoctorModel())->findDoctor(['openid' => $param['openid']], ['verify_status']);
        if (empty($doctor)) {
            $doctorStatus = 2;

            return $doctorStatus;
        }

        $status         = [1 => 4, 5 => 1];
        $consumerStatus = isset($status[$doctor->verify_status]) ? $status[$doctor->verify_status] : 2;

        return $consumerStatus;
    }

    public function handleUserStatusNhcpb($param)
    {
        static $nhcpbStatus;
        if (isset($nhcpbStatus)) {
            return $nhcpbStatus;
        }

        $res = (new UsercenterModel())->findWxUser([
            'openid' => $param['openid']
        ], 'user_id');

        if (empty($res)) {
            $nhcpbStatus = 1;

            return $nhcpbStatus;
        }

        $nhcpb = (new NhcpbModel())->findUser(['user_id' => $res->user_id], ['verify_status']);
        if (empty($nhcpb)) {
            $nhcpbStatus = 1;

            return $nhcpbStatus;
        }

        $status      = [3 => 4, 1 => 2];
        $nhcpbStatus = isset($status[$nhcpb->verify_status]) ? $status[$nhcpb->verify_status] : 1;

        return $nhcpbStatus;
    }

    public function addCallbackLog($data)
    {
        return (new MarketCampaignPushLogModel())->addCallbackLog($data);
    }

    public function addWechatScanLog($scene_str = '', $openid = '')
    {
        if ($scene_str && $openid) {
            $scene = explode("_", $scene_str)[0];
            $data  = [
                'scene'     => $scene,
                'scene_str' => $scene_str,
                'openid'    => $openid
            ];
            // 记录扫码信息 - 人数 & 次数
            $this->saveRuleScanCounts($scene_str, $openid);

            return (new MarketCampaignPushLogModel())->addScanLog($data);
        }
    }

    public function getMsgList($param)
    {
        $where = [];
        if ( !empty($param['wechatCode'])) {
            $where[] = ['pr.origin_from', '=', $param['wechatCode']];
        }

        if ( !empty($param['pushScene'])) {
            $where[] = ['pt.msg_title', 'like', '%' . $param['pushScene'] . '%'];
        }

        if (isset($param['status']) && $param['status'] != '') {
            $where[] = ['pt.is_delete', '=', $param['status']];
        }

        $page     = isset($param['page']) ? $param['page'] : 1;
        $pageSize = isset($param['pageSize']) ? $param['pageSize'] : 10;

        $data = [
            "page" => [
                "page" => $page
            ]
        ];

        $wechatTemplateModel   = new WechatTemplateModel();
        $list                  = $wechatTemplateModel->getMsgList($where, $page, $pageSize, ['pt.id', 'pr.origin_from as wechatCode', 'pt.msg_title as pushScene', 'pt.msg_content as pushContent', 'pt.is_delete as status', 'pt.update_time as updateTime', 'pt.update_user as updateBy']);
        $total                 = $wechatTemplateModel->getMsgListNum($where);
        $data['lists']         = $list;
        $data['page']['total'] = $total;

        return $data;
    }

    public function updateMsg($param)
    {
        $data = ['update_user' => $param['updateBy']];
        if (isset($param['msgTitle'])) {
            $data['msg_title'] = $param['msgTitle'];
        }

        if (isset($param['status'])) {
            $data['is_delete'] = $param['status'];
        }

        if (isset($param['pushContent'])) {
            $data['msg_content'] = $param['pushContent'];
        }

        return (new WechatTemplateModel())->updateMsg(['id' => $param['id']], $data);
    }

    public function addRule($param)
    {
        if ( !isset($this->wechats[$param['wechatCode']])) {
            $msg = '活动二维码微信公众号不存在';
            Log::error(['msg' => $msg, 'param' => $param]);

            return ['code' => '310001', 'msg' => $msg];
        }

        $scenePattern        = $this->push_msg_prefix . '_scene_ptr_';
        $wechatTemplateModel = new WechatTemplateModel();
//        if (isset($param['userId']) && !empty($param['userId'])) {
//            $scenePattern .= $param['userId'];
//            $rule         = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, [['scene_pattern', 'like', $scenePattern . '%']], ['id', 'temp_id'], 'db_conf');
//            if ( !empty($rule)) {
//                return $this->updateRule($param);
//            }
//        } else {
//            $scenePattern .= time();
//        }

        try {
            $pushContent  = str_replace(['{docid}', '{sgdocid}'], ['{#1}', '{#1}'], $param['pushContent']);
            $templateData = [
                'msg_title'   => $param['pushTitle'],
                'msg_content' => $pushContent,
                'msg_type'    => 1,
                'update_user' => Q($param, 'user_id'),
                'is_delete'   => $param['isClose'],
            ];

            $tempId = $wechatTemplateModel->addDataGetId($templateData, $wechatTemplateModel->templateTable, 'db_conf');

//        if (isset($param['activitySource']) && !empty($param['activitySource'])) {
//            $scenePattern .= '_' . $param['activitySource'];
//        } else {
//            $scenePattern .= '_' . $tempId;
//        }

            $wechat   = $this->wechats[$param['wechatCode']];
            $ruleData = [
                'wechat_origin_id'   => $wechat['wechat_origin_id'],
                'wechat_app_id'      => $wechat['wechat_app_id'],
                'origin_from'        => $wechat['origin_from'],
                'msg_type'           => 'event',
                'scene_pre'          => $this->push_msg_prefix,
                //'scene_pattern'      => $scenePattern,
                'match_priority'     => 10,
                'wechat_event'       => 3,
                'temp_id'            => $tempId,
                'remark'             => $param['pushTitle'],
                'is_delete'          => Q($param, 'isClose') ? $param['isClose'] : 0,
                'get_param_function' => Q($param, 'activitySource') ? 'activityParam' : '',
                'start_time'         => date('Y-m-d h:i:s', time()),
                'end_time'           => date("Y-m-d h:i:s", strtotime("+30 day"))
            ];

            $ruleId = $wechatTemplateModel->addDataGetId($ruleData, $wechatTemplateModel->table, 'db_conf');
            if ( !$ruleId) {
                return ['code' => 310002, 'msg' => '写入规则失败'];
            }
            $scenePattern .= $ruleId;
            $wechatTemplateModel->updateRule(['id' => $ruleId], ['scene_pattern' => $scenePattern]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => 310005, 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    /**
     * 获取指定活动信息
     * @param int $tempId
     *
     * @return array
     */
    public function getRuleById($tempId = 0)
    {
        if ( !$tempId) {
            return ['code' => 610001, 'msg' => '参数传入失败', 'data' => []];
        }
        $result              = [];
        $wechatTemplateModel = new WechatTemplateModel();
        try {
            $fields = ['pt.id as tempId', 'pt.msg_title as pushTitle', 'pt.is_delete as isClose', 'pt.msg_content as pushContent', 'pr.id as ruleId', 'pr.origin_from'];
            $result = $wechatTemplateModel->getRule(['pt.id' => $tempId], $fields);
            if ($result) {
                $result               = json_decode(json_encode($result), TRUE);
                $wechatCode           = $this->getWechatCodeByOriginFrom($result['origin_from']);
                $result['wechatCode'] = $wechatCode;
            }

        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return ['code' => 610010, 'msg' => $e->getMessage(), 'data' => []];
        }

        return ['code' => 200, 'msg' => 'success', 'data' => $result];
    }

    /**
     * 获取 wechatCode
     * @param string $origin_from
     *
     * @return int
     */
    private function getWechatCodeByOriginFrom($origin_from = '')
    {
        if ($origin_from) {
            foreach ($this->wechats as $_key => $_val) {
                if ($_val['origin_from'] == $origin_from) {
                    return $_key;
                }
            }
        }

        return 0;
    }


    /**
     * 获取 wechats
     * @param string $origin_from
     *
     * @return array
     */
    private function getWechatsByOriginFrom($origin_from = '')
    {
        if ($origin_from) {
            foreach ($this->wechats as $_key => $_val) {
                if ($_val['origin_from'] == $origin_from) {
                    return $_val;
                }
            }
        }

        return [];
    }

    public function updateRule($param)
    {
        if ( !isset($this->wechats[$param['wechatCode']])) {
            $msg = '活动二维码微信公众号不存在';
            Log::error(['msg' => $msg, 'param' => $param]);

            return ['code' => '310001', 'msg' => $msg];
        }

        try {
            $wechatTemplateModel = new WechatTemplateModel();
            $rule                = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, ['id' => $param['ruleId']], ['*'], 'db_conf');

            if ( !$rule) {
                $msg = '未查到配置';
                Log::error(['msg' => $msg, 'param' => $param]);

                return ['code' => '310002', 'msg' => $msg];
            }
            $pushContent  = str_replace(['{docid}', '{sgdocid}'], ['{#1}', '{#1}'], $param['pushContent']);
            $templateData = [
                'msg_title'   => $param['pushTitle'],
                'msg_content' => $pushContent,
                'msg_type'    => 1,
                'update_user' => Q($param, 'user_id'),
                'is_delete'   => $param['isClose']
            ];
            $wechatTemplateModel->updateData([['id', $rule->temp_id]], $templateData, $wechatTemplateModel->templateTable, 'db_conf');

            $wechat   = $this->wechats[$param['wechatCode']];
            $ruleData = [
                'wechat_origin_id'   => $wechat['wechat_origin_id'],
                'wechat_app_id'      => $wechat['wechat_app_id'],
                'origin_from'        => $wechat['origin_from'],
                'remark'             => $param['pushTitle'],
                'is_delete'          => Q($param, 'isClose') ? $param['isClose'] : 0,
                'get_param_function' => Q($param, 'activitySource') ? 'activityParam' : ''
            ];

            $wechatTemplateModel->updateData([['id', $rule->id]], $ruleData, $wechatTemplateModel->table, 'db_conf');

            if ($rule->wechat_origin_id !== $ruleData['wechat_origin_id'] || $rule->wechat_app_id !== $ruleData['wechat_app_id']) {   // 重新生成二维码
                $this->createQrcode($param['ruleId'], 1);
            }

        } catch (\Exception $e) {
            Log::error(['msg' => $e->getMessage(), 'param' => $param]);

            return ['code' => 310010, 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    public function updateRuleStatus($param)
    {
        try {
            $wechatTemplateModel = new WechatTemplateModel();
            $rule                = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, ['id' => $param['ruleId']], ['*'], 'db_conf');

            if ( !$rule) {
                $msg = '未查到配置';
                Log::error(['msg' => $msg, 'param' => $param]);

                return ['code' => '310002', 'msg' => $msg];
            }
            $set = ['is_delete' => intval($param['isClose'])];
            $wechatTemplateModel->updateData([['id', $rule->temp_id]], $set, $wechatTemplateModel->templateTable, 'db_conf');
            $wechatTemplateModel->updateData([['id', $rule->id]], $set, $wechatTemplateModel->table, 'db_conf');
        } catch (\Exception $e) {
            Log::error(['msg' => $e->getMessage(), 'param' => $param]);

            return ['code' => 310010, 'msg' => $e->getMessage()];
        }

        return ['code' => 200, 'msg' => 'success'];
    }

    public function getRules($param)
    {
        $where = [];//[['pr.scene_pre', 'in', [$this->push_msg_prefix, 5]]];
        if (isset($param['isClose']) && $param['isClose'] != '') {
            $where[] = ['pt.is_delete', '=', $param['isClose']];
        }

        if ( !empty($param['pushTitle'])) {
            $where[] = ['pt.msg_title', 'like', '%' . $param['pushTitle'] . '%'];
        }

        $page                = isset($param['page']) ? $param['page'] : 1;
        $pageSize            = isset($param['pageSize']) ? $param['pageSize'] : 10;
        $userCount           = 0;
        $fields              = ['pt.id as tempId', 'pt.msg_title as pushTitle', 'pt.create_time as createTime', 'pt.is_delete as isClose', 'pt.msg_content as pushContent',
            'pr.id as ruleId', 'pr.origin_from', 'pr.scene_pattern', 'pr.scan_nums as scanNums', 'pr.scan_persons as scanPersons', 'pr.end_time as endTime', 'pt.update_user'
        ];
        $wechatTemplateModel = new WechatTemplateModel();
        $list                = $wechatTemplateModel->getRules($where, $page, $pageSize, $fields);
        if ($list) {
            $userCount = $wechatTemplateModel->getRulesNum($where);

            foreach ($list as &$item) {
                $weArr            = $this->getWechatsByOriginFrom($item->origin_from);
                $item->originName = $weArr ? $weArr['origin_name'] : '';
                $item->userName   = $item->update_user;      // hard 写法 - 暂时
                $item->isExpire   = ($item->endTime && time() > strtotime($item->endTime)) ? 1 : 0;  // 是否过期
            }

//            $users           = [];
            $doctors = [];
//            $updateUsers     = [];
//            $userList        = [];
            $doctorList      = [];
            $updateUsersList = [];
//            $scenePatterns   = array_column($list, 'scene_pattern');
//            foreach ($scenePatterns as $scenePattern) {
//                $parts = explode("_", $scenePattern);
//                if ( !empty($parts[1])) {
//                    $users[] = $parts[1];
//                }
//
//                if ( !empty($parts[2])) {
//                    $doctors[] = $parts[2];
//                }
//            }

//            $updateUsers = array_column($list, 'update_user');

//            if (!empty($users)) {
//                $userList = $wechatTemplateModel->getUsers(
//                    'v_activity',
//                    'user_id',
//                    $users,
//                    ['user_id as userId', 'scan_cnt as scanNums', 'scan_user_cnt as scanPersons', 'sub_cnt as attentionNums', 'reg_cnt as registerPersons', 'ver_cnt as authPersons'],
//                    'ylydatabase'
//                );
//
//                $userList = array_column($userList, null, 'userId');
//            }

//            if ( !empty($doctors)) {
//                $doctorList = $wechatTemplateModel->getUsers(
//                    't_wx_doctor_info',
//                    'id',
//                    $doctors,
//                    ['id as doctorId', 'account_id', 'real_name as realName'],
//                    'ylydatabase'
//                );
//
//                $doctorList = array_column($doctorList, NULL, 'doctorId');
//            }
//
//            if ( !empty($updateUsers)) {
//                $updateUsersList = $wechatTemplateModel->getUsers(
//                    'sys_user',
//                    'user_id',
//                    $updateUsers,
//                    ['user_id', 'user_nickname as userName'],
//                    'ylydatabase'
//                );
//
//                $updateUsersList = array_column($updateUsersList, NULL, 'user_id');
//            }

//            foreach ($list as $k => $v) {
//                $list[$k] = (array)$v;
//                $parts    = explode("_", $v->scene_pattern);
////                if (!empty($parts[1]) && !empty($userList[$parts[1]])) {
////                    $list[$k] = array_merge($list[$k], (array)$userList[$parts[1]]);
////                } else {
////                    unset($list[$k]);
////                    continue;
////                }
//
//                if ( !empty($parts[2]) && !empty($doctorList[$parts[2]])) {
//                    $list[$k] = array_merge($list[$k], (array)$doctorList[$parts[2]]);
//                } else {
//                    $doctorPart = [
//                        'doctorId' => 0,
//                        'realName' => '',
//                    ];
//
//                    $list[$k] = array_merge($list[$k], $doctorPart);
//                }
//
//                if ( !empty($parts[1]) && !empty($updateUsersList[$v->update_user])) {
//                    $list[$k]['userName'] = ($updateUsersList[$v->update_user])->userName;
//                } else {
//                    $list[$k]['userName'] = '';
//                }
//
//                if ($v->origin_from == 'consumer') {
//                    $list[$k]['activityType']    = 1;
//                    $list[$k]['activityContent'] = '医生端101医护端';
//                } else if ($v->origin_from == 'hcp') {
//                    $list[$k]['activityType']    = 2;
//                    $list[$k]['activityContent'] = '医生端101';
//                } else {
//                    $list[$k]['activityType']    = '';
//                    $list[$k]['activityContent'] = '';
//                }
//
//                $list[$k]['pushType'] = 13;
//            }
        }

        return [
            'list'      => array_values($list),
            'page'      => $page,
            'pageSize'  => $pageSize,
            'total'     => $userCount,
            'totalPage' => ceil($userCount / $pageSize)
        ];
    }


    /**
     * 获取推送内容模板信息
     * @param int $type
     * @param string $env
     *
     * @return array
     */
    public function getTempContent($type = 1, $env = 'test')
    {
        $code        = 200;
        $msg         = 'success';
        $tempContent = '';
        try {
            $id = 0;
            if ($env == 'pro') {
                switch ($type) {
                    case 1:
                        $id = 27;
                        break;
                    case 2:
                        $id = 26;
                        break;
                }
            }

            $tempInfo    = $id ? (new WechatTemplateModel())->getWeChatTempContent(
                't_wx_tempmsg',
                ['id' => $id],
                ['tmsg_content'],
                'ylydatabase'
            ) : [];
            $tempContent = Q($tempInfo, 'tmsg_content');
        } catch (\Exception $e) {
            Log::error($e->getMessage());
            $code = 510001;
            $msg  = $e->getMessage();
        }

        return ['code' => $code, 'msg' => $msg, 'data' => ['content' => $tempContent]];
    }


    /**
     * 获取公众号选择
     */
    public function getWechatOrigin()
    {
        $result = [];
        foreach ($this->wechats as $_key => $_val) {
            $result[] = [
                'wechatCode' => $_key,
                'wechatName' => $_val['origin_name']
            ];
        }

        return array_reverse($result);
    }

    /**
     * 记录活动扫码次数 & 人数
     * @param string $scene_str
     * @param string $openid
     */
    private function saveRuleScanCounts($scene_str = '', $openid = '')
    {
        if ($scene_str && $openid) {
            $wechatTemplateModel = new WechatTemplateModel();
            try {
                $rule = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, ['scene_pattern' => $scene_str], ['*'], 'db_conf');
                if ($rule) {
                    $logWhere = [
                        'scene_str' => $scene_str,
                        'openid'    => $openid
                    ];
                    $isFirst  = TRUE;
                    if ((new MarketCampaignPushLogModel())->getScanLog($logWhere)) {    // 非当前用户第一次扫码
                        $isFirst = FALSE;
                    }
                    $set['scan_nums'] = intval($rule->scan_nums) + 1;   // 扫描次数 + 1
                    if ($isFirst) {     // 若为第一次扫描，则扫描人数 + 1
                        $set['scan_persons'] = intval($rule->scan_persons) + 1;
                    }
                    if (intval($rule->scan_persons) == 0) {
                        $set['scan_persons'] = 1;
                    }

                    return $wechatTemplateModel->updateRule(['id' => $rule->id], $set);
                }
            } catch (\Exception $e) {
                Log::error($e->getMessage());
            }
        }
    }


    /**
     * 生成活动微信二维码
     * @param int $ruleId 活动规则ID
     * @param int $reset 是否重新生成二维码
     *
     * @return array
     */
    public function createQrcode($ruleId = 0, $reset = 0)
    {
        if ( !$ruleId) {
            return ['code' => '510001', 'msg' => '参数错误', 'data' => ['qrcodeUrl' => '']];
        }

        $code      = 200;
        $msg       = 'success';
        $qrcodeUrl = '';
        try {
            $wechatTemplateModel = new WechatTemplateModel();
            $pushRule            = $wechatTemplateModel->getRuleById($ruleId);
            if ( !$pushRule) {
                return ['code' => '510002', 'msg' => '推送规则获取失败', 'data' => ['qrcodeUrl' => '']];
            }

            // 先从 redis 获取，若没有再生成
            $redisKey = 'market:' . $this->push_msg_prefix . ':' . $pushRule->scene_pattern;
            if (Redis::exists($redisKey) && $reset == 0) {
                return ['code' => $code, 'msg' => $msg, 'data' => ['qrcodeUrl' => Redis::get($redisKey)]];
            }

            $origin_from = $pushRule ? $pushRule->origin_from : '';    // 类型
            $appId       = '';
            $accessToken = '';
            switch ($origin_from) {
                case 'hcp':    // doctor
                    $appId = config('app.wxAppId.doctor');
                    break;
                case 'consumer':   // consumer
                    $appId = config('app.wxAppId.consumer');
                    break;
            }
            if ($appId) {
                $accessToken = $this->getWxAccessToken($appId);     // 获取 accessToken
            }
            if ($accessToken) {       // 获得微信带参临时二维码
                $sceneVal    = $pushRule->scene_pattern;
                $accessToken = $accessToken;
                $expSec      = 30 * 86400;
                $qrcodeUrl   = $this->getWechatQrcodeUrl($accessToken, $sceneVal, TRUE, $expSec);

                if ($qrcodeUrl) {      // 写入 Redis
                    Redis::setex($redisKey, $expSec, $qrcodeUrl);
                    $wechatTemplateModel->updateRule(['id' => $ruleId], ['end_time' => date("Y-m-d h:i:s", time() + $expSec)]);
                }
            }

        } catch (\Exception $e) {
            Log::error($e->getMessage());
            $code = 510001;
            $msg  = $e->getMessage();
        }

        return ['code' => $code, 'msg' => $msg, 'data' => ['qrcodeUrl' => $qrcodeUrl]];
    }
}
