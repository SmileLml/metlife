<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax获取文档库列表
     * Ajax get document list
     *
     * @access public
     * @return void
     */
    public function ajaxGetDocLibs($space, $id = 0, $type = '')
    {
        $this->loadModel('doc');
        if($space == 'api')
        {
            $libs = $this->dao->select('*')->from(TABLE_DOCLIB)
                ->where('deleted')->eq(0)
                ->andWhere('vision')->eq($this->config->vision)
                ->andWhere('type')->eq('api')
                ->beginIF($type != 'nolink')->andWhere($type)->eq($id)->fi()
                ->beginIF($type == 'nolink')->andWhere('product')->eq(0)->andWhere('project')->eq(0)->andWhere('execution')->eq(0)->fi()
                ->orderBy('id_desc')
                ->fetchAll('id', false);
        }
        else
        {
            $libs = $this->doc->getLibsOfSpace($space, $id);
        }

        $items = array();
        foreach($libs as $lib) $items[] = array('text' => $lib->name, 'value' => $lib->id);
        return $this->send($items);
    }
}
