<?php
helper::importControl('doc');
class mydoc extends control
{
    /**
     * 导出项目空间下的文档。
     * Export documents in project space.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @param  int    $docID
     * @param  int    $version
     * @param  int    $objectID
     * @access public
     * @return void
     */
    public function project2export($libID, $moduleID = 0, $docID = 0, $version = 0, $objectID = 0)
    {
        /* 从 URL 参数中获取 objectID */
        if($objectID == 0) $objectID = (int)($this->get->objectID ?? 0);

        $lib = $this->doc->getLibByID($libID);

        $chapters = array(
            'listAll'    => $this->lang->doc->export->listAll,
            'selected'   => $this->lang->doc->export->selected,
            'projectAll' => $this->lang->doc->export->projectAll
        );

        if($libID == 0 && empty($lib))
        {
            list($spaces, $currentSpaceID) = $this->doc->getSpaces('project', $objectID);

            /* 从 spaces 中找到当前项目的信息 */
            $projectName = '';
            foreach($spaces as $space)
            {
                if($space['id'] == $objectID)
                {
                    $projectName = $space['name'];
                    break;
                }
            }

            $nameSuffix = $this->lang->doc->projectSpaceExportNameSuffix;
            $lib = new stdClass();
            $lib->name = $projectName . $nameSuffix;
            $lib->project = $objectID;

            $chapters = array(
                'listAll'    => $this->lang->doc->export->listAll,
                'selected'   => $this->lang->doc->export->selected,
                'spaceAll'   => $this->lang->doc->export->spaceAll,
            );
        }

        if($docID) $this->doc->setDocPOST($docID, $version);
        if($_POST)
        {
            $projectID = $lib->project;
            if(empty($lib->project) and $lib->execution)
            {
                $execution = $this->loadModel('execution')->getById($lib->execution);
                $projectID = $execution->project;
            }
            $this->post->set('projectID', $projectID);
            $this->post->set('libID', $libID);
            $this->post->set('module', $moduleID);
            $this->post->set('docID', $this->post->range == 'selected' ? $this->cookie->checkedItem : $docID);
            $this->post->set('range', $this->post->range);
            $this->post->set('kind', 'project');
            $this->post->set('format', $this->post->format);
            $this->post->set('fileName', $this->post->fileName);
            $this->post->set('objectID', $objectID);

            return $this->fetch('file', 'doc2word', $_POST);
        }

        $this->view->docID    = $docID;
        $this->view->data     = $lib;
        $this->view->title    = $this->lang->export;
        $this->view->kind     = 'project';
        $this->view->chapters = $chapters;
        $this->display('doc', 'doc2export');
    }
}
