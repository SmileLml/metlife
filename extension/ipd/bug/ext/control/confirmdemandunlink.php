<?php
helper::importControl('bug');
class myTask extends bug
{
    public function confirmDemandUnlink($objectID = 0, $objectType = '', $extra = '')
    {
        echo $this->fetch('story', 'confirmDemandUnlink', "objectID=$objectID&objectType=$objectType&extra=$extra");
    }
}
