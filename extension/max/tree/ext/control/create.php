<?php
helper::importControl('tree');
class mytree extends tree
{
    public function create($rootID, $viewType)
    {
        if($viewType == 'deliverable')
        {
            $this->app->loadLang('deliverable');
            foreach($this->lang->deliverable->moduleLang as $langCode => $langLabel) $this->lang->tree->{$langCode} = $langLabel;
        }

        return parent::create($rootID, $viewType);
    }
}
