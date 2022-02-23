<?php

namespace App\Http\Index\V1\Services\Asset;

interface Rewardface
{
    /**
     * 佣金助手
     * @param array $params
     * @return mixed
     */
    public function payoffHandle(array $params);

    /**
     * 注册佣金
     * @param array $params
     * @return mixed
     */
    public function miniRecruit(array $params);

    /**
     * APP登录佣金
     * @param array $params
     * @return mixed
     */
    public function appLogin(array $params);

    /**
     * 有效咨询佣金
     * @param array $params
     * @return mixed
     */
    public function consultingReward(array $params);

    /**
     * 完成疫苗预约
     * @param array $params
     * @return mixed
     */
    public function completedVaccineBooked(array $params);

    /**
     * 完成指定疫苗预约
     * @param array $params
     * @return mixed
     */
    public function completedSpecialVaccine(array $params);

    /**
     * 佣金发放
     * @param array $params
     * @return mixed
     */
    public function payReward(array $params);

}
