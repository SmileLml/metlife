<?php
class myDoc extends doc
{
    /**
     * Ajax get template docs.
     *
     * @param  string $keyword
     * @access public
     * @return void
     */
    public function ajaxGetTemplateDocs($keyword = '')
    {
        $this->app->loadClass('pager', true);
        $pager = new pager(0, 30, 1);

        $docs    = $this->doc->getDocTemplateList(0, 'released', 'isDeliverable_desc,id_asc', $pager, $keyword);
        $docs    = $this->doc->filterPrivDocs($docs, 'template');
        $docList = array();
        foreach($docs as $doc)
        {
            if($doc->deleted) continue;
            $docList[] = array('text' => $doc->title, 'value' => $doc->id, 'docVersion' => $doc->version);
        }

        return $this->send($docList);
    }
}
