<?php
class myDoc extends doc
{
    /**
     * Ajax get deliverable docs.
     *
     * @param  string $keyword
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxGetDeliverableDocs($keyword = '', $projectID = 0)
    {
        $excludeDocs = $this->dao->select('doc')->from(TABLE_PROJECTDELIVERABLE)->where('doc')->ne('0')->fetchPairs();
        $docs = $this->dao->select('t1.*')->from(TABLE_DOC)->alias('t1')
            ->leftJoin(TABLE_DOCACTION)->alias('t2')->on('t1.id = t2.doc')
            ->leftJoin(TABLE_DOCLIB)->alias('t3')->on('t1.lib = t3.id')
            ->where('t1.vision')->eq($this->config->vision)
            ->andWhere('t1.status')->eq('normal')
            ->beginIF($excludeDocs)->andWhere('t1.id')->notIn($excludeDocs)->fi()
            ->beginIF($keyword)->andWhere('t1.title')->like("%$keyword%")->fi()
            ->andWhere('t1.templateType')->eq('')
            ->andWhere('t1.deleted')->eq(0)
            ->andWhere('t1.type')->notIN($this->config->doc->notArticleType)
            ->andWhere('t3.deleted')->eq(0)
            ->andWhere('t3.project')->eq($projectID)
            ->orderBy('t2.date_desc')
            ->fetchAll('id', false);

        $docs = $this->doc->batchCheckPrivDoc($docs);

        $docList = array();
        foreach($docs as $doc) $docList[] = array('text' => $doc->title, 'value' => $doc->id, 'docVersion' => $doc->version);

        return $this->send($docList);
    }
}
