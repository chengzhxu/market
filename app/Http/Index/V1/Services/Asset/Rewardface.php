<?php

namespace App\Http\Index\V1\Services\Asset;

interface Rewardface
{
    public function payoffHandle(array $params);

    public function miniRecruit(array $params);

    public function appLogin(array $params);

    public function completedVaccineBooked(array $params);

    public function completedSpecialVaccine(array $params);

    public function payReward(array $params);

}
