<?php

namespace App\Http\Base\Controllers;

use App\Http\Base\Traits\BaseResponseTrait;
use Laravel\Lumen\Routing\Controller;

class BaseController extends Controller
{
    use BaseResponseTrait;

    public function __construct()
    {

    }
}
