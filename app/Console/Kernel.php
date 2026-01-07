<?php

namespace App\Console;

use App\Jobs\ExampleJob;
use Illuminate\Support\Facades\Redis;
use Illuminate\Console\Scheduling\Schedule;
use Laravel\Lumen\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $this->lock();
        exit;
        $schedule->call(function () {
            echo "1-|" . date("Y-m-d H:i:s");
            sleep(60);
        })->cron('*/5 * * * *');

        $schedule->call(function () {
            echo "2-|" . date("Y-m-d H:i:s");
            sleep(60);
        })->cron('*/5 * * * *');

        $schedule->call(function () {
            sleep(60);
            echo "3-|" . date("Y-m-d H:i:s");
        })->cron('*/5 * * * *');

        $schedule->call(function () {
            $rand = rand(1, 10);
            dispatch(new ExampleJob($rand));
        })->cron('*/1 * * * *');
    }

    public function lock()
    {
        $lockKey = "lmsTransferOldDataLock";
        $value = time() + 3600 * 5; //根据业务执行时间

        while (true) {
            $lock = Redis::setNx($lockKey, $value);
            if ($lock) {
                break;
            }

            $value =  Redis::get($lockKey);
            if ($value > time()) {
                \Log::info(["message" => "lock", "method" => "transferOldData"]);
                return true;
            }

            Redis::del($lockKey);
        }


        echo "hello job" . date("Y-m-d H:i:s");
        sleep(5);

        Redis::del($lockKey);
        return true;
    }
}
