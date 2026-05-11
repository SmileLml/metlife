<?php
helper::importControl('doc');
class mydoc extends control
{
    /**
     * 导出产品空间下的文档。
     * Export documents under the product space.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @param  int    $docID
     * @param  int    $version
     * @param  int    $objectID
     * @access public
     * @return void
     */
    public function product2export($libID, $moduleID = 0, $docID = 0, $version = 0, $objectID = 0)
    {
        /* 从 URL 参数中获取 objectID */
        if($objectID == 0) $objectID = (int)($this->get->objectID ?? 0);

        $lib = $this->doc->getLibByID($libID);

        $chapters = array(
            'listAll'    => $this->lang->doc->export->listAll,
            'selected'   => $this->lang->doc->export->selected,
            'productAll' => $this->lang->doc->export->productAll
        );

        if($libID == 0 && empty($lib))
        {
            list($spaces, $currentSpaceID) = $this->doc->getSpaces('product', $objectID);

            /* 从 spaces 中找到当前产品的信息 */
            $productName = '';
            foreach($spaces as $space)
            {
                if($space['id'] == $objectID)
                {
                    $productName = $space['name'];
                    break;
                }
            }

            $nameSuffix = $this->lang->doc->projectSpaceExportNameSuffix;
            $lib = new stdClass();
            $lib->name = $productName . $nameSuffix;
            $lib->product = $objectID;

            $chapters = array(
                'listAll'    => $this->lang->doc->export->listAll,
                'selected'   => $this->lang->doc->export->selected,
                'spaceAll'   => $this->lang->doc->export->spaceAll,
            );
        }

        if($docID) $this->doc->setDocPOST($docID, $version);
        if($_POST)
        {
            $this->post->set('productID', $lib->product);
            $this->post->set('libID', $libID);
            $this->post->set('module', $moduleID);
            $this->post->set('docID', $this->post->range == 'selected' ? $this->cookie->checkedItem : $docID);
            $this->post->set('range', $this->post->range);
            $this->post->set('kind', 'product');
            $this->post->set('format', $this->post->format);
            $this->post->set('fileName', $this->post->fileName);
            $this->post->set('objectID', $objectID);

            return $this->fetch('file', 'doc2word', $_POST);
        }

        $this->view->docID    = $docID;
        $this->view->data     = $lib;
        $this->view->title    = $this->lang->export;
        $this->view->kind     = 'product';
        $this->view->chapters = $chapters;
        $this->display('doc', 'doc2export');
    }
}
