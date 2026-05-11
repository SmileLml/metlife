<?php
helper::importControl('testreport');
class myTestreport extends testreport
{
    public function export($objectID = 0, $objectType = 'product', $extra = 0, $orderBy = 'id_desc', $currentObjectID = 0, $currentObjectType = '')
    {
        /* Get execution info and export fields. */
        $allExportFields = $this->config->testreport->exportFields;

        if($_POST)
        {
            $this->loadModel('file');

            /* Create field lists. */
            $fields = $this->post->exportFields ? $this->post->exportFields : explode(',', $allExportFields);

            /* Compatible with the new UI widget. */
            if($this->post->exportFields && str_contains($fields[0], ',')) $fields = explode(',', $fields[0]);
            foreach($fields as $key => $fieldName)
            {
                $fieldName = trim($fieldName);
                $fields[$fieldName] = isset($this->lang->testreport->$fieldName) ? $this->lang->testreport->$fieldName : $fieldName;
                unset($fields[$key]);
            }

            $reports = $this->testreport->getList(($currentObjectType == 'product') ? $currentObjectID : $objectID, $currentObjectType ? $currentObjectType : $objectType, $extra, $orderBy);

            $tasks      = array();
            foreach($reports as $report)
            {
                foreach(explode(',', $report->tasks) as $taskID) $tasks[$taskID] = $taskID;
            }

            $executions     = $this->dao->select('id,name')->from(TABLE_PROJECT)->fetchPairs();
            $tasks          = $this->loadModel('testtask')->getPairsByList($tasks);
            $relatedFiles   = $this->dao->select('id, objectID, pathname, title')->from(TABLE_FILE)->where('objectType')->eq('testreport')->andWhere('objectID')->in(array_keys($reports))->andWhere('extra')->ne('editor')->fetchGroup('objectID');
            $users          = $this->loadModel('user')->getPairs('noletter');
            foreach($reports as $reportID => $report)
            {
                $reports[$reportID]->taskName       = zget($tasks, $reports[$reportID]->tasks);
                $reports[$reportID]->executionName  = zget($executions, $reports[$reportID]->execution);
                $reports[$reportID]->createdBy      = zget($users, $reports[$reportID]->createdBy);
                if(isset($relatedFiles[$reportID]))
                {
                    foreach($relatedFiles[$reportID] as $file)
                    {
                        $fileURL = common::getSysURL() . $this->createLink('file', 'download', "fileID={$file->id}");
                        $reports[$reportID]->files .= html::a($fileURL, $file->title, '_blank') . '<br />';
                    }
                }
            }


            /* Process export data. */
            if($this->config->edition != 'open') list($fields, $reports) = $this->loadModel('workflowfield')->appendDataFromFlow($fields, $reports);

            $this->post->set('fields', $fields);
            $this->post->set('rows', $reports);
            $this->post->set('kind', $this->lang->testreport->common);
            $this->fetch('file', 'export2' . $this->post->fileType, $_POST);
        }

        $this->view->fileName        = $this->lang->testreport->common;
        $this->view->allExportFields = $allExportFields;
        $this->view->customExport    = true;
        $this->view->orderBy         = $orderBy;

        $this->display();
    }
}