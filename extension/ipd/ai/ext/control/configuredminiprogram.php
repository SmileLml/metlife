<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Configured a mini program.
     *
     * @param string $appID
     * @access public
     * @return void
     */
    public function configuredMiniProgram($appID)
    {
        $this->lang->aiapp->menu->generalAgent['subModule'] = 'ai';
        if(!common::hasPriv('ai', 'editMiniProgram') && !common::hasPriv('ai', 'createMiniProgram')) $this->loadModel('common')->deny('ai', 'createMiniProgram', false);

        $zaiConfig = $this->loadModel('zai')->getSetting();
        $hasZaiConfig = !empty($zaiConfig);

        if($_SERVER['REQUEST_METHOD'] === 'POST')
        {
            $input = file_get_contents('php://input');
            $data = json_decode($input);

            if(json_last_error() !== JSON_ERROR_NONE)
            {
                return $this->sendError('JSON解析失败: ' . json_last_error_msg());
            }

            if(!is_object($data))
            {
                return $this->sendError('无效的数据格式');
            }

            $toPublish = $data->toPublish;
            $this->ai->saveMiniProgramFields($appID, $data);
            if($toPublish == '1') $this->ai->publishMiniProgram($appID, '1');
            return $this->sendSuccess(array());
        }

        $program = $this->ai->getMiniProgramByID($appID);
        if(empty($program)) return $this->sendError($this->lang->ai->noMiniProgram);

        $knowledgeLibIds = [];
        if(!empty($program->knowledgeLib)) $knowledgeLibIds = explode(',', $program->knowledgeLib);

        $knowledgeLibs = (empty($knowledgeLibIds)) ? [] : $this->ai->getKnowledgeLibsByIDs($knowledgeLibIds);

        $this->view->currentFields = $this->ai->getMiniProgramFields($appID);
        $this->view->knowledgeLibs = $knowledgeLibs;
        $this->view->currentPrompt = $program->prompt;
        $this->view->hasZaiConfig  = $hasZaiConfig;
        $this->view->title         = $this->lang->ai->miniPrograms->common;
        $this->view->appID         = $appID;
        $this->display();
    }
}
