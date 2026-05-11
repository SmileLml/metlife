<?php
class workflow extends control
{
    /**
     * Export a flow.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function export($id)
    {
        $workflow = $this->dao->findByID($id)->from(TABLE_WORKFLOW)->fetch();

        if(!empty($_POST))
        {
            $type = $_POST['type'];
            if($type == 'plugin') $this->workflow->exportPlugin($id, $workflow);
            if($type == 'save')   $this->workflow->exportService($id, $workflow->module);

            return print(js::closeModal('parent.parent'));
        }

        $this->view->id       = $id;
        $this->view->workflow = $workflow;
        $this->view->fileName = $this->workflow->getDefaultName($workflow->module);
        $this->view->users    = $this->loadModel('user')->getPairs('noclosed');
        $this->display();
    }
}
