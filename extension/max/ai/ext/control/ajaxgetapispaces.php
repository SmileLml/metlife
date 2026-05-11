<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax获取API空间列表
     * Ajax get API space list
     *
     * @access public
     * @return void
     */
    public function ajaxGetApiSpaces($type)
    {
        $spaces = $type == 'product' ? $this->loadModel('product')->getList(0, 'all', 0, 0, 0) : $this->loadModel('project')->getListByCurrentUser();
        $items  = array();
        foreach($spaces as $space) $items[] = array('text' => $space->name, 'value' => $space->id);

        return $this->send($items);
    }
}
