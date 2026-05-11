<?php
/**
 * The control file of reporttemplate module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2025 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Shujie Tian <tianshujie@chandao.com>
 * @package     reporttemplate
 * @link        https://www.zentao.net
 */
class reporttemplate extends control
{
    /**
     * 报告模板列表。
     * Report template list.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @param  int    $docID
     * @param  string $orderBy
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @param  string $mode
     * @access public
     * @return void
     */
    public function browse($libID = 0, $moduleID = 0, $docID = 0, $orderBy = 'id_desc', $recPerPage = 20, $pageID = 1, $mode = 'list')
    {
        /* 添加内置的范围。*/
        /* Add the built-in scopes. */
        if(empty($libID)) $libID = $this->reporttemplate->addBuiltInScopes();

        $this->loadModel('doc');

        $this->view->title      = $this->lang->reporttemplate->browse;
        $this->view->libID      = $libID;
        $this->view->moduleID   = $moduleID;
        $this->view->docID      = $docID;
        $this->view->orderBy    = $orderBy;
        $this->view->mode       = $mode;
        $this->view->recPerPage = $recPerPage;
        $this->view->pageID     = $pageID;
        $this->view->fields     = $this->loadModel('workflowfield')->getFieldPairs('project', '1', false);
        $this->view->users      = $this->loadModel('user')->getPairs('noclosed,noletter');
        $this->view->userList   = $this->reporttemplate->getUserList();

        $this->display();
    }

    /**
     * 创建报告模板。
     * Create a report template.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function create($libID = 0, $moduleID = 0)
    {
        if($_POST)
        {
            $now  = helper::now();
            $data = form::data($this->config->reporttemplate->form->create)
                ->setDefault('addedBy', $this->app->user->account)
                ->setDefault('addedDate', $now)
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', $now)
                ->setIF($this->post->acl == 'open', 'groups', '')
                ->setIF($this->post->acl == 'open', 'users', '')
                ->setIF($this->post->allProject == 'on', 'objects', 'all')
                ->get();
            if(!empty($data->objects) && $data->objects != 'all') $data->objects = ",{$data->objects},";

            $docResult = $this->loadModel('doc')->create($data);
            if(!$docResult || dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $docID = $docResult['id'];
            $files = zget($docResult, 'files', '');

            $fileAction = '';
            if(!empty($files)) $fileAction = $this->lang->addFiles . implode(',', $files) . "\n";

            $this->loadModel('action')->create('reportTemplate', $docID, 'Created', $fileAction, '', '', false);

            if($this->viewType == 'json') return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'id' => $docID));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => $this->createLink('reporttemplate', 'edit', "docID={$docID}")));
        }

        echo $this->fetch('reporttemplate', 'ajaxSetBasic', "libID={$libID}&moduleID={$moduleID}&docID=0&mode=create");
    }

    /**
     * Edit a report template.
     *
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function edit($templateID)
    {
        $template = $this->loadModel('doc')->fetchByID($templateID);
        if($_POST)
        {
            $data = form::data($this->config->reporttemplate->form->edit)
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', helper::now())
                ->get();

            $result = $this->doc->update($templateID, $data);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->reporttemplate->updateBlockContentFromSession();

            $changes = $result['changes'];
            $files   = $result['files'];
            if($this->post->comment != '' || !empty($changes) || !empty($files))
            {
                $action = 'Commented';
                if(!empty($changes))
                {
                    $newType = $_POST['status'];
                    if($template->status != 'normal' && $newType == 'normal') $action = 'releasedDoc';
                    if($template->status == $newType) $action = 'Edited';
                    if($newType == 'draft') $action = 'savedDraft';
                }

                $fileAction = '';
                if(!empty($files)) $fileAction = $this->lang->addFiles . implode(',', $files) . "\n";
                $actionID = $this->loadModel('action')->create('reportTemplate', $templateID, $action, $fileAction . $this->post->comment);
                if(!empty($changes) && !empty($actionID)) $this->action->logHistory($actionID, $changes);
            }

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->createLink('reporttemplate', 'view', "templateID={$templateID}"), 'newDoc' => $this->doc->fetchByID($templateID)));
        }

        $this->session->set('blockContents', array());
        echo $this->fetch('reporttemplate', 'browse', "libID={$template->lib}&moduleID={$template->module}&docID={$templateID}&order=id_desc&recPerPage=20&pageID=1&mode=edit");
    }

    /**
     * Report template detail.
     *
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function view($templateID)
    {
        $template = $this->loadModel('doc')->fetchByID($templateID);
        if(!$this->reporttemplate->checkPrivTemplate($template))
        {
            $errorMessage = $this->lang->doc->accessDenied;
            return $this->sendError($errorMessage, inlink('browse'));
        }

        echo $this->fetch('reporttemplate', 'browse', "libID={$template->lib}&moduleID={$template->module}&docID={$templateID}&order=id_desc&recPerPage=20&pageID=1&mode=view");
    }

    /**
     * 删除一个报告模板。
     * Delete a report template.
     *
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function delete($templateID)
    {
        $this->reporttemplate->deleteTemplate($templateID);

        /* Delete template files. */
        $files = $this->loadModel('file')->getByObject('reportTemplate', $templateID);
        if($files) $this->loadModel('doc')->deleteFiles(array_keys($files));

        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
        return $this->sendSuccess(array('load' => true));
    }

    /**
     * 添加报告模板分类。
     * Add report template category.
     *
     * @param  int    $scopeID
     * @access public
     * @return void
     */
    public function addCategory($scopeID = 0)
    {
        if(!empty($_POST))
        {
            $this->lang->reporttemplate->name = $this->lang->reporttemplate->categoryName;
            $moduleData = form::data($this->config->reporttemplate->form->addCategory)
                ->setDefault('type', 'reportTemplate')
                ->setDefault('path', '')
                ->setDefault('grade', 1)
                ->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->reporttemplate->addCategory($moduleData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $scopeList  = $this->reporttemplate->getScopes();
        $scopeItems = array();
        foreach($scopeList as $scope) $scopeItems[] = array('value' => $scope->id, 'text' => $scope->name);

        $this->view->scopeID    = $scopeID;
        $this->view->scopeItems = $scopeItems;
        $this->display();
    }

    /**
     * 编辑报告模板分类。
     * Edit report template category.
     *
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function editCategory($moduleID = 0)
    {
        if(!empty($_POST))
        {
            $this->lang->reporttemplate->name = $this->lang->reporttemplate->categoryName;
            $moduleData = form::data($this->config->reporttemplate->form->editCategory)->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->reporttemplate->updateCategory($moduleID, $moduleData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $scopeList  = $this->reporttemplate->getScopes();
        $scopeItems = array();
        foreach($scopeList as $scope) $scopeItems[] = array('value' => $scope->id, 'text' => $scope->name);

        $this->view->category   = $this->reporttemplate->fetchByID($moduleID, 'module');
        $this->view->scopeItems = $scopeItems;
        $this->display();
    }

    /**
     * 删除报告模板分类。
     * Delete report template category.
     *
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function deleteCategory($moduleID = 0)
    {
        $this->reporttemplate->deleteCategory($moduleID);
        $this->loadModel('action')->create('reporttemplatecategory', $moduleID, 'deleted', '', 1);
        return $this->sendSuccess(array('load' => true));
    }

    /**
     * 获取报告模板数据。
     * Get report template data.
     *
     * @param  int    $spaceID
     * @param  int    $libID
     * @access public
     * @return void
     */
    public function ajaxGetData($spaceID = 0, $libID = 0)
    {
        $data = array('spaceID' => $spaceID);
        $data['spaces'][] = array('name' => $this->lang->doc->template, 'id' => $spaceID);

        $scopes = $this->reporttemplate->getScopes();
        foreach($scopes as $scope) $data['libs'][] = array('id' => $scope->id, 'name' => $scope->name . $this->lang->reporttemplate->scope, 'space' => $spaceID, 'orderBy' => 'order_desc');

        /* Set modules. */
        $modules    = $this->reporttemplate->getModules();
        foreach($modules as $module) $module->icon = false;
        $data['modules'] = array_values($modules);

        /* Set templates. */
        $templateList = $this->reporttemplate->getList();
        $templateList = $this->reporttemplate->filterPrivTemplates($templateList);
        $templateList = $this->reporttemplate->processTemplates($templateList, $modules);
        $data['docs'] = array_values($templateList);

        echo json_encode($data);
    }

    /**
     * AJAX: Set basic report template information.
     *
     * @param  int    $libID
     * @param  int    $moduleID
     * @param  int    $docID
     * @access public
     * @return void
     */
    public function ajaxSetBasic($libID = 0, $moduleID = 0, $docID = 0)
    {
        $this->loadModel('doc');
        if($_POST)
        {
            if(empty($docID)) return $this->create($libID, $moduleID);

            $template = $this->doc->fetchByID($docID);
            $data     = form::data($this->config->reporttemplate->form->ajaxSetBasic)
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', helper::now())
                ->setIF($this->post->acl == 'open', 'groups', '')
                ->setIF($this->post->acl == 'open', 'users', '')
                ->setIF($this->post->allProject == 'on', 'objects', 'all')
                ->get();
            if(!empty($data->objects) && $data->objects != 'all') $data->objects = ",{$data->objects},";

            $this->doc->doUpdateDoc($docID, $data);

            $changes = common::createChanges($template, $data);
            if($changes)
            {
                $actionID = $this->loadModel('action')->create('reporttemplate', $docID, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }

            return $this->send(array('result' => 'success', 'closeModal' => true));
        }

        $scopeList = $this->reporttemplate->getTemplateScopes();
        if(!isset($scopeList[$libID])) $libID = key($scopeList);

        $mode = $docID ? 'edit' : 'create';
        $doc  = new stdclass();
        if($docID)
        {
            $doc      = $this->doc->fetchByID($docID);
            $libID    = $doc->lib;
            $moduleID = $doc->module;
        }

        $modules = $this->loadModel('tree')->getOptionMenu((int)$libID, 'reportTemplate', 0);
        unset($modules[0]);
        if(empty($modules)) return $this->send(array('result' => 'fail', 'closeModal' => true, 'callback' => "zui.Modal.alert('{$this->lang->reporttemplate->createTypeFirst}')"));

        $this->view->title     = $this->lang->reporttemplate->create;
        $this->view->scopeList = $scopeList;
        $this->view->libID     = $libID;
        $this->view->modules   = $modules;
        $this->view->moduleID  = $moduleID;
        $this->view->objects   = $this->reporttemplate->getObjectsPairs();
        $this->view->groups    = $this->loadModel('group')->getPairs();
        $this->view->users     = $this->loadModel('user')->getPairs('nocode|noclosed');
        $this->view->doc       = $doc;
        $this->view->mode      = $mode;
        $this->display();
    }

    /**
     * 检查是否可以删除报告模板分类。
     * Check if can be deleted report template category.
     *
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function ajaxCheckDeleteCategory($moduleID)
    {
        $templates = $this->reporttemplate->getTemplatesByCategory($moduleID);
        return print(empty($templates));
    }

    /**
     * Ajax: 获取模板数
     * Ajax: Get template data.
     *
     * @param  int    $docID
     * @param  int    $version
     * @access public
     * @return void
     */
    public function ajaxGetDoc($docID, $version = 0)
    {
        $docID = (int)$docID;
        $doc   = $this->loadModel('doc')->getByID($docID, $version);
        if(empty($doc)) return $this->send(array('result' => 'fail'));

        $this->session->set('blockContents', array());

        $hasPriv         = common::hasPriv('reporttemplate', 'edit');
        $doc->lib        = (int)$doc->lib;
        $doc->module     = (int)$doc->module;
        $doc->privs      = array('edit' => $hasPriv && $doc->acl == 'open');
        $doc->editors    = $this->doc->getEditors($docID, 'reporttemplate');
        $doc->draft      = $doc->status == 'draft' ? $this->doc->getContent($docID, 0) : null;
        $doc->readable   = $this->reporttemplate->checkPrivTemplate($doc);
        $doc->editable   = $hasPriv && $doc->readable;
        $doc->moduleName = '/' . $this->loadModel('tree')->getByID($doc->module)->name;
        $doc->order      = $doc->id;
        $doc->cycle      = zget($this->lang->reporttemplate->cronFrequencyList, $doc->cycle, '');

        if(!empty($doc->rawContent)) $doc->content = $this->reporttemplate->processFetcher($doc->rawContent);
        if(!empty($doc->draft) && !empty($doc->draft->rawContent)) $doc->draft->rawContent = $this->reporttemplate->processFetcher($doc->draft->rawContent);
        $this->doc->createAction($docID, 'view');

        unset($doc->rawContent);
        $this->send($doc);
    }

    /**
     * Ajax: Build zentao content.
     * @param  string $type
     * @param  int    $oldBlockID
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxBuildZentaoListConfig($type, $oldBlockID = 0, $projectID = 0)
    {
        $this->loadModel('doc');
        if($oldBlockID) $docBlock = $this->doc->getDocBlock($oldBlockID);

        if($_POST)
        {
            $templateID   = (int)$this->post->templateID;
            $blockContent = fixer::input('post')->remove('templateID')->get();
            $isTemplate   = empty($projectID);
            $newBlockID   = $this->reporttemplate->saveDataList($templateID, $projectID, $type, $blockContent, $isTemplate);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $props = json_encode(array('isTemplate' => $isTemplate));
            return $this->send(array('result' => 'success', 'closeModal' => true, 'callback' => "window.insertZentaoList('{$type}', $newBlockID, $props, $oldBlockID)"));
        }

        $searchTab = '';
        $content   = array();
        if($oldBlockID)
        {
            $content   = json_decode($docBlock->content, true);
            $searchTab = zget($content, 'searchTab', '');
        }

        if($type == 'projectCase') $this->view->caseStage = !empty($content) ? zget($content, 'caseStage', '') : '';

        $this->view->type       = $type;
        $this->view->oldBlockID = $oldBlockID;
        $this->view->tabs       = zget($this->lang->docTemplate->searchTabList, $type, array());
        $this->view->searchTab  = $searchTab;
        $this->display();
    }

    /**
     * Ajax: Build zentao measurement config.
     * @param  string $type
     * @param  int    $blockID
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxBuildZentaoMeasurementConfig($type, $blockID = 0, $projectID = 0)
    {
        $this->loadModel('doc');
        list($module, $measurementKey) = explode('_', $type);

        $isTemplate = empty($projectID);

        if($_POST)
        {
            $templateID   = (int)$this->post->templateID;
            $blockContent = $this->reporttemplateZen->buildBlockContent($module);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            if($module == 'weekly' && $measurementKey == 'term' && !isset($blockContent->date)) return $this->send(array('result' => 'fail', 'message' => array(sprintf($this->lang->error->notempty, $this->lang->reporttemplate->dateRange))));

            $block = new stdClass();
            $block->type    = $type;
            $block->doc     = $templateID;
            $block->content = json_encode($blockContent);

            $isNewBlock = empty($blockID);
            if($isNewBlock)
            {
                $this->dao->insert(TABLE_DOCBLOCK)->data($block)->exec();
                if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

                $blockID = $this->dao->lastInsertId();
            }
            else
            {
                $this->dao->update(TABLE_DOCBLOCK)->data($block, 'content')->where('id')->eq($blockID)->exec();
                $_SESSION['blockContents'][$blockID] = $block->content;
            }

            $hint = $this->reporttemplate->parseZentaoConfig($module, (array)$blockContent);
            $hint = $this->lang->reporttemplate->notice->filter . $this->lang->colon . $hint;

            $holderContent = $this->lang->reporttemplate->measurementList[$module][$measurementKey];
            if(!$isTemplate) $holderContent = $this->reporttemplate->getHolderCount($module, $measurementKey, (int)$blockContent->project, (array)$blockContent);

            $props = json_encode(array('type' => $type, 'blockID' => $blockID, 'hint' => $hint, 'text' => $holderContent));
            return $this->send(array('result' => 'success', 'closeModal' => true, 'callback' => "window.insertZentaoMeasurement('{$type}', $props, $isNewBlock)"));
        }

        $conditions = array();
        if(!empty($blockID))
        {
            $docBlock   = $this->doc->getDocBlock($blockID);
            $conditions = json_decode(isset($_SESSION['blockContents'][$blockID]) ? $_SESSION['blockContents'][$blockID] : $docBlock->content, true);
        }
        if(!$isTemplate) $this->view->project = zget($conditions, 'project', $this->session->project);

        $this->view->title           = $this->lang->reporttemplate->measurementList[$module][$measurementKey] . $this->lang->docTemplate->filter;
        $this->view->type            = $type;
        $this->view->blockID         = $blockID;
        $this->view->module          = $module;
        $this->view->measurementKey  = $measurementKey;
        $this->view->isTemplate      = $isTemplate;
        $this->view->conditionFields = $this->reporttemplate->buildConditionFields($module, $conditions, $isTemplate, $type);
        $this->display();
    }

    /**
     * Axax: 构造图表配置。
     * Ajax: Build zentao chart config.
     *
     * @param  string $type
     * @param  int    $blockID
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxBuildZentaoChartConfig($type, $blockID = 0, $projectID = 0)
    {
        $this->loadModel('doc');
        list($module, $classKey, $chartKey) = explode('_', $type);

        $isTemplate = empty($projectID);
        if($_POST)
        {
            $blockContent = $this->reporttemplateZen->buildBlockContent($module);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $newBlockID = $this->reporttemplate->saveBlockConfig((int)$this->post->templateID, $type, $blockContent, $projectID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $title = $this->lang->reporttemplate->chartList[$module][$classKey][$chartKey];
            if($projectID && $module == 'execution')
            {
                $project = $this->loadModel('project')->fetchByID($projectID);
                $name    = in_array($project->model, array('waterfall', 'waterfallplus', 'ipd')) ? $this->lang->stage->common : $this->lang->project->reportSettings->execution;
                $title   = str_replace($this->lang->execution->common, $name, $title);
            }
            $props = json_encode(array('isTemplate' => $isTemplate, 'title' => $title));
            return $this->send(array('result' => 'success', 'closeModal' => true, 'callback' => "window.insertZentaoChart('{$type}', $newBlockID, $props, $blockID)"));
        }

        $conditions = array();
        if($blockID)
        {
            $docBlock   = $this->doc->getDocBlock($blockID);
            $conditions = json_decode($docBlock->content, true);
        }
        if(!$isTemplate) $this->view->project = zget($conditions, 'project', $this->session->project);

        $this->view->title           = $this->lang->reporttemplate->chartList[$module][$classKey][$chartKey] . $this->lang->docTemplate->filter;
        $this->view->type            = $type;
        $this->view->blockID         = $blockID;
        $this->view->module          = $module;
        $this->view->isTemplate      = empty($projectID);
        $this->view->conditionFields = $this->reporttemplate->buildConditionFields($module, $conditions, $isTemplate, $type);
        $this->display('reporttemplate', 'ajaxBuildZentaoMeasurementConfig');
    }

    /**
     *  展示报告模板的图表。
     *  Show report template chart.
     *
     * @param  string     $type
     * @param  int|string $blockID
     * @access public
     * @return void
     */
    public function ajaxZentaoChart($type, $blockID)
    {
        if(is_string($blockID)) $blockID = (int)str_replace('__TML_ZENTAOCHART__', '', $blockID);
        list($module, $classKey, $chartKey) = explode('_', $type);

        $docBlock   = $this->loadModel('doc')->getDocBlock($blockID);
        $docContent = $docBlock ? json_decode($docBlock->content) : array();

        $this->view->notTemplate = in_array($docBlock->extra, array('fromTemplate', 'fromProject'));
        $this->view->projectID   = zget($docContent, 'project', 0);
        $this->view->module      = $module;
        $this->view->chartKey    = $chartKey;
        if($this->view->notTemplate)
        {
            $this->reporttemplateZen->displayZentaoChart($docBlock);
            $this->display();
        }

        $conditions    = json_decode($docBlock->content, true);
        $conditionText = $this->reporttemplate->parseZentaoConfig($module, $conditions, $type);

        $this->view->title         = $this->lang->reporttemplate->chartList[$module][$classKey][$chartKey];
        $this->view->type          = $type;
        $this->view->blockID       = $blockID;
        $this->view->conditionText = $this->lang->reporttemplate->notice->filter . $this->lang->colon . $conditionText;
        $this->display();
    }

    /**
     * 停用一个报告模板。
     * Pause a report template.
     *
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function pause($templateID)
    {
        $this->reporttemplate->pause($templateID);
        if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));

        $this->loadModel('action')->create('reporttemplate', $templateID, 'Discontinued');
        return $this->sendSuccess(array('load' => true));
    }

    /**
     * 编辑定时生成报告的配置。
     * Edit the configuration of generating reports by timing.
     *
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function cron($templateID)
    {
        if($_POST)
        {
            $cycleConfig = fixer::input('post')->join('users', ',')->join('groups', ',')->join('readGroups', ',')->join('readUsers', ',')->remove('contactList')->get();

            $changes = $this->reporttemplate->saveCycleConfig($templateID, $cycleConfig);
            if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $response = array('result' => 'success', 'closeModal' => true);
            if($changes)
            {
                $response['message'] = $this->lang->saveSuccess;
                $response['load']    = true;
            }
            return $this->send($response);
        }

        $template    = $this->loadModel('doc')->fetchByID($templateID);
        $cycleConfig = json_decode((string)$template->cycleConfig);
        if(empty($cycleConfig)) $cycleConfig = array();

        $this->view->cycleConfig = $cycleConfig;
        $this->view->users       = arrayUnion($this->lang->reporttemplate->appendUsers, $this->loadModel('user')->getPairs('noletter|noclosed|nodeleted|noempty'));
        $this->view->groups      = $this->loadModel('group')->getPairs();
        $this->view->cronLogs    = $this->reporttemplate->getCronLogs($templateID);
        $this->display();
    }
}
