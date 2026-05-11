<?php
helper::importControl('doc');
class mydoc extends control
{
    /**
     * 导出团队空间下的文档。
     * Export documents in team space.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @param  int    $docID
     * @param  int    $version
     * @param  int    $objectID
     * @access public
     * @return void
     */
    public function custom2export($libID, $moduleID = 0, $docID = 0, $version = 0, $objectID = 0)
    {
        /* 从 URL 参数中获取 objectID */
        if($objectID == 0) $objectID = (int)($this->get->objectID ?? 0);

        $custom = $this->doc->getLibByID($libID);

        $chapters = array(
            'listAll'  => $this->lang->doc->export->listAll,
            'selected' => $this->lang->doc->export->selected,
        );

        if($libID == 0 && empty($custom))
        {
            list($spaces, $currentSpaceID) = $this->doc->getSpaces('custom', $objectID);

            /* 从 spaces 中找到当前空间的信息 */
            $spaceName = '';
            foreach($spaces as $space)
            {
                if($space['id'] == $objectID)
                {
                    $spaceName = $space['name'];
                    break;
                }
            }

            $nameSuffix = $this->lang->doc->projectSpaceExportNameSuffix;
            $custom = new stdClass();
            $custom->name = $spaceName . $nameSuffix;

            $chapters = array(
                'listAll'  => $this->lang->doc->export->listAll,
                'selected'   => $this->lang->doc->export->selected,
                'spaceAll'   => $this->lang->doc->export->spaceAll,
            );
        }

        if($docID) $this->doc->setDocPOST($docID, $version);
        if($_POST)
        {
            $this->post->set('libID', $libID);
            $this->post->set('module', $moduleID);
            $this->post->set('docID', $this->post->range == 'selected' ? $this->cookie->checkedItem : $docID);
            $this->post->set('range', $this->post->range);
            $this->post->set('kind', 'custom');
            $this->post->set('format', $this->post->format);
            $this->post->set('fileName', $this->post->fileName);
            $this->post->set('objectID', $objectID);

            return $this->fetch('file', 'doc2word', $_POST);
        }

        $this->view->docID    = $docID;
        $this->view->data     = $custom;
        $this->view->title    = $this->lang->export;
        $this->view->kind     = 'custom';
        $this->view->chapters = $chapters;

        $this->display('doc', 'doc2export');
    }
}
