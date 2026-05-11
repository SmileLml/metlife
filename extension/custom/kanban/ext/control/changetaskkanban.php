<?php
helper::importControl('kanban');
class myKanban extends kanban
{
    public function changeTaskKanban($taskId)
    {
        $changeNeddDiscuss =  $this->kanban->changeTaskNeedDiscuss($taskId);
        echo  json_encode(array('result' => 'success' , 'changeNeddDiscuss' => $changeNeddDiscuss));
    }
}
