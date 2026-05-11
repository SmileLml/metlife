<?php
helper::importControl('action');

class myaction extends action
{
    public function undelete($actionID, $browseType = 'all', $confirmChange = 'no')
    {
        $oldAction = $this->actionZen->checkActionExist($actionID);
        if($oldAction && $oldAction->objectType == 'reporttemplate')
        {
            $template = $this->dao->select('id,lib,module')->from(TABLE_DOC)->where('id')->eq($oldAction->objectID)->fetch();
            if($confirmChange == 'no')
            {
                $isDeleted = $this->dao->select('deleted')->from(TABLE_MODULE)->where('id')->eq($template->module)->fetch('deleted');
                if($isDeleted != '0')
                {
                    $url = $this->createLink('action', 'undelete', "action={$actionID}&browseType={$browseType}&confirmChange=yes");
                    return $this->send(array('result' => 'fail', 'callback' => "zui.Modal.confirm({message: '{$this->lang->action->undeleteReportTemplateTip}', icon: 'icon-exclamation-sign', iconClass: 'warning-pale rounded-full icon-2x'}).then((res) => {if(res) $.ajaxSubmit({url: '{$url}'});});"));
                }
            }
        }

        if($oldAction && $oldAction->objectType == 'weekly')
        {
            $report = $this->dao->select('id,lib,module')->from(TABLE_DOC)->where('id')->eq($oldAction->objectID)->fetch();
            if(!in_array($report->module, array('month', 'week', 'day')) && $confirmChange == 'no')
            {
                $isDeleted = $this->dao->select('deleted')->from(TABLE_MODULE)->where('id')->eq($report->module)->fetch('deleted');
                if($isDeleted != '0')
                {
                    $url = $this->createLink('action', 'undelete', "action={$actionID}&browseType={$browseType}&confirmChange=yes");
                    return $this->send(array('result' => 'fail', 'callback' => "zui.Modal.confirm({message: '{$this->lang->action->undeleteReportTip}', icon: 'icon-exclamation-sign', iconClass: 'warning-pale rounded-full icon-2x'}).then((res) => {if(res) $.ajaxSubmit({url: '{$url}'});});"));
                }
            }
        }

        return parent::undelete($actionID, $browseType, $confirmChange);
    }
}
