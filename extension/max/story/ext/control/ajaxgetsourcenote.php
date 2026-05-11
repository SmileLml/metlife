<?php
class myStory extends story
{
    /**
     * Ajax get source note.
     *
     * @access public
     * @return string
     */
    public function ajaxGetSourceNote()
    {
        $reportPairs = $this->loadModel('researchreport')->getPairs();

        $reportItems = array();
        foreach($reportPairs as $id => $name) $reportItems[] = array('value' => $id, 'text' => $name);
        return print(json_encode($reportItems));
    }
}
