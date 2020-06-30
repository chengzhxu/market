<?php

$url       = 'https://consumer.doctopia.com.cn/studio/#/survey/entry?';
$code      = 13;
$from      = xibao;
$mid       = 123;
$timestamp = time();
$key       = '$yly@101#';

$sign = md5($from . $mid . $timestamp . $key);
$sign = substr($sign, 1, 31) . substr($sign, 0, 1);


$url = $url . 'code=' . $code . '&from=' . $from . '&mid=' . $mid . "&timestamp=" . $timestamp . '&sign=' . $sign;

echo $url;
