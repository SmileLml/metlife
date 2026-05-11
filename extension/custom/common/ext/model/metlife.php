<?php
public function calcWorkDuration($start, $end)
{
    return $this->loadExtension('metlife')->calcWorkDuration($start, $end);
}