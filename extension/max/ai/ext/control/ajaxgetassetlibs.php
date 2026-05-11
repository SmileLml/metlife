<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax获取资产库列表
     * Ajax get asset list
     *
     * @access public
     * @return void
     */
    public function ajaxGetAssetLibs($assetType)
    {
        /* 用例库 */
        if($assetType === 'case')
        {
            $libs = $this->loadModel('caselib')->getPairs();
        }
        else
        {
            $libs = $this->loadModel('assetlib')->getPairs($assetType);
        }

        $items = array();
        foreach($libs as $value => $text) $items[] = ['text' => $text, 'value' => $value];
        return $this->send($items);
    }
}
