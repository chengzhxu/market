<?php

namespace App\Jobs;

class ExampleJob extends Job
{
    public $rand;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($rand)
    {
        $this->rand = $rand;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        echo "hello job" . date("Y-m-d H:i:s");
        //sleep(1800);
        echo "ok" . date("Y-m-d H:i:s");
    }
}
