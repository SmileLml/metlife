<?php
helper::importControl('story');
class myStory extends story
{
    public function edit($storyID, $kanbanGroup = 'default', $storyType = 'story')
    {
        $this->view->reportPairs = $this->loadModel('researchreport')->getPairs();

        parent::edit($storyID, $kanbanGroup, $storyType);
    }
}
