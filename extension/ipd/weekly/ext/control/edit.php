<?php
class myWeekly extends weekly
{
    /**
     * 编辑报告。
     * Edit report.
     *
     * @param  int    $reportID
     * @access public
     * @return void
     */
    public function edit($reportID)
    {
        $report = $this->loadModel('doc')->fetchByID($reportID);
        $this->loadModel('project')->setMenu($report->project);
        if($_POST)
        {
            $data = form::data()
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', helper::now())
                ->get();

            $result = $this->doc->update($reportID, $data);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('reporttemplate')->updateBlockContentFromSession();

            $changes = $result['changes'];
            $files   = $result['files'];
            if($this->post->comment != '' || !empty($changes) || !empty($files))
            {
                $action = 'Commented';
                if(!empty($changes))
                {
                    $newType = $_POST['status'];
                    if($report->status == 'draft' && $newType == 'normal') $action = 'releasedDoc';
                    if($report->status == $newType) $action = 'Edited';
                    if($newType == 'draft') $action = 'savedDraft';
                }

                $fileAction = '';
                if(!empty($files)) $fileAction = $this->lang->addFiles . implode(',', $files) . "\n";
                $actionID = $this->loadModel('action')->create('weekly', $reportID, $action, $fileAction . $this->post->comment);
                if(!empty($changes) && !empty($actionID)) $this->action->logHistory($actionID, $changes);
            }

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->createLink('weekly', 'view', "reportID={$reportID}"), 'newDoc' => $this->doc->fetchByID($reportID)));
        }

        $this->loadModel('reporttemplate');
        $fields        = $this->loadModel('workflowfield')->getFieldPairs('project', '1', false);
        $properties    = array();
        foreach($fields as $fieldKey => $fieldName)
        {
            if(strpos($this->config->reporttemplate->skipProjectFields, ",{$fieldKey},") !== false)
            {
                unset($fields[$fieldKey]);
                continue;
            }
            $properties["property_{$fieldKey}"] = $fieldKey;
        }
        $this->session->set('blockContents', array());

        $this->view->title      = $report->title;
        $this->view->projectID  = $report->project;
        $this->view->project    = $this->project->fetchByID($report->project);
        $this->view->report     = $report;
        $this->view->mode       = 'edit';
        $this->view->users      = $this->loadModel('user')->getPairs('noletter|noclosed');
        $this->view->fields     = $fields;
        $this->view->properties = $this->reporttemplate->getPropertyValues($properties, $report->project);
        $this->view->userList   = $this->loadModel('reporttemplate')->getUserList();
        $this->display('weekly', 'docviewer');
    }
}
