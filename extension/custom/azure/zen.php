<?php

class azureZen extends azure
{
    /**
     * 检查azure服务器的token是否有效。
     * Check post token has admin permissions.
     *
     * @param  object    $azure
     * @param  int       $azureID
     * @access public
     * @return array|bool
     */
    public function checkToken($azure, $azureID = 0)
    {
        $this->dao->update('azure')->data($azure)
            ->batchCheck(empty($azureID) ? $this->config->azure->create->requiredFields : $this->config->azure->edit->requiredFields, 'notempty')
            ->batchCheck("url", 'URL');
        if(dao::isError()) return array('result' => 'fail', 'message' => dao::getError());

        if(strpos($azure->url, 'http') !== 0) return array('result' => 'fail', 'message' => array('url' => array($this->lang->azure->hostError)));

        $existAzure = $this->dao->select('*')->from(TABLE_PIPELINE)
            ->where("type='azure' and (name='{$azure->name}' or url='{$azure->url}')")
            ->andWhere('deleted')->eq('0')
            ->beginIF(!empty($azureID))->andWhere('id')->ne($azureID)->fi()
            ->fetch();

        if(isset($existAzure->name) && $existAzure->name == $azure->name) return array('result' => 'fail', 'message' => $this->lang->azure->nameRepeatError);
        if(isset($existAzure->url)  && strtolower($existAzure->url) == strtolower($azure->url)) return array('result' => 'fail', 'message' => $this->lang->azure->urlRepeatError);

        $result = $this->azure->checkTokenAccess($azure->url, $azure->token);

        if($result['result'] == false) return array('result' => 'fail', 'message' => $result['message']);

        return true;
    }
}
