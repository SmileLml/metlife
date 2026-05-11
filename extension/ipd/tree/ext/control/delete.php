<?php
helper::importControl('tree');
class mytree extends tree
{
    public function delete($moduleID, $confirm = 'no')
    {
        $module = $this->tree->getByID($moduleID);
        if($module->type == 'deliverable')
        {
            $this->app->loadLang('deliverable');
            foreach($this->lang->deliverable->moduleLang as $langCode => $langLabel) $this->lang->tree->{$langCode} = $langLabel;
        }

        return parent::delete($moduleID, $confirm);
    }
}
