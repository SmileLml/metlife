<?php
helper::importControl('task');
class myTask extends task
{
    public function confirmDemandUnlink($objectID = 0, $objectType = '', $extra = '')
    {
        echo $this->fetch('story', 'confirmDemandUnlink', "objectID=$objectID&objectType=$objectType&extra=$extra");
    }
}
