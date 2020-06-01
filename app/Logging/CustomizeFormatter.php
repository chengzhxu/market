<?php
namespace App\Logging;

use App\Logging\JsonFormatterLog;
use Monolog\Formatter\LineFormatter;

class CustomizeFormatter
{
    /**
     * Customize the given logger instance.
     *
     * @param  \Illuminate\Log\Logger  $logger
     * @return void
     */
    public function __invoke($logger)
    {
        $format = "%datetime% %level_name% %message%\n";
        foreach ($logger->getHandlers() as $handler) {
            //$handler->setFormatter(new LineFormatter(null, 'Y-m-d H:i:s.u', false, true)); ////Y-m-d H:i:s.uP
            $handler->setFormatter(new JsonFormatterLog($format, 'Y-m-d H:i:s.u', false, true));
        }
    }
}
