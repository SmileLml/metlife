<?php
helper::importControl('testtask');
class myTesttask extends testtask
{
        /**
     * 导出任务数据。
     * get data to export.
     *
     * @param  int    $executionID
     * @param  string $orderBy
     * @param  string $type     browse type, such as: all,unclosed,assignedtome,myinvolved,assignedbyme,needconfirm,etc
     * @access public
     * @return void
     */
    public function export($objectID = 0, $branch = '0', $type = 'local,totalStatus', $orderBy = 'id_desc', $beginTime = '', $endTime = '', $productID = 0)
    {
        /* Get execution info and export fields. */
        $allExportFields = $this->config->testtask->exportFields;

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
                $fields[$fieldName] = isset($this->lang->testtasks->$fieldName) ? $this->lang->testtasks->$fieldName : $fieldName;
                unset($fields[$key]);
            }

            $sort      = common::appendOrder($orderBy);
            /* Get tasks. */
            if($type == 'execution')
            {
                $testtasks = $this->testtask->getExecutionTasks($objectID, $productID, 'execution', 'product_asc,' . $sort);
            }
            elseif($type == 'project')
            {
                $testtasks = $this->testtask->getProjectTasks($objectID, $productID, $orderBy);
            }
            else
            {
                $testtasks = $this->testtask->getProductTasks($objectID, $branch, $type, $beginTime, $endTime, $sort);
            }

            $relatedFiles   = $this->dao->select('id, objectID, pathname, title')->from(TABLE_FILE)->where('objectType')->eq('testtask')->andWhere('objectID')->in(array_keys($testtasks))->andWhere('extra')->ne('editor')->fetchGroup('objectID');
            $users          = $this->loadModel('user')->getPairs('noletter');
            foreach($testtasks as $testtaskID => $testtask)
            {
                $testtasks[$testtaskID]->owner     = zget($users, $testtasks[$testtaskID]->owner);
                $testtasks[$testtaskID]->createdBy = zget($users, $testtasks[$testtaskID]->createdBy);
                $testtasks[$testtaskID]->status    = zget($this->lang->testtask->statusList, $testtasks[$testtaskID]->status);
                if(isset($relatedFiles[$testtaskID]))
                {
                    foreach($relatedFiles[$testtaskID] as $file)
                    {
                        $fileURL = common::getSysURL() . $this->createLink('file', 'download', "fileID={$file->id}");
                        $testtasks[$testtaskID]->files .= html::a($fileURL, $file->title, '_blank') . '<br />';
                    }
                }
            }


            /* Process export data. */
            if($this->config->edition != 'open') list($fields, $testtasks) = $this->loadModel('workflowfield')->appendDataFromFlow($fields, $testtasks);

            $this->post->set('fields', $fields);
            $this->post->set('rows', $testtasks);
            $this->post->set('kind', $this->lang->testtask->common);
            $this->fetch('file', 'export2' . $this->post->fileType, $_POST);
        }

        $this->view->fileName        = $this->lang->testtask->common;
        $this->view->allExportFields = $allExportFields;
        $this->view->customExport    = true;
        $this->view->orderBy         = $orderBy;
        $this->view->type            = $type;

        $this->display();
    }
}