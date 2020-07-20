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
use Illuminate\Support\Facades\Log;

class WechatService extends BaseService
{
    private $textTpl = "<xml>
                    <ToUserName><![CDATA[%s]]></ToUserName>
                    <FromUserName><![CDATA[%s]]></FromUserName>
                    <CreateTime>%s</CreateTime>
                    <MsgType><![CDATA[%s]]></MsgType>
                    <Content><![CDATA[%s]]></Content>
                    <FuncFlag>0</FuncFlag>
                    </xml>";

    private $imageTpl = "<xml>
                    <ToUserName><![CDATA[%s]]></ToUserName>
                    <FromUserName><![CDATA[%s]]></FromUserName>
                    <CreateTime>%s</CreateTime>
                    <MsgType><![CDATA[%s]]></MsgType>
                    <Image>
                       <MediaId><![CDATA[%s]]></MediaId>
                    </Image>
                    </xml>";

    public function handleEvent($param)
    {
        $eventsValue = ['subscribe' => 1, 'SCAN' => 3];
        if (!isset($eventsValue[$param['event']])) {
            Log::info(['msg' => '不处理该类型事件', 'param' => $param]);
            return 'success';
        }

        $scenePres = [''];
        if (!empty($param['eventKey'])) {
            $scenePres[] = explode("_", $param['eventKey'])[0];
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $rules = $wechatTemplateModel->getPushRules([
            'msg_type' => 'event',
            'wechat_origin_id' => $param['originId'],
            'wechat_event' => $eventsValue[$param['event']],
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
            if (!empty($handleTemplate = $val->get_template_function)) {
                $handleTemplateService = new HandleTemplateService();
                if (method_exists($handleTemplateService, $handleTemplate)) {
                    $res = $handleTemplateService->{$handleTemplate}($param, $val);
                    if (!is_bool($res)) {
                        return $res;
                    }

                    if (!$res) {
                        continue;
                    }
                }
            }

            $rule = $val;
            break;
        }

        if (empty($rule)) {
            Log::error(['param' => $param, 'rules' => $rule, 'msg' => '未匹配到模板']);
            return 'success';
        }

        return $this->handleTemplateParam($rule, $param);
    }


    public function handleLink($param)
    {
        if (empty($param['content']) || $param['content'] != 0) {
            return "success";
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $rules = $wechatTemplateModel->getPushRules([
            'msg_type' => 'link',
            'wechat_origin_id' => $param['originId'],
        ]);

        $rule = [];
        //推送规则只匹配一条，模板可以多条
        foreach ($rules as $val) {
            //过滤模板
            if (!empty($handleTemplate = $val->get_template_function)) {
                $handleTemplateService = new HandleTemplateService();
                if (method_exists($handleTemplateService, $handleTemplate)) {
                    $res = $handleTemplateService->{$handleTemplate}($param, $val);
                    if (!$res) {
                        continue;
                    }
                }
            }

            $rule = $val;
            break;
        }

        if (empty($rule)) {
            Log::error(['param' => $param, 'rules' => $rule, 'msg' => '未匹配到模板']);
            return 'success';
        }

        return $this->handleTemplateParam($rule, $param);
    }

    public function handleTemplateParam($rule, $param)
    {
        $data = [];
        $handleTemplateParam = $rule->get_param_function;
        //$handleTemplateParam = 'getRelDoctor';
        $handleTemplateParamService = new HandleTemplateParamService();
        if (!empty($handleTemplateParam) && method_exists($handleTemplateParamService, $handleTemplateParam)) {
            $data = $handleTemplateParamService->$handleTemplateParam($param);
        } else if (!empty($rule->scene_pattern) && !empty($param['eventKey']) && strpos($rule->scene_pattern, '{scene_pre}') !== false) {
            $pattern = str_replace('{scene_pre}', $rule->scene_pre, $rule->scene_pattern);
            preg_match($pattern, $param['eventKey'], $matches);
            unset($matches[0]);
            $data = $matches;
        }

        $wechatTemplateModel = new WechatTemplateModel();
        $ids = explode(",", $rule->temp_id);
        $templates = $wechatTemplateModel->getTemplatesById($ids, ['msg_content', 'msg_type']);

        if (!empty($data)) {
            $keys = array_keys($data);
            $vals = array_values($data);
            foreach ($keys as $k => $v) {
                $keys[$k] = '{#' . $v . '}';
            }
        }

        $msgs = [];
        foreach ($templates as $k => $template) {
            $msg = $template->msg_content;
            if (!empty($data)) {
                $msg = str_replace($keys, $vals, $msg);
            }

            if (isset($msgs[$template->msg_type])) {
                $msgs[$template->msg_type][] = $msg;
            } else {
                $msgs[$template->msg_type] = [$msg];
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

        $status = [1 => 2, 0 => 1];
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

        $status = [1 => 4, 5 => 1];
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

        $status = [3 => 4, 1 => 2];
        $nhcpbStatus = isset($status[$nhcpb->verify_status]) ? $status[$nhcpb->verify_status] : 1;
        return $nhcpbStatus;
    }
}
