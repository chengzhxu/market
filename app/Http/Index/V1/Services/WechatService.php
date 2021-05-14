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

class WechatService extends BaseService
{
    public $wechats;

    public function __construct()
    {
        $this->wechats = [
            1 => [
                'wechat_app_id'    => config("app.wxAppId.doctor"),
                'wechat_origin_id' => config("app.wxAppId.doctorOrigin"),
                'origin_from'      => 'hcp'
            ],
            2 => [
                'wechat_app_id'    => config("app.wxAppId.consumer"),
                'wechat_origin_id' => config("app.wxAppId.consumerOrigin"),
                'origin_from'      => 'consumer'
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
        if ( !empty($param['eventKey'])) {
            $scenePres[] = explode("_", $param['eventKey'])[0];
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $rules               = $wechatTemplateModel->getPushRules([
            'msg_type'         => 'event',
            'wechat_origin_id' => $param['originId'],
            'wechat_event'     => $eventsValue[$param['event']],
        ], $scenePres);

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

            $rule = $val;
            break;
        }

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

        $scenePattern        = '5_';
        $wechatTemplateModel = new WechatTemplateModel();
        if (isset($param['userId']) && !empty($param['userId'])) {
            $scenePattern .= $param['userId'];
            $rule         = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, [['scene_pattern', 'like', $scenePattern . '%']], ['id', 'temp_id'], 'db_conf');
            if ( !empty($rule)) {
                return $this->updateRule($param);
            }
        } else {
            $scenePattern .= time();
        }

        $pushContent  = str_replace(['{docid}', '{sgdocid}'], ['{#1}', '{#1}'], $param['pushContent']);
        $templateData = [
            'msg_title'   => $param['pushTitle'],
            'msg_content' => $pushContent,
            'msg_type'    => 1,
            'update_user' => Q($param, 'UserId'),
            'is_delete'   => $param['isClose']
        ];

        $tempId = $wechatTemplateModel->addDataGetId($templateData, $wechatTemplateModel->templateTable, 'db_conf');

        if (isset($param['activitySource']) && !empty($param['activitySource'])) {
            $scenePattern .= '_' . $param['activitySource'];
        } else {
            $scenePattern .= '_' . $tempId;
        }

        $wechat   = $this->wechats[$param['wechatCode']];
        $ruleData = [
            'wechat_origin_id'   => $wechat['wechat_origin_id'],
            'wechat_app_id'      => $wechat['wechat_app_id'],
            'origin_from'        => $wechat['origin_from'],
            'msg_type'           => 'event',
            'scene_pre'          => 5,
            'scene_pattern'      => $scenePattern,
            'match_priority'     => 10,
            'wechat_event'       => 3,
            'temp_id'            => $tempId,
            'remark'             => $param['pushTitle'],
            'is_delete'          => Q($param, 'isClose') ? $param['isClose'] : 0,
            'get_param_function' => Q($param, 'activitySource') ? 'activityParam' : ''
        ];

        $wechatTemplateModel->addDataGetId($ruleData, $wechatTemplateModel->table, 'db_conf');

        return ['code' => 200, 'msg' => 'success'];
    }

    public function updateRule($param)
    {
        if ( !isset($this->wechats[$param['wechatCode']])) {
            $msg = '活动二维码微信公众号不存在';
            Log::error(['msg' => $msg, 'param' => $param]);

            return ['code' => '310001', 'msg' => $msg];
        }

        $scenePattern        = '5_' . $param['userId'];
        $wechatTemplateModel = new WechatTemplateModel();
        $rule                = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, [['scene_pattern', 'like', $scenePattern . '%']], ['id', 'temp_id'], 'db_conf');

        if (empty($rule)) {
            $msg = '未查到配置';
            Log::error(['msg' => $msg, 'param' => $param]);

            return $this->addRule($param);
        }

        $tmsgContent  = str_replace(['{docid}', '{sgdocid}'], ['{#1}', '{#1}'], $param['tmsgContent']);
        $templateData = [
            'msg_title'   => $param['pushTitle'],
            'msg_content' => $tmsgContent,
            'update_user' => $param['createBy'],
            'is_delete'   => $param['isDelete']
        ];

        $wechatTemplateModel->updateData([['id', $rule->temp_id]], $templateData, $wechatTemplateModel->templateTable, 'db_conf');

        if ( !empty($param['activitySource'])) {
            $scenePattern = '5_' . $param['userId'] . '_' . $param['activitySource'];
        }
        $wechat   = $this->wechats[$param['wechatCode']];
        $ruleData = [
            'wechat_origin_id'   => $wechat['wechat_origin_id'],
            'wechat_app_id'      => $wechat['wechat_app_id'],
            'origin_from'        => $wechat['origin_from'],
            'scene_pattern'      => $scenePattern,
            'remark'             => $param['pushTitle'],
            'is_delete'          => $param['isDelete'],
            'get_param_function' => !empty($param['activitySource']) ? 'activityParam' : ''
        ];

        $wechatTemplateModel->updateData([['id', $rule->id]], $ruleData, $wechatTemplateModel->table, 'db_conf');

        return ['code' => 200];
    }

    public function updateRuleStatus($param)
    {
        $scenePattern        = '5_' . $param['userId'];
        $wechatTemplateModel = new WechatTemplateModel();
        $rule                = $wechatTemplateModel->getFirstData($wechatTemplateModel->table, [['scene_pattern', 'like', $scenePattern . '%']], ['id', 'temp_id'], 'db_conf');

        if (empty($rule)) {
            $msg = '未查到配置';
            Log::error(['msg' => $msg, 'param' => $param]);

            return $this->addRule($param);
        }

        $templateData = [
            'is_delete' => $param['isDelete']
        ];

        if ( !empty($param['createBy'])) {
            $templateData['update_user'] = $param['createBy'];
        }

        $wechatTemplateModel->updateData([['id', $rule->temp_id]], $templateData, $wechatTemplateModel->templateTable, 'db_conf');

        if ( !empty($param['activitySource'])) {
            $scenePattern = '5_' . $param['userId'] . '_' . $param['activitySource'];
        }

        $ruleData = [
            'is_delete' => $param['isDelete'],
        ];

        $wechatTemplateModel->updateData([['id', $rule->id]], $ruleData, $wechatTemplateModel->table, 'db_conf');

        return ['code' => 200];
    }

    public function getRules($param)
    {
        $where = [['pr.scene_pre', '=', 5]];
        if (isset($param['isClose']) && $param['isClose'] != '') {
            $where[] = ['pt.is_delete', '=', $param['isClose']];
        }

        if ( !empty($param['pushTitle'])) {
            $where[] = ['pt.msg_title', 'like', '%' . $param['pushTitle'] . '%'];
        }

        $page                = isset($param['page']) ? $param['page'] : 1;
        $pageSize            = isset($param['pageSize']) ? $param['pageSize'] : 10;
        $userCount           = 0;
        $fields              = ['pt.msg_title as pushTitle', 'pt.create_time as createTime', 'pt.is_delete as isClose', 'pt.msg_content as pushContent', 'pr.origin_from', 'pr.scene_pattern', 'pt.update_user'];
        $wechatTemplateModel = new WechatTemplateModel();
        $list                = $wechatTemplateModel->getRules($where, $page, $pageSize, $fields);
        if ($list) {
            $userCount       = $wechatTemplateModel->getRulesNum($where);
            $users           = [];
            $doctors         = [];
            $updateUsers     = [];
            $userList        = [];
            $doctorList      = [];
            $updateUsersList = [];
            $scenePatterns   = array_column($list, 'scene_pattern');
            foreach ($scenePatterns as $scenePattern) {
                $parts = explode("_", $scenePattern);
                if ( !empty($parts[1])) {
                    $users[] = $parts[1];
                }

                if ( !empty($parts[2])) {
                    $doctors[] = $parts[2];
                }
            }

            $updateUsers = array_column($list, 'update_user');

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

            if ( !empty($doctors)) {
                $doctorList = $wechatTemplateModel->getUsers(
                    't_wx_doctor_info',
                    'id',
                    $doctors,
                    ['id as doctorId', 'account_id', 'real_name as realName'],
                    'ylydatabase'
                );

                $doctorList = array_column($doctorList, NULL, 'doctorId');
            }

            if ( !empty($updateUsers)) {
                $updateUsersList = $wechatTemplateModel->getUsers(
                    'sys_user',
                    'user_id',
                    $updateUsers,
                    ['user_id', 'user_nickname as userName'],
                    'ylydatabase'
                );

                $updateUsersList = array_column($updateUsersList, NULL, 'user_id');
            }

            foreach ($list as $k => $v) {
                $list[$k] = (array)$v;
                $parts    = explode("_", $v->scene_pattern);
//                if (!empty($parts[1]) && !empty($userList[$parts[1]])) {
//                    $list[$k] = array_merge($list[$k], (array)$userList[$parts[1]]);
//                } else {
//                    unset($list[$k]);
//                    continue;
//                }

                if ( !empty($parts[2]) && !empty($doctorList[$parts[2]])) {
                    $list[$k] = array_merge($list[$k], (array)$doctorList[$parts[2]]);
                } else {
                    $doctorPart = [
                        'doctorId' => 0,
                        'realName' => '',
                    ];

                    $list[$k] = array_merge($list[$k], $doctorPart);
                }

                if ( !empty($parts[1]) && !empty($updateUsersList[$v->update_user])) {
                    $list[$k]['userName'] = ($updateUsersList[$v->update_user])->userName;
                } else {
                    $list[$k]['userName'] = '';
                }

                if ($v->origin_from == 'consumer') {
                    $list[$k]['activityType']    = 1;
                    $list[$k]['activityContent'] = '医生端101医护端';
                } else if ($v->origin_from == 'hcp') {
                    $list[$k]['activityType']    = 2;
                    $list[$k]['activityContent'] = '医生端101';
                } else {
                    $list[$k]['activityType']    = '';
                    $list[$k]['activityContent'] = '';
                }

                $list[$k]['pushType'] = 13;
            }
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
     * @return string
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
}
