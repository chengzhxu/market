<?php
namespace App\Logging;

use Monolog\Formatter\LineFormatter;

class JsonFormatterLog extends LineFormatter
{
    public function format(array $record): string
    {
        $message = [];
        $fields = ['message', 'context', 'extra'];
        foreach ($fields as $key) {
            if (!empty($record[$key])) {
                $message[$key] = $record[$key];
                unset($record[$key]);
            }
        }

        $record['message'] = json_encode($message, JSON_UNESCAPED_UNICODE);
        $vars   = $this->normalize($record);
        $output = $this->format;

        foreach ($vars as $var => $val) {
            if (false !== strpos($output, '%' . $var . '%')) {
                $output = str_replace('%' . $var . '%', $this->stringify($val), $output);
            }
        }

        return $output;
    }
}