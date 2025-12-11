<?php
abstract class BaseClass
{
    protected $name;
    protected $ms;
    protected $delay;
    protected $dataFilePath;
    protected $startTime;

    public function __construct($ms, $delay, $name, $dataFilePath = __DIR__ . '/../data/data01.json')
    {
        $this->ms = $ms;
        $this->delay = $delay;
        $this->name = $name;
        $this->dataFilePath = $dataFilePath;
        $this->startTime = time();
    }

    public abstract function run();

    public function getDatafilePath()
    {
        return $this->dataFilePath;
    }

    public function getName()
    {
        return $this->name;
    }

    public function getDelay()
    {
        return $this->delay;
    }

    public function getExecutedTime()
    {
        return time() - $this->startTime;
    }

    protected function DB()
    {
        return $this->ms;
    }

    protected function getData()
    {
        $dataJson = file_get_contents($this->getDatafilePath());

        return json_decode($dataJson, 1);
    }

    protected function saveData($file, $data)
    {
        file_put_contents($file, json_encode($data));
    }

    protected function writeToFile()
    {
        $data = $this->getData();
        $newStart = $this->getNewStartDate();

        $data[$this->getName()] = [
            'time_next_start_time' => date('Y-m-d H:i:s', $newStart),
            'time_next_start_timestamp' => $newStart,
            'spend_seconds' => $this->getExecutedTime(),
            'test' => time()
        ];
        //var_dump('new write');
        $this->saveData($this->getDatafilePath(), $data);
    }

    protected function getNewStartDate()
    {
        $currentTimestamp = time();
//        var_dump("ctime $currentTimestamp");
//        var_dump("del " . $this->getDelay());
//        var_dump("ntime ". ($currentTimestamp + $this->getDelay()));
        return $currentTimestamp + $this->getDelay();
    }
}