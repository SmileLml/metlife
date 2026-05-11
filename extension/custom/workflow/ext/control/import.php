<?php
class workflow extends control
{
    /**
     * Import flow.
     *
     * @param  int|string $id
     * @access public
     * @return void
     */
    public function import($id = '')
    {
        $files = array();

        $exportPath = $this->workflow->getExportPath();
        if(file_exists($exportPath))
        {
            $files = array_diff(scandir($exportPath), array('..', '.'));
            if(!$files) return $this->send(array('result' => 'fail', 'message' => $this->lang->workflow->tipsNoExportedFile));
        }

        if(!$id)
        {
            $this->view->infoList      = $this->workflow->getInfoListByFiles($files);
            $this->view->sortField     = 'exportDate';
            $this->view->sortDirection = 'desc';

            $this->display('workflow', 'showfiles');
            return true;
        }

        $configs     = $this->workflow->getConfigByFileName($files[$id]);
        $info        = isset($configs['info']) ? $configs['info'] : array();
        $workflow    = !empty($configs['workFlowConfig'])    ? $configs['workFlowConfig']['rows'][0] : array();
        $childTables = !empty($configs['childTablesConfig']) ? $configs['childTablesConfig']['rows'] : array();

        unset($configs['info']);

        $allTables = array(array($workflow['table'], $workflow['module'], 'main'), ...array_map(function($childTable){ return array($childTable['table'], $childTable['module'], 'child'); }, $childTables));

        if($_SERVER['REQUEST_METHOD'] == 'POST')
        {
            $post = fixer::input('post')->get();

            list($result, $message) = $this->workflow->importByUserOperate($configs, $post, $allTables);
            if($result)
            {
                $this->loadModel('action')->create('flowimport', 0, 'import', '', $files[$id]);
                return $this->send(array('result' => 'success', 'message' => $this->lang->workflow->tipsImportSuccess, 'locate' => $this->createLink('workflow', 'browseflow')));
            }
            return $this->send(array('result' => 'fail', 'message' => $this->lang->workflow->tipsImportFail . $message));
        }

        $needUserOperateList = array();
        foreach($allTables as $key => $value)
        {
            list($table, $module) = $value;
            if($this->workflow->checkTableExist($table)) $configs = array_filter($configs, function($config) use($table) { return !(in_array($config['command'], array('create_table', 'create_child_table')) && $config['table'] == $table);});

            $fieldConfigs = $key == 0 ? $configs['fieldConfig'] : $configs[$this->workflow->getChildParamName($key)];
            list($newField, $mapping, $diffFields) = $this->workflow->checkTableField($module, $table, $workflow['buildin'], $fieldConfigs['rows']);

            $needUserOperateList[$table] = array('newField' => $newField, 'mapping' => $mapping, 'diffFields' => $diffFields);
        }

        $this->view->needUserOperateList = $needUserOperateList;
        $this->view->exportInfo          = $info;


        //处理action的布局问题
        $actionConfig = array_filter($configs, function($config){ return $config['table'] == 'TABLE_WORKFLOWACTION';});
        $this->view->actions = !empty($actionConfig) ? reset($actionConfig)['rows'] : array();

        $this->display();
    }
}
