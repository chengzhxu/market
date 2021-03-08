<?php

namespace App\Http\Base\Models;

use Illuminate\Support\Facades\DB;

class BaseModel
{
    protected $tableName = '';

    public function __construct()
    {

    }

    /**
     * 连接数据库
     *
     * @param string $database 库名
     *
     * @return  object
     */
    public function DBConn($database = '')
    {
        return DB::connection($database);
    }

    /**
     * 连接写库
     *
     * @param string $databaseWrite 库名
     *
     * @return  object
     */
    public function DBConnWrite($databaseWrite = '')
    {
        return DB::connection($databaseWrite);
    }

    /**
     * 表名
     *
     * @param string $table 表名
     *
     * @return  string
     */
    public function table($table = '')
    {
        if (!empty($this->tableName)) {
            return $this->tableName;
        }

        if (!empty($table)) {
            return $table;
        }

        if (!empty($this->table)) {
            return $this->table;
        }

        throw new \Exception("请选择一个数据表");
    }

    /**
     * 添加数据
     *
     * @param array $data 数据
     * @param string $table 表名
     * @param string $databaseWrite 数据库
     *
     * @return  int
     */
    public function addData($data, $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)->table($this->table($table))->insert($data);
    }

    /**
     * 添加数据获取id
     *
     * @param array $data 数据
     * @param string $table 表名
     * @param string $databaseWrite 数据库
     *
     * @return  int
     */
    public function addDataGetId($data, $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)->table($this->table($table))->insertGetId($data);
    }

    /**
     * 添加数据获取id
     *
     * @param array $data 数据
     * @param string $table 表名
     * @param string $databaseWrite 数据库
     *
     * @return  int
     */
    public function deleteData($id, $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)->table($this->table($table))->delete($id);
    }

    /**
     * 更新数据
     *
     * @param string $table 表名
     * @param array $wheres 查询条件
     * @param array $data 更新数据
     *
     * @return   int
     */
    public function updateData($wheres, $data, $table = '', $databaseWrite = '')
    {
        $db = $this->DBConnWrite($databaseWrite)->table($this->table($table));
        foreach ($wheres as $where) {
            if (!isset($where[2]) || $where[2] == "=") {
                $db->where($where[0], $where[1]);
            } else if ($where[2] == "in") {
                $db->whereIn($where[0], $where[1]);
            }
        }

        return $db->update($data);
    }

    /**
     * 更新数据
     *
     * @param string $table 表名
     * @param array $wheres 查询条件
     * @param array $data 更新数据
     *
     * @return   int
     */
    public function updateDataKV($wheres, $data, $table = '', $databaseWrite = '')
    {
        $db = $this->DBConnWrite($databaseWrite)->table($this->table($table));
        foreach ($wheres as $field => $value) {
            $db->where($field, $value);
        }

        return $db->update($data);
    }

    /**
     * 主键查询
     * @param $id
     * @param array $fields
     * @param string $table
     * @param string $databaseWrite
     * @return mixed
     * @throws \Exception
     */
    public function getDataById($id, $fields = ['*'], $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)
            ->table($this->table($table))
            ->select($fields)
            ->find($id);
    }

    /**
     * 解析查询条件
     *
     * @param object $db DB
     * @param array $param 查询条件
     *
     * @return   object
     */
    public function parseWhere($db, $param)
    {
        $whereRelation = ["=", ">", ">=", "<", "<=", "<>", "!="];

        foreach ($param as $where) {
            if (!isset($where["rel"])) {
                $db->where($where["field"], $where["value"]);
                continue;
            }

            if (in_array($where["rel"], $whereRelation)) {
                $db->where($where["field"], $where["rel"], $where["value"]);
                continue;
            }

            if ($where["rel"] == "in") {
                $db->whereIn($where["field"], $where["value"]);
                continue;
            }

            if ($where["rel"] == "between") {
                $db->whereBetween($where["field"], $where["value"]);
                continue;
            }

            if ($where["rel"] == "raw") {
                $db->whereRaw($where["value"]);
                continue;
            }
        }

        return $db;
    }

    /**
     * 解析分页
     *
     * @param object $db DB
     * @param array $param 分页参数
     *
     * @return   object
     */
    public function parsePage($db, $param)
    {
        if (empty($param) || !isset($param["pageStart"])) {
            return $db;
        }

        $pageSize = !empty($param["pageSize"]) ? $param["pageSize"] : 20;
        return $db->forPage($param["pageStart"], $pageSize);
    }

    /**
     * 检查表是否存在
     *
     * @param string $tableName
     * @param string $database
     *
     * @return   object
     */
    public function checkTable($tableName, $database = '')
    {
        return $this->DBConn($database)->select("show tables like '$tableName'");
    }

    /**
     * 创建表
     *
     * @param. string $sql
     * @param. string $databaseWrite
     *
     * @return  bool
     */
    public function createTable($sql, $databaseWrite = '')
    {
        try {
            return $this->DBConnWrite($databaseWrite)->statement($sql);
        } catch (\Exception $e) {
            return false;
        }

    }

    /**
     * 根据条件查询一行数据
     * @param array $where
     * @param array $columns
     * @param string $table
     * @param string $databaseWrite
     * @return mixed
     * @throws \Exception
     */
    public function first($where = [], $columns = ['*'], $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)
            ->table($this->table($table))
            ->where($where)
            ->first($columns);
    }

    /**
     * 查询条数
     * @param array $where
     * @param string $columns
     * @param string $table
     * @param string $databaseWrite
     * @return mixed
     * @throws \Exception
     */
    public function count($where = [], $columns = '*', $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)
            ->table($this->table($table))
            ->where($where)
            ->count($columns);
    }

    /**
     * @param $where
     * @param array $page
     * @param string|array $orderBy
     * @param array $columns
     * @param string $table
     * @param string $databaseWrite
     * @return mixed
     * @throws \Exception
     */
    public function search($where, $page = [], $orderBy = '', $columns = ['*'], $table = '', $databaseWrite = '')
    {
        $db = $this->DBConnWrite($databaseWrite)
            ->table($this->table($table))
            ->where($where);

        if ($orderBy) {
            $db = $db->orderBy($orderBy['column'] ?? $orderBy, $orderBy['direction'] ?? 'desc');
        }
        $offset = $page['offset'] ?? 0;   // 页码，从1开始，为0则不分页
        $limit  = $page['limit'] ?? 10;

        if ($offset > 0) {
            $db = $db->offset(($offset - 1) * $limit)->limit($limit);
        }

        return $db->get($columns);
    }

    /**
     * 获取所有列数据
     * @param $where
     * @param array $columns
     * @param string $table
     * @param string $databaseWrite
     * @return mixed
     * @throws \Exception
     */
    public function getListAll($where, $columns = ['*'], $table = '', $databaseWrite = '')
    {
        return $this->DBConnWrite($databaseWrite)
            ->table($this->table($table))
            ->where($where)
            ->orderBy('id', 'desc')
            ->get($columns);
    }
}
