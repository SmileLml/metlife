<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 添加本地文件知识。
     * Add local file knowledge.
     *
     * @param  int    $lib 知识库ID
     * @access public
     */
    public function createFileKnowledge($lib)
    {
        if(!common::hasPriv('ai', 'createknowledge')) $this->loadModel('common')->deny('ai', 'createknowledge', false);

        if($_FILES)
        {
            if(empty($_FILES['files']['name'][0])) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->tips->emptyFile));

            $files  = $this->loadModel('file')->saveUpload('aiknowledge', 0);
            $fileID = array_keys($files)[0];

            $knowledge = new stdclass();
            $knowledge->lib         = $lib;
            $knowledge->type        = 'file';
            $knowledge->file        = $fileID;
            $knowledge->title       = $files[$fileID];
            $knowledge->contentType = (substr($files[$fileID], -3) === '.md') ? 'markdown' : 'text';
            $knowledge->createdBy   = $this->app->user->account;
            $knowledge->createdDate = helper::now();

            $contentID = $this->ai->createKnowledge($knowledge);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $url = $this->createLink('ai', 'knowledgelibview', "id={$lib}&type=file&contentId={$contentID}");
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => $url));
        }

        $this->display();
    }
}
