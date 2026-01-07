<?php
/**
 * User: Sean
 * Date: 2020/7/22
 * Time: 10:49
 */

namespace App\Http\Index\V1\Services\Customer;

use Exception;

class CustomerService extends CustomerBase
{
    public  $class        = '';
    public  $type         = '';
    private $customerType = [];
    private $classPath    = '';
    private $classSuffix  = '';

    /**
     * CustomerService constructor.
     * @param string $class
     * @throws Exception
     */
    public function __construct($class = '')
    {
        $this->config($class);
        $this->initClass($class);
    }

    /**
     * 获取配置参数
     * @param $class
     */
    private function config($class)
    {
        $config             = config('yly.customer');
        $this->type         = $class ?: $config['default_type'];
        $this->customerType = $config['type'];
        $this->classPath    = $config['class_path'];
        $this->classSuffix  = $config['class_suffix'];
    }

    /**
     * 初始化服务类
     * @param $class
     * @throws Exception
     */
    private function initClass($class)
    {
        $classService = $this->classPath . ucfirst($this->type) . $this->classSuffix;
        if (!class_exists($classService)) {
            throw new Exception('Request Class [' . $classService . '] is not exist', 500);
        }
        $this->class = new $classService();
        if (isset($this->class->type)) {
            $this->class->type = $this->type;
        }
    }

    /**
     * 动态请求服务类中的方法
     * @param string $method 动态请求方法
     * @param array $arguments 动态请求参数
     * @return mixed
     * @throws Exception
     */
    public function __call($method, $arguments)
    {
        if (!method_exists($this->class, $method)) {
            throw new Exception('Request Class ' . get_class($this->class) . ' method [' . $method . '] is not exist');
        }

        return call_user_func_array([$this->class, $method], $arguments);
    }
}
