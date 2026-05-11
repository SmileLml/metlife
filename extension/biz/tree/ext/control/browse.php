<?php
helper::importControl('tree');
class mytree extends tree
{
    public function browse($rootID, $viewType, $currentModuleID = 0, $branch = 'all', $from = '')
    {
        if((!empty($this->app->user->feedback) or $this->cookie->feedbackView) and $viewType != 'doc') die();
        if($this->app->tab == 'feedback')
        {
            if($viewType == 'feedback') $this->lang->feedback->menu->browse['subModule'] = 'tree';
            if($viewType == 'ticket')   $this->lang->feedback->menu->ticket['subModule'] = 'tree';
        }

        if(in_array($this->config->edition, array('max', 'ipd')) && $viewType == 'deliverable')
        {
            $this->app->loadLang('deliverable');
            foreach($this->lang->deliverable->moduleLang as $langCode => $langLabel) $this->lang->tree->{$langCode} = $langLabel;
            $this->view->groupID = $rootID;
        }

        return parent::browse($rootID, $viewType, $currentModuleID, $branch, $from);
    }
}
