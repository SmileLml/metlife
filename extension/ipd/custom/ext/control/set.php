<?php
helper::importControl('custom');
class myCustom extends custom
{
    public function set($module = 'story', $field = 'priList', $lang = '')
    {
        if(($this->config->edition == 'max' || $this->config->edition == 'ipd') && ($module == 'program' && $field == 'priList')) $field = 'unitList';

        if($module == 'feedback' && $field == 'review')
        {
            if(strtolower($this->server->request_method) == "post")
            {
                if($this->post->needReview)  $data = fixer::input('post')->join('forceNotReview', ',')->remove('forceReview')->get();
                if(!$this->post->needReview) $data = fixer::input('post')->join('forceReview', ',')->remove('forceNotReview')->get();

                $data->reviewer = trim($data->reviewer);
                $this->loadModel('setting')->setItems("system.feedback@{$this->config->vision}", $data);

                if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('custom', 'set', "module=$module&field=$field&lang=" . str_replace('-', '_', isset($this->config->langs[$lang]) ? $lang : 'all'))));
            }

            $this->app->loadLang('feedback');
            $this->app->loadLang('product');
            $this->app->loadConfig('feedback');

            $feedbackManager = array('feedbackmanager' => $this->lang->product->FM);
            $users           = $this->loadModel('user')->getPairs('noclosed|nodeleted');

            $this->view->users          = array_merge($feedbackManager, $users);
            $this->view->needReview     = zget($this->config->feedback, 'needReview', 0);
            $this->view->forceReview    = zget($this->config->feedback, 'forceReview', '');
            $this->view->forceNotReview = zget($this->config->feedback, 'forceNotReview', '');
            $this->view->reviewer       = zget($this->config->feedback, 'reviewer', '');
        }

        /* 项目流程下的检查单分类的特殊处理。 */
        if(($this->config->edition == 'max' || $this->config->edition == 'ipd') && $module == 'reviewcl')
        {
            $this->view->groupID = (int)$field;

            $this->app->loadLang('reviewcl');
            $group        = $this->custom->fetchByID((int)$field, 'workflowgroup');
            $categoryType = !empty($group->projectModel) && $group->projectModel == 'waterfallplus' ? 'waterfallplusCategoryList' : 'waterfallCategoryList';
            $field        = $field . 'CategoryList';
            if(empty($this->lang->reviewcl->$field)) $this->lang->reviewcl->$field = $this->lang->reviewcl->{$categoryType};
            $this->config->custom->canAdd['reviewcl'] = $field;

            $this->lang->custom->reviewcl = new stdclass();
            $this->lang->custom->reviewcl->fields[$field] = $this->lang->custom->reviewclCategory;
        }

        parent::set($module, $field, $lang);
    }
}
