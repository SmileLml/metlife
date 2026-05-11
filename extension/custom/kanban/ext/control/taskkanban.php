<?php
helper::importControl('kanban');
class myKanban extends kanban
{
    /**
     * Show the task kanban by conditions.
     *
     * @param  string $type
     * @param  string $objectID
     * @param  string $subStatus
     * @param  string $begin
     * @param  string $end
     * @param  string $taskName
     * @access public
     * @return void
     */
    public function taskKanban($type = 'program', $objectID = '', $subStatus = '', $begin = '', $end = '', $taskName = '')
    {
        if($objectID == 'objectIDParams') $objectID = $this->session->objectIDParams;
        if($begin)     $begin     = date(DT_DATE1, strtotime($begin));
        if($end)       $end       = date(DT_DATE1, strtotime($end));
        if($objectID)  $objectID  = urldecode(helper::safe64Decode($objectID));
        if($subStatus) $subStatus = urldecode(helper::safe64Decode($subStatus));
        if($taskName)  $taskName  = urldecode(helper::safe64Decode($taskName));
        if(0 && common::hasPriv('kanban', 'editTaskKanban'))
        {
            $actions  = '';
            $actions .= "<div class='btn-group'>";
            $actions .= html::a(helper:: createLink('kanban', 'editTaskKanban', '', '', true), '<i class="icon icon-edit"></i> ' . $this->lang->kanban->edit, '', "class='iframe btn btn-link' data-width=40%");
            $actions .= "</div>";

            $this->lang->headerActions = $actions;
        }

        $objects = array();
        if($type == 'program')
        {
            $objects = $this->loadModel('program')->getParentPairs('', 'noclosed', false);
            unset($objects[0]);
            if($objectID === '') $objectID = 'all';
        }
        elseif($type == 'project')
        {
            $objects = $this->loadModel('project')->getPairsByModel('all', 0, 'noclosed');
            if($objectID === '') $objectID = 'all';
        }
        elseif($type == 'dept')
        {
            $objects = $this->loadModel('dept')->getOptionMenu();
            $objects[0] = $this->lang->taskkanban->noDept;
            if($objectID === '') $objectID = $this->app->user->dept;
        }
        elseif($type == 'channel')
        {
            $objects = $this->kanban->getWorkFlowFieldOptions('task', 'channel', 'select');
            if($objectID === '') $objectID = 'all';
        }
        else
        {
            $objects = array('allMetlifeUser' => $this->lang->taskkanban->allUser) + $this->loadModel('user')->getPairs('noclosed|noletter');
            unset($objects['']);
            if($objectID === '') $objectID = $this->app->user->account;
        }
        $begin = $begin ? $begin : helper::today();
        $end   = $end ? $end : helper::today();

        $this->view->title           = $this->lang->kanban->taskKanban;
        $this->view->type            = $type;
        $this->view->objectID        = $objectID;
        $this->view->chosenSubStatus = $subStatus;
        $this->view->begin           = $begin;
        $this->view->end             = $end;
        $this->view->objects         = $type != 'user' ? array('all' => $this->lang->all . $this->lang->taskkanban->tabList[$type]) + $objects : $objects;
        $this->view->subStatusList   = $this->kanban->getAllSubStatus();
        $this->view->taskName        = $taskName;
        $this->view->kanbanData      = $this->kanban->getTaskKanbanData($type, $objectID, $subStatus, $begin, $end, $taskName);
        $this->display();
    }
}
