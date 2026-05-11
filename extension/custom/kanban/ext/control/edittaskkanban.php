<?php
helper::importControl('kanban');
class myKanban extends kanban
{
    public function editTaskKanban()
    {
        if($_POST)
        {
            $this->loadModel('setting')->setItem('system.kanban.showHiddenCol', $this->post->showHiddenCol);
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => 'parent'));
        }

        $this->display();
    }
}
