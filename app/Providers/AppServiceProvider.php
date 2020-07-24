<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Redis;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
    }

    public function boot()
    {
        if (env('SQL_LOG_QUERY')) {
            $this->listenDb();
        }
        $this->listenQueue();
    }

    public function listenDb()
    {
        event(new DB);
        DB::listen(function ($db) {

            $sql = str_replace(['%', '?'], ['#', '"%s"'], $db->sql);
            $sql = vsprintf($sql, $db->bindings);
            $sql = strpos($sql, '#') === false ? $sql : str_replace('#', '%', $sql);
            Log::debug('[DB:' . $db->connectionName . ' , Time:' . $db->time . '] ' . $sql);
            // echo $sql;
        });
    }

    public function listenQueue()
    {
        $startTime = 0;
        $queueNum = &$this->queueNum;
        $queueAveTime = &$this->queueAveTime;
        $queueMinTime = &$this->queueMinTime;
        $queueMaxTime = &$this->queueMaxTime;

        Queue::before(function (JobProcessing $event) use (&$startTime) {
            $startTime = microtime(true);
        });

        Queue::after(function (JobProcessed $event) use (&$startTime, &$queueNum, &$queueAveTime, &$queueMinTime, &$queueMaxTime) {
            $endTime = microtime(true);
            $spendTime = $endTime - $startTime;
            ++$queueNum;

            if ($queueNum == 1) {
                $queueMaxTime = $queueMinTime = $queueAveTime = $spendTime;
            } else {
                $queueAveTime = (($queueNum - 1) * $queueAveTime + $spendTime) / $queueNum;
                if ($queueMinTime > $spendTime) {
                    $queueMinTime = $spendTime;
                }
                if ($queueMaxTime < $spendTime) {
                    $queueMaxTime = $spendTime;
                }
            }

            $jobName = $event->job->getQueue();

            $data = 'memoryBytes ' . memory_get_usage() . '' . "\n" //内存使用量
             . 'remainingNumTotal ' . Redis::llen("queues:" . $event->job->getQueue()) . '' . "\n" //队列剩余数量
             . 'total ' . $queueNum . '' . "\n" //当前进程累计处理任务数量
             . 'aveTimeSeconds ' . $queueAveTime . '' . "\n" //当前进程平均处理时间
             . 'minTimeSeconds ' . $queueMinTime . '' . "\n" //当前进程最小处理时间
             . 'maxTimeSeconds ' . $queueMaxTime . '' . "\n" //当前进程最大处理时间
             . 'startTimeSeconds ' . $startTime . '' . "\n" //当前任务处理开始时间
             . 'endTimeSeconds ' . $endTime . '' . "\n"; //当前任务处理结束时间

            $this->sendPrometheus(
                [
                    'job'      => $jobName . '_job',
                    'instance' => $jobName . '_instance',
                ],
                $data,
                config('app.prometheusHost')
            );
        });
    }

    public function sendPrometheus($request, $data, $prometheusHost)
    {
        if (empty($prometheusHost)) {
            \Log::error('prometheus host config empty');
            return;
        }

        $url = $prometheusHost;
        foreach ($request as $key => $val) {
            if (($key == 'job' || $key == 'instance') && !is_array($val)) {
                $url .= '/' . $key . '/' . $val;
            }
        }

        curlPost($url, $data, [], 1);
        return true;
    }

}
