<?php

class azure extends control
{
    /**
     * The azure constructor.
     * @param string $moduleName
     * @param string $methodName
     */
    public function __construct($moduleName = '', $methodName = '')
    {
        parent::__construct($moduleName, $methodName);

        if(!commonModel::hasPriv('instance', 'manage')) $this->loadModel('common')->deny('instance', 'manage', false);

        $this->loadModel('ci')->setMenu();
    }

    /**
     * Create Azure DevOps Server.
     * 
     * @access public
     * @return void
     */
    public function create()
    {
        if($_POST)
        {
            $azure = form::data($this->config->azure->form->create)
                ->add('createdBy', $this->app->user->account)
                ->get();

            $priv = $this->azureZen->checkToken($azure);
            if(is_array($priv)) return $this->send($priv);

            $azureID = $this->loadModel('pipeline')->create($azure);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('azure', $azureID, 'created');
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('space', 'browse')));
        }

        $this->view->title = $this->lang->azure->common . $this->lang->hyphen . $this->lang->azure->lblCreate;
        $this->display();
    }

    /**
     * 删除一条azure记录。
     * Delete a azure.
     *
     * @param  int    $azureID
     * @access public
     * @return void
     */
    public function delete($azureID)
    {
        $oldAzure = $this->loadModel('pipeline')->getByID($azureID);
        $actionID = $this->pipeline->deleteByObject($azureID, 'azure');
        if(!$actionID)
        {
            $response['result']   = 'fail';
            $response['callback'] = sprintf('zui.Modal.alert("%s");', $this->lang->pipeline->delError);

            return $this->send($response);
        }

        $azure   = $this->azure->getByID($azureID);
        $changes = common::createChanges($oldAzure, $azure);
        $this->loadModel('action')->logHistory($actionID, $changes);

        $response['load']   = $this->createLink('space', 'browse');
        $response['result'] = 'success';
        return $this->send($response);
    }

    /**
     * Edit a azure.
     *
     * @param  int    $azureID
     * @access public
     * @return void
     */
    public function edit($azureID)
    {
        $oldAzure = $this->loadModel('pipeline')->getByID($azureID);

        if($_POST)
        {
            $azure = form::data($this->config->azure->form->edit)
                ->add('editedBy', $this->app->user->account)
                ->get();

            $priv = $this->azureZen->checkToken($azure, $azureID);
            if(is_array($priv)) return $this->send($priv);

            $this->pipeline->update($azureID, $azure);
            $azure = $this->azure->getByID($azureID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action');
            $actionID = $this->action->create('azure', $azureID, 'edited');
            $changes  = common::createChanges($oldAzure, $azure);
            $this->action->logHistory($actionID, $changes);
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title = $this->lang->azure->common . $this->lang->hyphen . $this->lang->azure->edit;
        $this->view->azure = $oldAzure;

        $this->display();
    }
}
