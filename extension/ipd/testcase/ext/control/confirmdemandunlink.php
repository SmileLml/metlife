<?php
helper::importControl('testcase');
class myTestcase extends testcase
{
    public function confirmDemandUnlink($objectID = 0, $objectType = '', $extra = '')
    {
        echo $this->fetch('story', 'confirmDemandUnlink', "objectID=$objectID&objectType=$objectType&extra=$extra");
    }
}
