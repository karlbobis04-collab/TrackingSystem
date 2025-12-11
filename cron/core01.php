<?php


require_once (__DIR__ . '/../init.php');
require_once (__DIR__ . '/../func/fn_common.php');
require_once (__DIR__ . '/func/AmanaJeddah.php');

global $ms, $mstest;

$projects = [
    ['name' => 'amana_jeddah', 'delay_seconds' => '10', 'file' => 'AmanaJeddah']
];

$dataFilePath = __DIR__ . '/data/data01.json';

while (true) {
    $dataJson = file_get_contents($dataFilePath);
    $data = json_decode($dataJson, 1);
    $time = time();

    foreach ($projects as $project) {
        if (!isset($data[$project['name']]) || $data[$project['name']]['time_next_start_timestamp'] <= $time) {
            var_dump('pass_check');
            (new $project['file']($ms, $project['delay_seconds'], $project['name'], $dataFilePath))->run();
        }
    }
    sleep(1);
}