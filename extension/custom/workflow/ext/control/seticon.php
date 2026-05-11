<?php
class workflow extends control
{
    /**
     * Delete a flow or table.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function setIcon($id)
    {
        if($_POST)
        {
            $this->workflow->setIcon($id);

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => 'reload'));
        }

        $flow = $this->workflow->getByID($id);

        $this->view->title      = $this->lang->workflow->setIcon->common;
        $this->view->flow       = $flow;
        $this->view->editorMode = 'advanced';
        $this->view->icons      = $this->config->workflow->icons;
        $this->display();
    }
}
