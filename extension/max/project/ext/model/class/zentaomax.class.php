<?php
class zentaomaxProject extends projectModel
{
    /**
     * Save copy project.
     *
     * @param  int    $copyProjectID
     * @param  string $model
     * @param  object $executions
     * @param  string $copyFrom
     * @access public
     * @return string
     */
    public function saveCopyProject($copyProjectID, $model = 'scrum', $executions = array(), $copyFrom = '')
    {
        $this->loadModel('doc');
        $this->loadModel('execution');

        $copyProject = $this->getByID($copyProjectID);
        if($copyProject->multiple && empty($executions)) return false;

        $insertExecutions = array();
        if(in_array($model, array('waterfall', 'waterfallplus', 'ipd')) && !empty($executions->executionIDList))
        {
            $parentAcl = '';
            foreach($executions->executionIDList as $productID => $executionIdList)
            {
                if(isset($executions->productIdList) && !in_array($productID, $executions->productIdList)) continue;
                list($executionList, $parentAcl) = $this->setInsertExecutions($executions, $executionIdList, $model, $productID, $parentAcl, $copyFrom);

                $insertExecutions = arrayUnion($insertExecutions, $executionList);

                /* Check execution. */
                $checkExecution = $this->checkExecution($insertExecutions, $copyProjectID, $model);
                if(!$checkExecution) return false;
            }
        }
        elseif(!empty($executions->executionIDList))
        {
            list($insertExecutions) = $this->setInsertExecutions($executions, $executions->executionIDList, $model, 0, '', $copyFrom);

            /* Check execution. */
            $checkExecution = $this->checkExecution($insertExecutions, $copyProjectID, $model);
            if(!$checkExecution) return false;
        }

        /* 如果阶段不允许并行，则检查计划起止时间。*/
        if($copyProject->model == 'ipd' && empty($copyProject->parallel))
        {
            $prevEnd = '';
            $prevID  = 0;
            $this->loadModel('programplan');
            foreach($insertExecutions as $execution)
            {
                if($execution->parent == $prevID) continue; // 子不跟父比
                $currentBegin = $execution->begin;

                if($prevEnd && $prevEnd > $currentBegin)
                {
                    dao::$errors['message'][] = $this->lang->programplan->error->outOfDate;
                    return false;
                }

                $prevEnd = $execution->end;
                $prevID  = $execution->executionID;
            }
        }

        $_POST   = json_decode($this->cookie->copyData, true);
        $project = form::data($this->config->project->form->create);
        $project = $project->setDefault('status', 'wait')
            ->setIF($this->post->longTime || $this->post->delta == '999', 'end', LONG_TIME)
            ->setIF($this->post->longTime || $this->post->delta == '999', 'days', 0)
            ->setIF($this->post->acl      == 'open', 'whitelist', '')
            ->setIF(!isset($_POST['whitelist']), 'whitelist', '')
            ->setIF($this->post->multiple != 'on', 'multiple', '0')
            ->setIF($this->post->multiple == 'on' || !in_array($this->post->model, array('scrum', 'kanban')) || $this->config->vision == 'lite', 'multiple', '1')
            ->setIF($this->post->model == 'ipd', 'stageBy', 'project')
            ->setIF($this->post->future, 'budget', 0)
            ->setDefault('stageBy', 'project')
            ->setDefault('openedBy', $this->app->user->account)
            ->setDefault('openedDate', helper::now())
            ->setDefault('team', $this->post->name)
            ->setDefault('lastEditedBy', $this->app->user->account)
            ->setDefault('lastEditedDate', helper::now())
            ->setDefault('days', '0')
            ->cleanINT('parent,charter')
            ->add('type', 'project')
            ->join('whitelist', ',')
            ->join('auth', ',')
            ->join('storyType', ',')
            ->stripTags($this->config->project->editor->create['id'], $this->config->allowedTags)
            ->remove('longTime,products,branch,plans,contactList,future,productName')
            ->get();

        /* 由模板创建项目时追加项目工作流扩展字段信息。 */
        if($copyFrom != 'project')
        {
            $extraFields = $this->loadModel('workflowfield')->getFieldPairs('project', '0');
            foreach($extraFields as $field => $fieldName)
            {
                if($field && !isset($project->{$field}) && !empty($copyProject->{$field})) $project->{$field} = $copyProject->{$field};
            }
        }

        if($copyProject)
        {
            if(in_array($this->post->model, array('scrum', 'kanban'))) $project->multiple = $copyProject->multiple;
            $project->hasProduct = $copyProject->hasProduct;
        }

        if(!isset($this->config->setCode) || $this->config->setCode == 0) unset($project->code);

        /* Lean mode relation defaultProgram. */
        if($this->config->systemMode == 'light') $project->parent = $this->config->global->defaultProgram;

        $projectPostData = new stdClass();
        $projectPostData->rawdata = json_decode($this->cookie->copyData);
        $projectID = $this->create($project, $projectPostData);
        if(dao::isError()) return false;
        $this->loadModel('action')->create('project', $projectID, 'opened');

        /* 无产品项目将post过来的产品关联到模板中。 */
        if(empty($project->hasProduct) && !empty($projectPostData->rawdata->products))
        {
            $data = new stdClass();
            $data->product = current((array)$projectPostData->rawdata->products);
            $data->project = $projectID;

            $this->dao->replace(TABLE_PROJECTPRODUCT)->data($data)->exec();
        }

        /* Query the products and plans associated with the project. */
        $products       = array();
        $plans          = array();
        $productID      = 0;
        $linkedProducts = $this->dao->select('product,plan')->from(TABLE_PROJECTPRODUCT)->where('project')->eq($projectID)->fetchPairs();
        foreach($linkedProducts as $productID => $planID)
        {
            if(empty($planID)) $planID = '0';
            $products[]        = $productID;
            $plans[$productID] = explode(',', $planID);
        }
        $_POST['products'] = $products;
        $_POST['plans']    = $plans;

        $productID = $this->dao->select('product')->from(TABLE_PROJECTPRODUCT)->where('project')->eq($projectID)->fetch('product');

        if(!$copyProject->multiple)
        {
            $executionID = $this->execution->syncNoMultipleSprint($projectID);

            /* Sync task. */
            $copyExecutionID  = $this->execution->getNoMultipleID($copyProjectID);
            $insertModuleList = $this->copyExecutionTaskModule($copyExecutionID, $executionID);
            $insertTaskList   = $this->saveTask($copyProjectID, $projectID, $copyExecutionID, $executionID, $insertModuleList, $copyFrom);
            $insertExecutionList[$copyExecutionID] = $executionID;
        }
        else
        {
            list($insertExecutionList, $insertTaskList) = $this->saveExecutions($insertExecutions, $productID, $copyProjectID, $project, $projectID, $model, $copyFrom);
            if(dao::isError()) return false;
        }

        /* 复制项目的任务关系。 */
        $this->copyProjectTaskRelations($copyProjectID, $projectID, $insertExecutionList, $insertTaskList);

        /* 运营界面复制目标数据。*/
        if($this->config->vision == 'lite') $this->copyProjectTargets($copyProjectID, $projectID);

        /* 复制项目的审批设置。 */
        $this->copyProjectApprovalFlow($copyProjectID, $projectID);

        /* Add QA. */
        if($model != 'ipd') $this->saveQA($copyProjectID, $projectID, 0, 0);

        /* Project doc lib */
        $this->saveProjectDocLib($copyProjectID, $projectID);

        /* Teams */
        $this->saveTeam($copyProjectID, $projectID);

        /* Stakeholder */
        $this->saveStakeholder($copyProjectID, $projectID);

        /* Group */
        $this->saveGroup($copyProjectID, $projectID);

        /* 如果项目是独有流程，则复制一份流程到新项目。 */
        if(!empty($project->workflowGroup))
        {
            $workflowGroup = $this->dao->select('*')->from(TABLE_WORKFLOWGROUP)->where('id')->eq((int)$project->workflowGroup)->fetch();
            if($workflowGroup->objectID)
            {
                $project->id = $projectID;
                $this->loadExtension('zentaobiz')->copyWorkflowGroup($project);
            }
        }

        /* 复制项目和迭代的过程裁剪数据。 */
        $this->loadModel('pssp')->copyProjectData($copyProject->id, $projectID);
        foreach($insertExecutionList as $copyExecutionID => $executionID) $this->pssp->copyProjectData($copyExecutionID, $executionID);

        /* 复制检查计划。 */
        $auditplans = $this->dao->select('*')->from(TABLE_AUDITPLAN)->where('project')->eq($copyProjectID)->fetchAll();
        foreach($auditplans as $auditplan)
        {
            unset($auditplan->id);
            unset($auditplan->deadline);
            unset($auditplan->editedDate);
            unset($auditplan->assignedDate);

            $auditplan->project       = $projectID;
            $auditplan->execution     = 0;
            $auditplan->checkDate     = null;
            $auditplan->checkedBy     = '';
            $auditplan->status        = 'wait';
            $auditplan->realCheckDate = null;
            $this->dao->insert(TABLE_AUDITPLAN)->data($auditplan)->exec();
        }

        return $projectID;
    }

    /**
     * 设置要插入的执行数据。
     * Set insert execution data.
     *
     * @param  array  $executions
     * @param  array  $executionIdList
     * @param  string $model
     * @param  int    $productID
     * @param  string $parentAcl
     * @param  string $copyFrom
     * @access public
     * @return array
     */
    public function setInsertExecutions($executions = array(), $executionIdList = array(), $model = 'scrum', $productID = 0, $parentAcl = '', $copyFrom = '')
    {
        if(empty($executionIdList)) return array();

        $this->loadModel('programplan');
        $originExecutions = $this->loadModel('execution')->getByIdList($executionIdList);
        $isStage          = in_array($model, array('waterfall', 'waterfallplus', 'ipd'));
        $nameList         = $isStage ? $executions->name[$productID] : $executions->name;
        $parentList       = $isStage ? $executions->parent[$productID] : $executions->parent;
        $PMList           = $isStage ? $executions->PM[$productID] : $executions->PM;
        $beginList        = $isStage ? $executions->begin[$productID] : $executions->begin;
        $endList          = $isStage ? $executions->end[$productID] : $executions->end;
        if(isset($executions->code)) $codeList = $isStage ? $executions->code[$productID] : $executions->code;

        $now              = helper::now();
        $account          = $this->app->user->account;
        $lastID           = $this->dao->select('id')->from(TABLE_EXECUTION)->orderBy('id_desc')->fetch('id');
        $insertExecutions = array();

        $extraFields = $this->loadModel('workflowfield')->getFieldPairs('execution', '0');
        foreach($executionIdList as $executionID)
        {
            $lastID ++;
            $insertExecution = new stdClass();
            $insertExecution->executionID   = (int)$executionID;
            $insertExecution->name          = $nameList[$executionID];
            $insertExecution->status        = 'wait';
            $insertExecution->parent        = $parentList[$executionID];
            $insertExecution->PM            = $PMList[$executionID];
            $insertExecution->PO            = $originExecutions[$executionID]->PO;
            $insertExecution->QD            = $originExecutions[$executionID]->QD;
            $insertExecution->RD            = $originExecutions[$executionID]->RD;
            $insertExecution->code          = !empty($codeList[$executionID]) ? $codeList[$executionID] : '';
            $insertExecution->begin         = $beginList[$executionID];
            $insertExecution->end           = $endList[$executionID];
            $insertExecution->acl           = $isStage ? $executions->acl[$productID][$executionID] : $originExecutions[$executionID]->acl;
            $insertExecution->team          = $originExecutions[$executionID]->team;
            $insertExecution->type          = $originExecutions[$executionID]->type;
            $insertExecution->whitelist     = $originExecutions[$executionID]->whitelist;
            $insertExecution->hasProduct    = $originExecutions[$executionID]->hasProduct;
            $insertExecution->grade         = $originExecutions[$executionID]->grade;
            $insertExecution->path          = $originExecutions[$executionID]->path;
            $insertExecution->stageBy       = $originExecutions[$executionID]->stageBy;
            $insertExecution->parallel      = $originExecutions[$executionID]->parallel;
            $insertExecution->multiple      = $originExecutions[$executionID]->multiple;
            $insertExecution->openedBy      = $account;
            $insertExecution->openedDate    = $now;
            $insertExecution->openedVersion = $this->config->version;
            $insertExecution->vision        = $this->config->vision;

            /* 追加执行工作流扩展字段信息。 */
            if($copyFrom != 'project')
            {
                foreach($extraFields as $field => $fieldName)
                {
                    if($field && !empty($originExecutions[$executionID]->{$field})) $insertExecution->{$field} = $originExecutions[$executionID]->{$field};
                }
            }

            if($isStage)
            {
                $insertExecution->attribute = $executions->attribute[$productID][$executionID];
                $insertExecution->product   = $productID;
                $insertExecution->percent   = $executions->percent[$productID][$executionID];
                $insertExecution->milestone = $executions->milestone[$productID][$executionID];
                $insertExecution->order     = $lastID * 5;
                $insertExecution->days      = $this->programplan->calcDaysForStage($insertExecution->begin, $insertExecution->end);

                $insertExecution->acl == 'same' ? $insertExecution->acl = $parentAcl : $parentAcl = $insertExecution->acl;
            }
            else
            {
                $insertExecution->lifetime = !empty($executions->lifetime[$executionID]) ? $executions->lifetime[$executionID] : '';
                $insertExecution->days     = $executions->days[$executionID] ? $executions->days[$executionID] : 0;
                if(isset($this->config->setCode) and $this->config->setCode) $insertExecution->code = $executions->code[$executionID];
            }

            $insertExecutions[$executionID] = $insertExecution;
        }
        return array($insertExecutions, $parentAcl);
    }

    /**
     * 保存复制的执行。
     * Save copy executions.
     *
     * @param  array  $insertExecutions
     * @param  int    $productID
     * @param  int    $copyProjectID
     * @param  object $project
     * @param  int    $projectID
     * @param  string $model
     * @param  string $copyFrom
     * @access public
     * @return array
     */
    public function saveExecutions($insertExecutions = array(), $productID = 0, $copyProjectID = 0, $project = null, $projectID = 0, $model = 'scrum', $copyFrom = '')
    {
        $this->loadModel('review');
        $this->loadModel('action');
        $this->loadModel('execution');

        if(helper::hasFeature('deliverable') && $projectID)
        {
            $project = $this->fetchByID($projectID);
            foreach($insertExecutions as $execution)
            {
                if(!empty($project->deliverable) && !empty($project->multiple))
                {
                    $projectModel = $project->model;
                    if($projectModel == 'agileplus')     $projectModel = 'scrum';
                    if($projectModel == 'waterfallplus') $projectModel = 'waterfall';

                    $projectType = !empty($project->hasProduct)  ? 'product' : 'project';
                    $objectCode  = !empty($execution->attribute) ? "{$projectType}_{$projectModel}_{$execution->attribute}" : "{$projectType}_{$projectModel}_{$execution->lifetime}";
                    if($execution->type == 'kanban') $objectCode = "{$projectType}_{$projectModel}_kanban";

                    $projectDeliverable     = $project->deliverable;
                    $projectDeliverable     = !empty($projectDeliverable) ? json_decode($projectDeliverable, true) : array();
                    $executionDeliverable   = !empty($projectDeliverable[$objectCode]) ? array("{$objectCode}" => $projectDeliverable[$objectCode]) : array();
                    $execution->deliverable = json_encode($executionDeliverable);
                }
            }
        }

        $executionMap        = array();
        $isProcess           = false;
        $updateUVExecutionID = array();
        $insertExecutionList = array();
        $insertTaskList      = array();
        foreach($insertExecutions as $insertExecution)
        {
            $executionID = $insertExecution->executionID;
            if(!empty($project->hasProduct)) $productID = isset($insertExecution->product) ? $insertExecution->product : $productID;

            $insertExecution->isTpl   = $project->isTpl;
            $insertExecution->project = $projectID;
            if(empty($insertExecution->percent)) $insertExecution->percent = 0;
            $this->dao->insert(TABLE_EXECUTION)->data($insertExecution, 'product,executionID,path')->exec();

            $lastExecutionID = $this->dao->lastInsertId();
            $insertExecutionList[$executionID] = $lastExecutionID;

            $comment = !empty($project->hasProduct) ? join(',', $_POST['products']) : '';
            $this->action->create('execution', $lastExecutionID, 'opened', '', $comment);

            if(in_array($model, array('waterfall', 'waterfallplus', 'ipd')) and !empty($project->stageBy))
            {
                /* Add execution product */
                foreach($_POST['products'] as $projectProductID) $this->dao->insert(TABLE_PROJECTPRODUCT)->set('project')->eq($lastExecutionID)->set('product')->eq($projectProductID)->exec();
            }

            if(in_array($model, array('waterfall', 'waterfallplus', 'ipd')) and empty($project->stageBy) and !empty($_POST['products']))
            {
                /* Add execution product */
                $this->execution->updateProducts($lastExecutionID, $_POST['products']);
            }

            if(($model == 'scrum' or $model == 'agileplus') and !empty($_POST['products']))
            {
                unset($_POST['plans']);
                $this->execution->updateProducts($lastExecutionID, $_POST['products']);
            }
        }

        /* Add review point for ipd project. */
        if($this->config->edition == 'ipd' && $model == 'ipd') $this->copyProjectReviewPoint($copyProjectID, $projectID);

        foreach($insertExecutions as $insertExecution)
        {
            $executionID     = $insertExecution->executionID;
            $lastExecutionID = $insertExecutionList[$executionID];

            if($insertExecution->parent == $copyProjectID)
            {
                $parentID = $projectID;
                $path     = ",{$projectID},{$lastExecutionID},";
            }
            else
            {
                if(!isset($insertExecutionList[$insertExecution->parent])) continue;
                $parentID = $insertExecutionList[$insertExecution->parent];
                $pathList = explode(',', $insertExecution->path);
                $path     = ",{$projectID}";
                foreach($pathList as $pathID)
                {
                    if($pathID == $copyProjectID || !isset($insertExecutionList[$pathID])) continue;
                    $path .= "," . $insertExecutionList[$pathID];
                }
            }

            $this->dao->update(TABLE_EXECUTION)
                ->set('path')->eq($path)
                ->set('parent')->eq($parentID)
                ->where('id')->eq($lastExecutionID)->exec();

            if(dao::isError()) return false;

            /* Add execution team. */
            $this->saveTeam($executionID, $lastExecutionID, 'execution');

            $this->execution->addExecutionMembers($lastExecutionID, array());

            /* Add the execution team members to parent executions. */
            foreach(explode(',', $path) as $executionParentID)
            {
                if(empty($executionParentID) || $executionParentID == $projectID) continue;
                $this->execution->addExecutionMembers((int)$executionParentID, array($insertExecution->PM));
            }

            /* Add execution whitelis. */
            $this->saveWhitelist($insertExecution->whitelist, $lastExecutionID);

            /* Add process. */
            if($model == 'scrum' or $model == 'agileplus' or (in_array($model, array('waterfall', 'waterfallplus')) and !$isProcess))
            {
                $this->saveProcess($copyProjectID, $projectID, $executionID, $lastExecutionID, $model);
                $isProcess = true;
            }

            /* Add QA. */
            if($model != 'ipd') $this->saveQA($copyProjectID, $projectID, $executionID, $lastExecutionID);

            /* Add RD kanban. */
            $this->saveKanban($executionID, $lastExecutionID);

            /* 复制任务的模块。 */
            $insertModuleList = $this->copyExecutionTaskModule($executionID, $lastExecutionID);

            /* Add task. */
            $insertTaskList = arrayUnion($insertTaskList, $this->saveTask($copyProjectID, $projectID, $executionID, $lastExecutionID, $insertModuleList, $copyFrom));

            /* execution doc lib */
            $this->saveExecutionDocLib($executionID, $lastExecutionID, $projectID);

            if($insertExecution->acl != 'open') $updateUVExecutionID[] = $lastExecutionID;
        }

        /* Update userview. */
        if(!empty($updateUVExecutionID)) $this->loadModel('user')->updateUserView($updateUVExecutionID, 'sprint');

        return array($insertExecutionList, $insertTaskList);
    }

    /**
     * Check create.
     *
     * @param  int    $copyProjectID
     * @access public
     * @return bool
     */
    public function checkCreate($copyProjectID = 0)
    {
        $project = fixer::input('post')
            ->callFunc('name', 'trim')
            ->setDefault('status', 'wait')
            ->setIF($this->post->longTime || $this->post->delta == '999', 'end', LONG_TIME)
            ->setIF($this->post->longTime || $this->post->delta == '999', 'days', 0)
            ->setIF($this->post->acl   == 'open', 'whitelist', '')
            ->setIF(!isset($_POST['whitelist']), 'whitelist', '')
            ->setIF($this->post->multiple != 'on', 'multiple', '0')
            ->setIF($this->post->multiple == 'on' || !in_array($this->post->model, array('scrum', 'kanban')) || $this->config->vision == 'lite', 'multiple', '1')
            ->setIF($this->post->model == 'ipd', 'stageBy', 'project')
            ->setDefault('openedBy', $this->app->user->account)
            ->setDefault('openedDate', helper::now())
            ->setDefault('team', substr($this->post->name, 0, 30))
            ->setDefault('lastEditedBy', $this->app->user->account)
            ->setDefault('lastEditedDate', helper::now())
            ->cleanINT('parent,charter')
            ->add('type', 'project')
            ->join('whitelist', ',')
            ->join('storyType', ',')
            ->stripTags($this->config->project->editor->create['id'], $this->config->allowedTags)
            ->remove('products,branch,plans,roadmaps,delta,newProduct,productName,future,contactListMenu,teamMembers,isLinkStory')
            ->get();

        if($copyProjectID)
        {
            $copyProject = $this->getByID($copyProjectID);
            if(in_array($this->post->model, array('scrum', 'kanban'))) $project->multiple = $copyProject->multiple;
            $project->hasProduct = $copyProject->hasProduct;
        }

        $linkedProductsCount = 0;
        if($project->hasProduct && isset($_POST['products']))
        {
            foreach($_POST['products'] as $product)
            {
                if(!empty($product)) $linkedProductsCount++;
            }
        }

        if($project->parent)
        {
            /* Judge products not empty. */
            if($project->hasProduct and empty($linkedProductsCount) and !isset($_POST['newProduct']))
            {
                dao::$errors[] = $this->lang->project->productNotEmpty;
                return false;
            }
        }

        /* Judge workdays is legitimate. */
        $workdays = helper::diffDate($project->end, $project->begin) + 1;
        if(isset($project->days) and $project->days > $workdays and empty($project->isTpl))
        {
            dao::$errors['days'] = sprintf($this->lang->project->workdaysExceed, $workdays);
            return false;
        }

        if(!empty($project->budget))
        {
            if(!is_numeric($project->budget))
            {
                dao::$errors['budget'] = sprintf($this->lang->project->error->budgetNumber);
                return false;
            }
            else if(is_numeric($project->budget) and ($project->budget < 0))
            {
                dao::$errors['budget'] = sprintf($this->lang->project->budgetGe0);
                return false;
            }
            else
            {
                $project->budget = round((float)$this->post->budget, 2);
            }
        }

        /* When select create new product, product name cannot be empty and duplicate. */
        if(isset($_POST['newProduct']))
        {
            if(empty($_POST['productName']))
            {
                $this->app->loadLang('product');
                dao::$errors['productName'] = sprintf($this->lang->error->notempty, $this->lang->product->name);
                return false;
            }
            else
            {
                $programID        = isset($project->parent) ? $project->parent : 0;
                $existProductName = $this->dao->select('name')->from(TABLE_PRODUCT)->where('name')->eq($_POST['productName'])->andWhere('program')->eq($programID)->fetch('name');
                if(!empty($existProductName))
                {
                    dao::$errors['productName'] = $this->lang->project->existProductName;
                    return false;
                }
            }
        }

        $requiredFields = $this->config->project->create->requiredFields;
        if($this->post->delta == 999) $requiredFields = trim(str_replace(',end,', ',', ",{$requiredFields},"), ',');

        /* Redefines the language entries for the fields in the project table. */
        foreach(explode(',', $requiredFields) as $field)
        {
            if(isset($this->lang->project->$field)) $this->lang->project->$field = $this->lang->project->$field;
        }

        $this->lang->error->unique = $this->lang->error->repeat;
        $project = $this->loadModel('file')->processImgURL($project, $this->config->project->editor->create['id'], $this->post->uid);
        $this->dao->insert(TABLE_PROJECT)->data($project)
            ->autoCheck()
            ->batchcheck($requiredFields, 'notempty')
            ->checkIF(!empty($project->name), 'name', 'unique', "`type`='project' and `parent` = " . $this->dao->sqlobj->quote($project->parent) . " and `model` = " . $this->dao->sqlobj->quote($project->model) . " and `deleted` = '0'")
            ->checkIF(!empty($project->code), 'code', 'unique', "`type`='project' and `model` = " . $this->dao->sqlobj->quote($project->model) . " and `deleted` = '0'")
            ->checkIF(!empty($project->end), 'end', 'gt', $project->begin)
            ->checkFlow();

        return true;
    }

    /**
     * check execution.
     *
     * @param array  $executions
     * @param int    $projectID
     * @param string $model
     * @access public
     * @return void
     */
    public function checkExecution($executions, $projectID = 0, $model = 'scrum')
    {
        if(!empty($_POST)) $project = $_POST;
        if(empty($project['end'])) $project['end'] = LONG_TIME;

        $productID = 0;
        $parents   = array();
        foreach($executions as $index => $execution)
        {
            if(isset($execution->product) && $productID != $execution->product)
            {
                $productID = $execution->product;
                $parents   = array();
            }

            if(!isset($parents[$execution->parent]))
            {
                $parent = new stdclass();
                $parent->type         = $execution->parent == $projectID ? 'project' : 'execution';
                $parent->totalPercent = 0;
                $parent->attribute    = $parent->type == 'project' ? '' : $executions[$execution->parent]->attribute;
                $parent->begin        = $parent->type == 'project' ? zget($project, 'begin', '') : $executions[$execution->parent]->begin;
                $parent->end          = $parent->type == 'project' ? zget($project, 'end', '')   : $executions[$execution->parent]->end;

                $parents[$execution->parent] = $parent;
            }

            $executionID   = $execution->executionID;
            $executionName = "『" . $execution->name . "』";

            if(strpos(",{$this->config->execution->create->requiredFields},", ',code,') !== false && !empty($this->config->setCode) && empty($execution->code))
            {
                dao::$errors["codes{$index}"][] = sprintf($this->lang->error->notempty, $this->lang->execution->code);
                return false;
            }

            if(isset($execution->percent) and !empty($execution->percent) and !preg_match("/^[0-9]+(.[0-9]{1,3})?$/", $execution->percent))
            {
                dao::$errors["percent{$index}"][] = $this->lang->programplan->error->percentNumber;
                return false;
            }

            $parents[$execution->parent]->totalPercent += isset($execution->percent) ? (float)$execution->percent : 0;
            $parent = $parents[$execution->parent];

            if($parent->totalPercent > 100)
            {
                dao::$errors['message'][] = $this->lang->programplan->error->percentOver;
                return false;
            }

            if($parent->type != 'project' and $parent->attribute != 'mix' and $parent->attribute != $execution->attribute)
            {
                dao::$errors["attributes{$index}"][] = sprintf($this->lang->programplan->error->sameType, $this->lang->stage->typeList[$parent->attribute]);
                return false;
            }

            if(helper::isZeroDate($execution->begin))
            {
                dao::$errors["begins{$index}"][] = $executionName . $this->lang->programplan->emptyBegin;
                return false;
            }
            if(!validater::checkDate($execution->begin))
            {
                dao::$errors["begins{$index}"][] = $executionName . $this->lang->programplan->checkBegin;
                return false;
            }

            if(helper::isZeroDate($execution->end))
            {
                dao::$errors["ends{$index}"][] = $executionName . $this->lang->programplan->emptyEnd;
                return false;
            }
            if(!validater::checkDate($execution->end))
            {
                dao::$errors["ends{$index}"][] = $executionName . $this->lang->programplan->checkEnd;
                return false;
            }

            if(!helper::isZeroDate($execution->end) and $execution->end < $execution->begin)
            {
                dao::$errors["ends{$index}"][] = $executionName . $this->lang->project->copyProject->planFinishSmall;
                return false;
            }

            if(!helper::isZeroDate($execution->begin) && !helper::isZeroDate($parent->begin) && $execution->begin < $parent->begin)
            {
                if($parent->type == 'project')
                {
                    if(in_array($model, array('scrum', 'agileplus')))
                    {
                        dao::$errors["begins{$index}"][] = $executionName . sprintf($this->lang->project->copyProject->errorExecutionBegin, $project['begin']);
                    }
                    elseif($model == 'kanban')
                    {
                        dao::$errors["begins{$index}"][] = $executionName . sprintf($this->lang->project->copyProject->errorKanbanBegin, $project['begin']);
                    }
                    else
                    {
                        dao::$errors["begins{$index}"][] = $executionName . sprintf($this->lang->project->copyProject->errorStageBegin, $project['begin']);
                    }
                    return false;
                }
                dao::$errors["begins{$index}"][] = sprintf($this->lang->programplan->error->letterParent, $parent->begin);
                return false;
            }

            if(!helper::isZeroDate($execution->end) && !helper::isZeroDate($parent->end) && $execution->end > $parent->end)
            {
                if($parent->type == 'project')
                {
                    if(in_array($model, array('scrum', 'agileplus')))
                    {
                        dao::$errors["ends{$index}"][] = $executionName . sprintf($this->lang->project->copyProject->errorExecutionEnd, $project['end']);
                    }
                    elseif($model == 'kanban')
                    {
                        dao::$errors["begins{$index}"][] = $executionName . sprintf($this->lang->project->copyProject->errorKanbanEnd, $project['end']);
                    }
                    else
                    {
                        dao::$errors["ends{$index}"][] = $executionName .  sprintf($this->lang->project->copyProject->errorStageEnd, $project['end']);
                    }
                    return false;
                }
                dao::$errors["ends{$index}"][] = sprintf($this->lang->programplan->error->greaterParent, $parent->end);
                return false;
            }

            if(helper::isZeroDate($execution->begin)) $execution->begin = '';
            if(helper::isZeroDate($execution->end))   $execution->end   = '';
            if($model == 'waterfall')
            {
                foreach(explode(',', $this->config->programplan->create->requiredFields) as $field)
                {
                    $field = trim($field);
                    if($field and empty($execution->$field))
                    {
                        dao::$errors["{$field}s{$index}"][] = sprintf($this->lang->error->notempty, $this->lang->programplan->$field);
                        return false;
                    }
                }
            }
            else if($model == 'scrum' or $model == 'agileplus')
            {
                foreach(explode(',', $this->config->project->create->requiredFields) as $field)
                {
                    $field = trim($field);
                    if($field and isset($execution->$field) and empty($execution->$field))
                    {
                        dao::$errors["{$field}s{$index}"][] = sprintf($this->lang->error->notempty, $this->lang->execution->$field);
                        return false;
                    }
                }

                /* Judge workdays is legitimate. */
                $workdays = helper::diffDate($execution->end, $execution->begin) + 1;
                if(!empty($execution->days))
                {
                    if(!preg_match("/^[0-9]\d*$/", $execution->days))
                    {
                        dao::$errors["dayses{$index}"][] = $this->lang->project->copyProject->daysTips;
                        return false;
                    }
                    if($execution->days > $workdays)
                    {
                        dao::$errors["dayses{$index}"][] = sprintf($this->lang->project->workdaysExceed, $workdays);
                        return false;
                    }
                }

                if(isset($execution->code))
                {
                    if($this->checkCodeUnique($execution->code) !== true)
                    {
                        dao::$errors["codes{$index}"][] = $this->lang->project->copyProject->executionCode;
                        return false;
                    }
                }
            }
        }

        return true;
    }

    /**
     * 更新项目模板。
     * Update project template.
     *
     * @param  int    $projectID
     * @param  object $project
     * @access public
     * @return bool
     */
    public function updateTemplate($projectID, $project, $oldProject)
    {
        $this->dao->update(TABLE_PROJECT)
             ->data($project)->where('id')->eq($projectID)
             ->checkIF(!empty($project->name), 'name', 'unique', "id != $projectID and `type` = 'project' and `deleted` = '0'")
             ->checkIF(!empty($project->code), 'code', 'unique', "id != $projectID and `type` = 'project' and `deleted` = '0'")
             ->autoCheck()->exec();

        if(dao::isError()) return false;

        $this->updateWhitelist($project, $oldProject);
        return common::createChanges($oldProject, $project);
    }

    /**
     * Check code unique.
     *
     * @param  string $code
     * @access public
     * @return mix
     */
    public function checkCodeUnique($code)
    {
        $code = $this->dao->select('code')->from(TABLE_EXECUTION)
            ->where('type')->in('sprint,stage,kanban')
            ->andWhere('deleted')->eq('0')
            ->andWhere('code')->eq($code)
            ->fetch('code');
        return $code ? $code : true;
    }

    /**
     * Save process.
     *
     * @param int     $copyProjectID
     * @param int     $executionID
     * @param int     $lastExecutionID
     * @param string  $model
     * @access public
     * @return void
     */
    public function saveProcess($copyProjectID, $projectID, $executionID, $lastExecutionID, $model)
    {
        $projectActivities = $this->dao->select('*')
            ->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($copyProjectID)
            ->andWhere('deleted')->eq('0')
            ->beginIF($model == 'scrum' or $model == 'agileplus')->andWhere('execution')->eq($executionID)->fi()
            ->fetchAll('id', false);

        if(!empty($projectActivities))
        {
            $insertProjectActivity = new stdClass();
            $insertProjectActivity->project     = $projectID;
            $insertProjectActivity->linkedBy    = $this->app->user->account;
            $insertProjectActivity->createdBy   = $this->app->user->account;
            $insertProjectActivity->createdDate = helper::now();
            if($model == 'scrum' || $model == 'agileplus') $insertProjectActivity->execution = $lastExecutionID;
            foreach($projectActivities as $projectActivity)
            {
                $insertProjectActivity->process  = $projectActivity->process;
                $insertProjectActivity->activity = $projectActivity->activity;
                $insertProjectActivity->name     = $projectActivity->name;
                $insertProjectActivity->content  = $projectActivity->content;
                $insertProjectActivity->reason   = $projectActivity->reason;
                $insertProjectActivity->result   = $projectActivity->result;
                $this->dao->insert(TABLE_PROGRAMACTIVITY)->data($insertProjectActivity)->exec();
            }
        }

        $projectOutputs = $this->dao->select('*')
            ->from(TABLE_PROGRAMOUTPUT)
            ->where('project')->eq($copyProjectID)
            ->andWhere('deleted')->eq('0')
            ->beginIF($model == 'scrum' or $model == 'agileplus')->andWhere('execution')->eq($executionID)->fi()
            ->fetchAll('id', false);

        if(!empty($projectOutputs))
        {
            $insertProjectOutput = new stdClass();
            $insertProjectOutput->project     = $projectID;
            $insertProjectOutput->linkedBy    = $this->app->user->account;
            $insertProjectOutput->createdBy   = $this->app->user->account;
            $insertProjectOutput->createdDate = helper::now();
            if($model == 'scrum' || $model == 'agileplus') $insertProjectOutput->execution = $lastExecutionID;
            foreach($projectOutputs as $projectOutput)
            {
                $insertProjectOutput->process  = $projectOutput->process;
                $insertProjectOutput->activity = $projectOutput->activity;
                $insertProjectOutput->output   = $projectOutput->output;
                $insertProjectOutput->name     = $projectOutput->name;
                $insertProjectOutput->content  = $projectOutput->content;
                $insertProjectOutput->reason   = $projectOutput->reason;
                $insertProjectOutput->result   = $projectOutput->result;

                $this->dao->insert(TABLE_PROGRAMOUTPUT)->data($insertProjectOutput)->exec();
            }
        }
    }

    /**
     * 复制项目的任务关系。
     * Copy project task relations.
     *
     * @param  int    $copyProjectID
     * @param  int    $projectID
     * @param  array  $executionIdList
     * @param  array  $taskIdList
     * @access public
     * @return bool
     */
    public function copyProjectTaskRelations($copyProjectID, $projectID, $executionIdList, $taskIdList)
    {
        $relations = $this->dao->select('*')->from(TABLE_RELATIONOFTASKS)->where('project')->eq($copyProjectID)->fetchAll('id', false);
        if(!empty($relations))
        {
            foreach($relations as $relation)
            {
                $executions = '';
                foreach(explode(',', $relation->execution) as $executionID)
                {
                    if($executionID) $executions .= $executionIdList[$executionID] . ',';
                }

                $relation->project   = $projectID;
                $relation->execution = $executions;
                $relation->pretask   = $taskIdList[$relation->pretask];
                $relation->task      = $taskIdList[$relation->task];

                unset($relation->id);
                $this->dao->insert(TABLE_RELATIONOFTASKS)->data($relation)->exec();
            }
        }

        return !dao::isError();
    }

    /**
     * 复制项目的审批设置。
     * Copy project approval flow objects.
     *
     * @param  int    $copyProjectID
     * @param  int    $projectID
     * @access public
     * @return bool
     */
    public function copyProjectApprovalFlow($copyProjectID, $projectID)
    {
        $approvals = $this->dao->select('*')->from(TABLE_APPROVALFLOWOBJECT)->where('root')->eq($copyProjectID)->fetchAll('id', false);
        if(!empty($approvals))
        {
            foreach($approvals as $approval)
            {
                unset($approval->id);
                $approval->root        = $projectID;
                $approval->relatedBy   = $this->app->user->account;
                $approval->relatedDate = helper::now();
                $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($approval)->exec();
            }
        }

        return !dao::isError();
    }

    /**
     * 复制迭代的模块。
     * Copy execution Module.
     *
     * @param  int    $executionID
     * @param  int    $lastExecutionID
     * @access public
     * @return array
     */
    public function copyExecutionTaskModule($executionID, $lastExecutionID)
    {
        $taskModules  = $this->dao->select('*')->from(TABLE_MODULE)
            ->where('root')->eq($executionID)
            ->andWhere('type')->eq('task')
            ->andWhere('deleted')->eq('0')
            ->orderBy('grade_asc,id_asc')
            ->fetchAll('id', false);

        $insertIdList = array();
        if(!empty($taskModules))
        {
            foreach($taskModules as $module)
            {
                $moduleID       = $module->id;
                $module->root   = $lastExecutionID;
                $module->parent = zget($insertIdList, $module->parent);

                unset($module->id);
                $this->dao->insert(TABLE_MODULE)->data($module)->exec();

                $lastModuleID = $this->dao->lastInsertId();
                $insertIdList[$moduleID] = $lastModuleID;
            }

            $this->loadModel('tree')->fixModulePath($lastExecutionID, 'task');
        }

        return $insertIdList;
    }

    /**
     * 复制项目的评审点。
     * Copy project review point.
     *
     * @param  int    $copyProjectID
     * @param  int    $projectID
     * @access public
     * @return bool
     */
    public function copyProjectReviewPoint($copyProjectID, $projectID)
    {
        $points = $this->dao->select('*')->from(TABLE_OBJECT)
            ->where('deleted')->eq(0)
            ->andWhere('project')->eq($copyProjectID)
            ->fetchAll('id', false);

        if(!empty($points))
        {
            $object = new stdclass();
            foreach($points as $point)
            {
                $object->project     = $projectID;
                $object->execution   = $point->execution;
                $object->product     = $point->product;
                $object->from        = $point->from;
                $object->title       = $point->title;
                $object->category    = $point->category;
                $object->version     = $point->version;
                $object->type        = $point->type;
                $object->status      = $point->status;
                $object->enabled     = $point->enabled;
                $object->items       = $point->items;
                $object->createdBy   = $point->createdBy;
                $object->createdDate = $point->createdDate;
                $object->deleted     = $point->deleted;
                $object->end         = !empty($point->end) ? $point->end : NULL;
                $this->dao->insert(TABLE_OBJECT)->data($object)->exec();
            }
        }

        return true;
    }

    /**
     * Save QA.
     *
     * @param int  $copyProjectID
     * @param int  $projectID
     * @param int  $executionID
     * @param int  $lastExecutionID
     * @access public
     * @return void
     */
    public function saveQA($copyProjectID, $projectID, $executionID, $lastExecutionID)
    {
        $auditplans = $this->dao->select('*')->from(TABLE_AUDITPLAN)
            ->where('deleted')->eq(0)
            ->andWhere('project')->eq($copyProjectID)
            ->andWhere('execution')->eq($executionID)
            ->fetchAll();

        if(!empty($auditplans))
        {
            foreach($auditplans as $auditplan)
            {
                $insertAuditplan = new stdClass();
                $insertAuditplan->objectID      = $auditplan->objectID;
                $insertAuditplan->objectType    = $auditplan->objectType;
                $insertAuditplan->process       = $auditplan->process;
                $insertAuditplan->processType   = $auditplan->processType;
                $insertAuditplan->status        = 'wait';
                $insertAuditplan->project       = $projectID;
                $insertAuditplan->execution     = $lastExecutionID;
                $insertAuditplan->createdBy     = $this->app->user->account;
                $insertAuditplan->assignedTo    = $auditplan->assignedTo;
                $insertAuditplan->createdDate   = helper::now();

                $this->dao->insert(TABLE_AUDITPLAN)->data($insertAuditplan)->exec();

                if(!dao::isError())
                {
                    $auditplanID = $this->dao->lastInsertID();
                    $this->loadModel('action')->create('auditplan', $auditplanID, 'Opened');
                }
            }
        }
    }

    /**
     * Save task.
     *
     * @param  int    $copyProjectID
     * @param  int    $projectID
     * @param  int    $executionID
     * @param  int    $lastExecutionID
     * @param  array  $moduleList
     * @param  string $copyFrom
     * @access public
     * @return array
     */
    public function saveTask($copyProjectID, $projectID, $executionID, $lastExecutionID, $moduleList, $copyFrom = '')
    {
        $tasks = $this->dao->select('*')->from(TABLE_TASK)
            ->where('project')->eq($copyProjectID)
            ->andWhere('execution')->eq($executionID)
            ->andWhere('deleted')->eq('0')
            ->orderBy('isParent desc, id asc')
            ->fetchAll('id', false);

        $execution = $this->loadModel('execution')->getByID($executionID);
        $project   = $this->fetchByID($projectID);

        $insertIdList = array();
        if(!empty($tasks))
        {
            $extraFields = $this->loadModel('workflowfield')->getFieldPairs('task', '0');
            foreach($tasks as $task)
            {
                $insertTask = new stdClass();

                $insertTask->project     = $projectID;
                $insertTask->type        = $task->type;
                $insertTask->module      = !empty($moduleList[$task->module]) ? $moduleList[$task->module] : 0;
                $insertTask->name        = $task->name;
                $insertTask->pri         = $task->pri;
                $insertTask->status      = 'wait';
                $insertTask->desc        = $task->desc;
                $insertTask->mode        = $task->mode;
                $insertTask->execution   = $lastExecutionID;
                $insertTask->estimate    = $task->estimate;
                $insertTask->assignedTo  = $task->assignedTo == 'closed' ? '' : $task->assignedTo;
                $insertTask->keywords    = $task->keywords;
                $insertTask->mailto      = $task->mailto;
                $insertTask->openedBy    = $this->app->user->account;
                $insertTask->openedDate  = helper::now();
                $insertTask->parent      = $task->parent;
                $insertTask->isParent    = $task->isParent;
                $insertTask->path        = $task->path;
                $insertTask->isTpl       = $project->isTpl;
                $insertTask->vision      = $this->config->vision;

                /* 追加任务工作流扩展字段信息。 */
                if($copyFrom != 'project')
                {
                    foreach($extraFields as $field => $fieldName)
                    {
                        if($field && !empty($task->{$field})) $insertTask->{$field} = $task->{$field};
                    }
                }

                $this->dao->insert(TABLE_TASK)->data($insertTask)->exec();
                $lastTaskID = $this->dao->lastInsertId();
                $insertIdList[$task->id] = $lastTaskID;

                if(!dao::isError())
                {
                    $this->loadModel('action')->create('task', $lastTaskID, 'Opened', '');
                    if(!empty($insertTask->assignedTo)) $this->action->create('task', $lastTaskID, 'Assigned', '', $insertTask->assignedTo);
                }

                /* Save multi task. */
                if(!empty($task->mode))
                {
                    $taskTeams = $this->dao->select('*')->from(TABLE_TASKTEAM)->where('task')->eq($task->id)->orderBy('order,id')->fetchAll();

                    if(!empty($taskTeams))
                    {
                        foreach($taskTeams as $taskTeam)
                        {
                            $insertTaskTeam = new stdClass();

                            $insertTaskTeam->task     = $lastTaskID;
                            $insertTaskTeam->account  = $taskTeam->account;
                            $insertTaskTeam->estimate = $taskTeam->estimate;
                            $insertTaskTeam->consumed = 0;
                            $insertTaskTeam->left     = $taskTeam->estimate;
                            $insertTaskTeam->order    = $taskTeam->order;
                            $insertTaskTeam->status   = 'wait';

                            $this->dao->insert(TABLE_TASKTEAM)->data($insertTaskTeam)->exec();
                        }
                    }
                }

                /* Update kanban cell. */
                if($execution->type == 'kanban')
                {
                    $this->dao->update(TABLE_KANBANCELL)->set("`cards` = REPLACE(`cards`, ',{$task->id},', ',{$lastTaskID},')")->where('kanban')->eq($lastExecutionID)->andWhere('type')->eq('task')->andWhere('cards')->like("%,{$task->id},%")->exec();
                }
            }

            $insertTasks = $this->dao->select('id,parent,path')->from(TABLE_TASK)->where('id')->in(array_values($insertIdList))->fetchAll();
            foreach($insertTasks as $insertTask)
            {
                $updateTask = new stdClass();
                $updateTask->parent = zget($insertIdList, $insertTask->parent, 0);
                $updateTask->path   = ',';

                $pathList = explode(',', trim($insertTask->path, ','));
                foreach($pathList as $path)
                {
                    if(!isset($insertIdList[$path])) continue;
                    $updateTask->path .= $insertIdList[$path] . ',';
                }

                $this->dao->update(TABLE_TASK)->data($updateTask)->where('id')->eq($insertTask->id)->exec();
            }
        }

        /* Copy task's files. */
        $files = $this->dao->select('t1.*')->from(TABLE_FILE)->alias('t1')
            ->leftJoin(TABLE_TASK)->alias('t2')->on('t1.objectID=t2.id')
            ->where('t1.objectType')->eq('task')
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.extra')->ne('editor')
            ->andWhere('t2.project')->eq($copyProjectID)
            ->andWhere('t2.execution')->eq($executionID)
            ->fetchAll('id', false);

        $account = $this->app->user->account;
        $now     = helper::now();
        foreach($files as $file)
        {
            unset($file->id);

            $file->objectID  = $insertIdList[$file->objectID];
            $file->addedBy   = $account;
            $file->addedDate = $now;
            $this->dao->insert(TABLE_FILE)->data($file)->exec();
        }

        return $insertIdList;
    }

    /**
     * Save execution doc lib.
     *
     * @param int     $executionID
     * @param int     $lastExecutionID
     * @param int     $projectID
     * @access public
     * @return void
     */
    public function saveExecutionDocLib($executionID, $lastExecutionID, $projectID)
    {
        $executionDocLibs = $this->dao->select('*')->from(TABLE_DOCLIB)
            ->where('type')->eq('execution')
            ->andWhere('execution')->eq($executionID)
            ->andWhere('vision')->eq($this->config->vision)
            ->andWhere('deleted')->eq('0')
            ->fetchAll();

        if(!empty($executionDocLibs))
        {
            foreach($executionDocLibs as $executionDocLib)
            {
                $executionDocLib->project   = $projectID;
                $executionDocLib->execution = $lastExecutionID;
                $executionDocLib->addedDate = $executionDocLib->addedDate ?: null;
                $originDocLibID = $executionDocLib->id;
                unset($executionDocLib->id);
                $this->dao->insert(TABLE_DOCLIB)->data($executionDocLib)->exec();
                $executionDoclibId = $this->dao->lastInsertId();

                /* execution doc module */
                $executionModules = $this->dao->select('*')->from(TABLE_MODULE)
                    ->where('root')->eq($originDocLibID)
                    ->andWhere('type')->eq('doc')
                    ->andWhere('deleted')->eq('0')
                    ->orderBy('id asc')
                    ->fetchAll();
                $executionIdMap = array();
                if(!empty($executionModules))
                {
                    foreach($executionModules as $module)
                    {
                        $originModuleID = $module->id;
                        unset($module->id);
                        unset($module->root);
                        unset($module->path);
                        $this->dao->insert(TABLE_MODULE)->data($module)->exec();
                        $moduleID = $this->dao->lastInsertId();
                        $executionIdMap[$originModuleID] = $moduleID;

                        if(!empty($module->parent))
                        {
                            $path   = $this->dao->select('path')->from(TABLE_MODULE)->where('id')->eq($module->parent)->fetch('path');
                            $path  .= "{$moduleID},";
                            $parent = isset($executionIdMap[$module->parent]) ? $executionIdMap[$module->parent] : 0;
                        }
                        else
                        {
                            $path   = ",{$moduleID},";
                            $parent = 0;
                        }

                        $this->dao->update(TABLE_MODULE)
                            ->set('path')->eq($path)
                            ->set('root')->eq($executionDoclibId)
                            ->set('parent')->eq($parent)
                            ->where('id')->eq($moduleID)
                            ->limit(1)->exec();
                    }
                }
            }
        }
    }

    /**
     * Save project doc lib.
     *
     * @param int  $copyProjectID
     * @param int  $projectID
     * @access public
     * @return void
     */
    public function saveProjectDocLib($copyProjectID, $projectID)
    {
        $projectDocLibs = $this->dao->select('*')->from(TABLE_DOCLIB)
            ->where('type')->eq('project')
            ->andWhere('project')->eq($copyProjectID)
            ->andWhere('vision')->eq($this->config->vision)
            ->andWhere('deleted')->eq('0')
            ->fetchAll();

        if(!empty($projectDocLibs))
        {
            /* Delete origin project main lib. */
            $this->dao->delete()->from(TABLE_DOCLIB)
                ->where('type')->eq('project')
                ->andWhere('project')->eq((int)$projectID)
                ->andWhere('vision')->eq($this->config->vision)
                ->andWhere('name')->eq($this->lang->doclib->main['project'])
                ->exec();

            foreach($projectDocLibs as $projectDocLib)
            {
                $projectDocLib->project = $projectID;
                $originDocLibID = $projectDocLib->id;
                unset($projectDocLib->id);
                $this->dao->insert(TABLE_DOCLIB)->data($projectDocLib)->exec();
                $projectDoclibId = $this->dao->lastInsertId();

                /* project doc module */
                $projectModules = $this->dao->select('*')->from(TABLE_MODULE)
                    ->where('root')->eq($originDocLibID)
                    ->andWhere('type')->eq('doc')
                    ->andWhere('deleted')->eq('0')
                    ->fetchAll();
                $projectIdMap = array();
                if(!empty($projectModules))
                {
                    foreach($projectModules as $module)
                    {
                        $originModuleID = $module->id;
                        unset($module->id);
                        unset($module->root);
                        unset($module->path);
                        $this->dao->insert(TABLE_MODULE)->data($module)->exec();
                        $moduleID = $this->dao->lastInsertId();
                        $projectIdMap[$originModuleID] = $moduleID;

                        if(!empty($module->parent))
                        {
                            $path   = $this->dao->select('path')->from(TABLE_MODULE)->where('id')->eq($module->parent)->fetch('path');
                            $path  .= "{$moduleID},";
                            $parent = isset($projectIdMap[$module->parent]) ? $projectIdMap[$module->parent] : 0;
                        }
                        else
                        {
                            $path   = ",{$moduleID},";
                            $parent = 0;
                        }

                        $this->dao->update(TABLE_MODULE)
                            ->set('path')->eq($path)
                            ->set('root')->eq($projectDoclibId)
                            ->set('parent')->eq($parent)
                            ->where('id')->eq($moduleID)
                            ->limit(1)->exec();
                    }
                }
            }
        }
    }

    /**
     * Save team.
     *
     * @param int     $copyObjectID
     * @param int     $objectID
     * @param string  $type
     * @access public
     * @return void
     */
    public function saveTeam($copyObjectID, $objectID, $type = 'project')
    {
        $teams = $this->dao->select('*')->from(TABLE_TEAM)
            ->where('type')->eq($type)
            ->andWhere('root')->eq($copyObjectID)
            ->fetchAll();

        $this->loadModel('execution');
        $days = $this->dao->select('days')->from(TABLE_PROJECT)->where('id')->eq($objectID)->fetch('days');
        if(!empty($teams))
        {
            $today = helper::today();
            foreach($teams as $member)
            {
                $insertMenber = new stdClass();
                $insertMenber->root    = $objectID;
                $insertMenber->type    = $type;
                $insertMenber->account = $member->account;
                $insertMenber->role    = $member->role;
                $insertMenber->limited = $member->limited;
                $insertMenber->join    = $today;
                $insertMenber->days    = $days;
                $insertMenber->hours   = $this->config->execution->defaultWorkhours;

                $this->dao->replace(TABLE_TEAM)->data($insertMenber)->exec();
            }

            if($type == 'project')
            {
                $acl = $this->dao->select('acl')->from(TABLE_PROJECT)->where('id')->eq($objectID)->fetch('acl');
                if($acl != 'open') $this->loadModel('user')->updateUserView(array($objectID), 'project');
            }
        }
    }

    /**
     * Save whitelist.
     *
     * @param mixed $whitelist
     * @param mixed $executionID
     * @access public
     * @return void
     */
    public function saveWhitelist($whitelist, $executionID)
    {
        if($whitelist)
        {
            $whitelist = array_filter(explode(',', $whitelist));
            foreach($whitelist as $account)
            {
                $data = new stdClass();
                $data->account    = $account;
                $data->objectType = 'sprint';
                $data->objectID   = $executionID;
                $data->type       = 'whitelist';
                $data->source     = 'add';
                $this->dao->insert(TABLE_ACL)->data($data)->exec();
            }
        }
    }

    /**
     * Save stakeholder.
     *
     * @param int  $copyProjectID
     * @param int  $projectID
     * @access public
     * @return void
     */
    public function saveStakeholder($copyProjectID, $projectID)
    {
        $stakeholders = $this->dao->select('*')->from(TABLE_STAKEHOLDER)
            ->where('objectType')->eq('project')
            ->andWhere('objectID')->eq($copyProjectID)
            ->fetchAll();

        if(!empty($stakeholders))
        {
            foreach($stakeholders as $stakeholder)
            {
                $insertStakeholders = new stdClass();
                $insertStakeholders->objectID    = $projectID;
                $insertStakeholders->objectType  = 'project';
                $insertStakeholders->user        = $stakeholder->user;
                $insertStakeholders->type        = $stakeholder->type;
                $insertStakeholders->key         = $stakeholder->key;
                $insertStakeholders->createdBy   = $this->app->user->account;
                $insertStakeholders->createdDate = helper::now();

                $this->dao->insert(TABLE_STAKEHOLDER)->data($insertStakeholders)->exec();
            }
        }
    }

    /**
     * Save group.
     *
     * @param int  $copyProjectID
     * @param int  $projectID
     * @access public
     * @return void
     */
    public function saveGroup($copyProjectID, $projectID)
    {
        $groups = $this->dao->select('*,acl')->from(TABLE_GROUP)
            ->where('project')->eq($copyProjectID)
            ->andWhere('vision')->eq($this->config->vision)
            ->fetchAll('id');

        $groupPrivs = $this->dao->select('*')->from(TABLE_GROUPPRIV)->where('`group`')->in(array_keys($groups))->fetchGroup('group');

        if(!empty($groups))
        {
            foreach($groups as $groupID => $group)
            {
                $insertGroups = new stdClass();
                $insertGroups->project    = $projectID;
                $insertGroups->vision     = $group->vision;
                $insertGroups->name       = $group->name;
                $insertGroups->role       = $group->role;
                $insertGroups->desc       = $group->desc;
                $insertGroups->acl        = $group->acl;
                $insertGroups->developer  = $group->developer;

                $this->dao->insert(TABLE_GROUP)->data($insertGroups)->exec();
                $lastGroupID = $this->dao->lastInsertID();

                /* Add group privs. */
                if(!empty($groupPrivs[$groupID]))
                {
                    foreach($groupPrivs[$groupID] as $groupPriv)
                    {
                        $priv = new stdClass();
                        $priv->group  = $lastGroupID;
                        $priv->module = $groupPriv->module;
                        $priv->method = $groupPriv->method;
                        $this->dao->insert(TABLE_GROUPPRIV)->data($priv)->exec();
                    }
                }

                /* Add user group. */
                $groupID    = $group->id;
                $userGroups = $this->dao->select('*')->from(TABLE_USERGROUP)
                    ->where('`group`')->eq($groupID)
                    ->fetchAll();

                if(!empty($userGroups))
                {
                    foreach($userGroups as $userGroup)
                    {
                        $insertUserGroup = new stdClass();

                        $insertUserGroup->account = $userGroup->account;
                        $insertUserGroup->group   = $lastGroupID;

                        $this->dao->insert(TABLE_USERGROUP)->data($insertUserGroup)->exec();
                    }
                }
            }
        }
    }

    /**
     * Save RD kanban.
     *
     * @param  int    $executionID
     * @param  int    $lastExecutionID
     * @access public
     * @return void
     */
    public function saveKanban($executionID, $lastExecutionID)
    {
        $this->loadModel('kanban');
        $execution = new stdclass();
        $execution->id    = $lastExecutionID;
        $execution->space = 0;
        $this->kanban->copyRegions($execution, $executionID, 'execution', 'updateTaskCell');
    }

    /**
     * Set menu of project module.
     *
     * @param  int    $projectID
     * @access public
     * @return int|false
     */
    public function setMenu($projectID)
    {
        $projectID = parent::setMenu($projectID);
        $project   = $this->getByID($projectID);

        if(!$project) return false;

        $model         = isset($project->model) ? $project->model : '';
        $workflowGroup = $this->loadModel('workflowgroup')->getById($project->workflowGroup);

        if($model == 'ipd')
        {
            $this->loadModel('baseline');
            $objectList = $this->lang->baseline->ipd->pointList;

            unset($objectList['other']);
            $this->lang->baseline->ipd->objectList = $this->lang->baseline->objectList;
            $this->lang->baseline->objectList = $objectList + $this->lang->baseline->objectList;
        }

        $this->loadModel('workflowgroup');
        $featureList = $this->config->featureGroup->project;
        $menuKey     = in_array($model, array('scrum', 'agileplus')) ? 'scrum' : 'waterfall';
        $flowID      = $workflowGroup ? $workflowGroup->id : 0;

        if($flowID)
        {
            $hasPssp        = true;
            $hasDeliverable = true;
            foreach($featureList as $feature)
            {
                if(!$this->workflowgroup->hasFeature($flowID, $feature, $workflowGroup))
                {
                    if($feature == 'measrecord')   $feature = 'report';
                    if($feature == 'process')      $feature = 'pssp';
                    if($feature == 'gapanalysis')  $feature = 'train';
                    if($feature == 'researchplan') $feature = 'research';
                    unset($this->lang->{$menuKey}->menu->other['dropMenu']->{$feature});

                    /* 流程中关闭过程，则将QA导航链接替换为交付物检查，删掉过程检查导航。*/
                    if($feature == 'pssp')
                    {
                        unset($this->lang->{$menuKey}->menu->auditplan['subMenu']->auditplan);
                        $hasPssp = false;
                    }

                    if($feature == 'deliverable')
                    {
                        unset($this->lang->{$menuKey}->menu->deliverable);
                        unset($this->lang->{$menuKey}->menu->auditplan['subMenu']->deliverable);
                        $hasDeliverable = false;
                        if($model != 'ipd') unset($this->lang->{$menuKey}->menu->review);
                    }

                    if($feature == 'change') unset($this->lang->{$menuKey}->menu->projectchange);
                }

                if(isset($this->lang->{$menuKey}->menu->other['dropMenu']->auditplan))
                {
                    if(!$hasPssp && $hasDeliverable)  $this->lang->{$menuKey}->menu->other['dropMenu']->auditplan['link'] = str_replace(array('auditplan', 'browse'), array('project', 'deliverablechecklist'), $this->lang->{$menuKey}->menu->other['dropMenu']->auditplan['link']);
                    if(!$hasPssp && !$hasDeliverable) $this->lang->{$menuKey}->menu->other['dropMenu']->auditplan['link'] = str_replace(array('auditplan', 'browse'), array('nc', 'browse'), $this->lang->{$menuKey}->menu->other['dropMenu']->auditplan['link']);
                }

                /* 开启项目流程后删除评审设置。 */
                if(!empty($workflowGroup->objectID))
                {
                    unset($this->lang->{$menuKey}->menu->settings['subMenu']->approval);
                }
            }

            if($menuKey == 'waterfall')
            {
                if(!$this->workflowgroup->hasFeature($flowID, 'track', $workflowGroup)) unset($this->lang->waterfall->menu->track);
                if(!$this->workflowgroup->hasFeature($flowID, 'cm', $workflowGroup))    unset($this->lang->waterfall->menu->cm);
            }
        }

        /* Move the Gantt navigation to the first one for waterfall project menu. */
        if(in_array($model, array('waterfall', 'waterfallplus', 'ipd')))
        {
            list($stageCommon) = explode('|', $this->lang->waterfall->menu->execution['link']);
            $this->lang->waterfall->menu->execution['link'] = "{$stageCommon}|programplan|browse|projectID=$projectID&productID=0&type=gantt";
            if($this->app->rawMethod == 'execution') $this->lang->waterfall->menu->execution['subModule'] .= ',project';
        }

        if(!empty($project->isTpl))
        {
            /* 设置模板项目的AppName。 */
            $this->lang->projectCommon   = $this->lang->project->template;
            $this->lang->project->common = $this->lang->project->template;

            unset($this->lang->project->menu->index);
            unset($this->lang->project->menu->story);
            unset($this->lang->project->menu->projectplan);
            unset($this->lang->project->menu->qa);
            unset($this->lang->project->menu->design);
            unset($this->lang->project->menu->build);
            unset($this->lang->project->menu->release);
            unset($this->lang->project->menu->devops);
            unset($this->lang->project->menu->track);
            unset($this->lang->project->menu->review);
            unset($this->lang->project->menu->cm);
            unset($this->lang->project->menu->deliverable);
            unset($this->lang->project->menu->projectchange);
            unset($this->lang->project->menu->projectchange);
            unset($this->lang->project->menu->estimation);
            unset($this->lang->project->menu->weekly);
            unset($this->lang->project->menu->research);
            unset($this->lang->project->menu->report);
            unset($this->lang->project->menu->train);
            unset($this->lang->project->menu->kanban);
            unset($this->lang->project->menu->burn);
            unset($this->lang->project->menu->effort);
            unset($this->lang->project->menu->settings['subMenu']->whitelist);
            unset($this->lang->project->menu->settings['subMenu']->products);
            unset($this->lang->project->menu->settings['subMenu']->stakeholder);
            unset($this->lang->project->menu->settings['subMenu']->module);
            if(empty($workflowGroup->objectID)) unset($this->lang->project->menu->settings['subMenu']->workflow);

            /* 将甘特图提取到二级导航的任务后面。 */
            if(!empty($this->lang->project->menu->view['subMenu']->gantt))
            {
                $this->lang->project->menu->gantt = $this->lang->project->menu->view['subMenu']->gantt;

                $taskOrder = 0;
                foreach($this->lang->project->menuOrder as $order => $menu) if($menu == 'task') $taskOrder = $order;
                $this->lang->project->menuOrder[$taskOrder + 1] = 'gantt';
            }

            /* 将QA和过程提取到二级导航的文档后面。 */
            $docOrder = 0;
            foreach($this->lang->project->menuOrder as $order => $menu)
            {
                if($menu == 'doc') $docOrder = $order;
            }

            if(!empty($this->lang->project->menu->other['dropMenu']->pssp))
            {
                $this->lang->project->menu->pssp = $this->lang->project->menu->other['dropMenu']->pssp;

                $this->lang->project->menuOrder[$docOrder + 1] = 'pssp';
            }

            if(!empty($this->lang->project->menu->other['dropMenu']->auditplan))
            {
                $this->lang->project->menu->auditplan = $this->lang->project->menu->other['dropMenu']->auditplan;
                $this->lang->project->menuOrder[$docOrder + 2] = 'auditplan';
            }

            unset($this->lang->project->menu->view);
            unset($this->lang->project->menu->other);
        }
        return $projectID;
    }

    /**
     * 检查名称唯一性.
     * Check name unique.
     *
     * @param  array  $names
     * @access public
     * @return bool
     */
    public function checkNameUnique($names)
    {
        $names = array_filter($names);
        return count(array_unique($names)) == count($names);
    }

    /**
     * 创建一个项目。
     * Create a project.
     *
     * @param  object   $project
     * @param  object   $postData
     * @access public
     * @return int|bool
     */
    public function create($project, $postData)
    {
        $isLinkStory = $this->post->isLinkStory == 'on' ? true : false;
        $charter     = $this->post->charter;
        if(isset($_POST['isLinkStory'])) unset($_POST['isLinkStory']);

        $projectID = parent::create($project, $postData);
        if(dao::isError()) return false;

        if($projectID)
        {
            /* 插入默认的交付物。 */
            $project = $this->fetchByID($projectID);
            $this->addDefaultDeliverable((int)$projectID, (int)$project->workflowGroup);

            if($this->config->edition == 'ipd' && !empty($isLinkStory))
            {
                $executionID = $projectID;
                if(empty($project->multiple)) $executionID = $this->loadModel('execution')->getNoMultipleID($projectID);

                $roadmap  = $this->dao->select('roadmap')->from(TABLE_CHARTER)->where('id')->eq((int)$charter)->fetch('roadmap');
                $stories  = $this->dao->select('t1.story')->from(TABLE_ROADMAPSTORY)->alias('t1')
                    ->leftJoin(TABLE_STORY)->alias('t2')->on('t1.story=t2.id')
                    ->where('t1.roadmap')->eq($roadmap)
                    ->andWhere('t2.type')->eq('requirement')
                    ->fetchPairs();

                if(count($stories)) $this->execution->linkStory($executionID, $stories, '', array(), 'requirement');
            }

            /* 插入不可裁剪的活动裁剪记录。 */
            $this->loadModel('pssp')->createProjectDefaultData($projectID);
        }

        return $projectID;
    }

    /**
     * 关闭项目并更改其状态
     * Close project and update status.
     *
     * @param  int    $projectID
     * @param  object $project
     *
     * @access public
     * @return array|false
     */
    public function close($projectID, $project)
    {
        $oldProject   = $this->getByID($projectID);
        $deliverables = $project->deliverable;
        unset($project->deliverable);

        $changes = parent::close($projectID, $project);
        if(dao::isError()) return false;

        $this->saveDeliverable($oldProject, $deliverables);
        $project = $this->getByID($projectID);

        unset($project->deliverable);
        unset($oldProject->deliverable); // 交付物不记changes
        $changes = common::createChanges($oldProject, $project);

        $this->loadModel('action');
        $this->app->loadLang('nc');
        if($project->model == 'scrum') $executionIdList = $this->dao->select('id')->from(TABLE_PROJECT)->where('project')->eq($projectID)->andWhere('status')->eq('doing')->fetchPairs();
        if($project->model != 'scrum') $stageIdList     = $this->dao->select('id,attribute')->from(TABLE_PROJECT)->where('project')->eq($projectID)->andWhere('status')->eq('doing')->fetchPairs();
        $notSubmitDeliverables = $this->getWaitDeliverableList($projectID, 'id_desc');
        $submitStageList       = $this->loadModel('deliverable')->buildStageList($project->workflowGroup);
        foreach($notSubmitDeliverables as $notSubmitDeliverable)
        {
            if(!isset($notSubmitDeliverable->stages) || $oldProject->status != 'doing') continue;

            foreach($notSubmitDeliverable->stages as $stage)
            {
                if(empty($stage->required)) continue;

                $this->lang->nc->severityList = array_filter($this->lang->nc->severityList);

                $nc = new stdClass();
                $nc->project      = $projectID;
                $nc->deliverable  = $notSubmitDeliverable->id;
                $nc->status       = 'active';
                $nc->severity     = array_key_first($this->lang->nc->severityList);
                $nc->title        = zget($submitStageList, $stage->stage, '') . $this->lang->comma . $this->lang->project->notSubmit . $notSubmitDeliverable->name;
                $nc->createdBy    = 'system';
                $nc->createdDate  = helper::now();
                $nc->assignedTo   = $project->PM;
                $nc->assignedDate = helper::today();

                if(!empty($executionIdList))
                {
                    foreach($executionIdList as $executionID)
                    {
                        $nc->execution = $executionID;
                        $this->dao->insert(TABLE_NC)->data($nc)->exec();
                        $ncID = $this->dao->lastInsertID();
                        $this->action->create('nc', $ncID, 'Opened', '', '', 'system');
                    }
                }
                elseif(!empty($stageIdList))
                {
                    if(!in_array($stage->stage, $stageIdList)) continue;

                    $this->dao->insert(TABLE_NC)->data($nc)->exec();
                    $ncID = $this->dao->lastInsertID();
                    $this->action->create('nc', $ncID, 'Opened', '', '', 'system');
                }
            }
        }

        return $changes;
    }

    /**
     * 添加默认交付物。
     * Add default deliverable.
     *
     * @param  int    $projectID
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function addDefaultDeliverable($projectID, $groupID)
    {
        $defaultDeliverables = $this->dao->select('id, name')->from(TABLE_DELIVERABLE)
            ->where('workflowGroup')->eq($groupID)
            ->andWhere('systemList')->eq('1')
            ->andWhere('deleted')->eq('0')
            ->fetchPairs();

        $projectDeliverables = $this->dao->select('deliverable')->from(TABLE_PROJECTDELIVERABLE)->where('project')->eq($projectID)->andWhere('deliverable')->in(array_keys($defaultDeliverables))->fetchPairs();

        if(count($projectDeliverables) == count($defaultDeliverables)) return; // 说明已经内置过了。

        $approvals = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
            ->where('objectType')->eq('deliverable')
            ->andWhere('objectID')->in(array_keys($defaultDeliverables))
            ->fetchPairs();

        $this->loadModel('action');
        $projectDeliverable = new stdclass();
        $projectDeliverable->project     = $projectID;
        $projectDeliverable->submitFrom  = $projectID;
        $projectDeliverable->createdBy   = 'system';
        $projectDeliverable->createdDate = helper::now();
        foreach($defaultDeliverables as $deliverableID => $deliverableName)
        {
            if(isset($projectDeliverables[$deliverableID])) continue; // 说明已经存在了。

            $projectDeliverable->hasApproval = empty($approvals[$deliverableID]) ? 0 : 1;
            $projectDeliverable->status      = 'draft';
            $projectDeliverable->deliverable = $deliverableID;
            $projectDeliverable->name        = $deliverableName;
            $this->dao->insert(TABLE_PROJECTDELIVERABLE)->data($projectDeliverable)->exec();
            $deliverableID = $this->dao->lastInsertId();
            $this->action->create('projectdeliverable', $deliverableID, 'submited');
        }
    }

    /**
     * 替换交付物。
     * Replace deliverable.
     *
     * @param  int    $projectID
     * @param  int    $oldGroupID
     * @param  int    $newGroupID
     * @access public
     * @return void
     */
    public function modifyWorkflowGroup($projectID, $oldGroupID, $newGroupID)
    {
        $oldDeliverables    = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($oldGroupID)->andWhere('deleted')->eq('0')->andWhere('status')->ne('hidden')->fetchPairs();
        $newDeliverables    = $this->dao->select('name,id')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($newGroupID)->andWhere('deleted')->eq('0')->andWhere('status')->ne('hidden')->fetchPairs();
        $otherDeliverableID = $this->dao->select('id')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($newGroupID)->andWhere('category')->eq('other')->fetch('id');
        $otherApprovalID    = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)->where('objectType')->eq('deliverable')->andWhere('objectID')->eq($otherDeliverableID)->fetch('objectID');

        $idList             = $this->dao->select('id')->from(TABLE_PROJECT)->where('id')->eq($projectID)->orWhere('project')->eq($projectID)->fetchPairs();
        $deliverableObjects = $this->dao->select('object')->from(TABLE_REVIEW)->where('project')->eq($projectID)->andWhere('type')->eq('deliverable')->fetchPairs();
        foreach($oldDeliverables as $oldDeliverableID => $oldDeliverableName)
        {
            $newID = isset($newDeliverables[$oldDeliverableName]) ? $newDeliverables[$oldDeliverableName] : $otherDeliverableID;
            $exist = $this->dao->select('id')->from(TABLE_PROJECTDELIVERABLE)->where('deliverable')->eq($newID)->andWhere('project')->in($idList)->fetch('id');
            if(!$exist) $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('deliverable')->eq($newID)->where('deliverable')->eq($oldDeliverableID)->andWhere('project')->in($idList)->exec();
            $this->dao->update(TABLE_PROGRAMOUTPUT)->set('output')->eq($newID)->where('output')->eq($oldDeliverableID)->andWhere('project')->eq($projectID)->exec();
            $this->dao->update(TABLE_OBJECT)->set('category')->eq($newID)->where('id')->in(array_keys($deliverableObjects))->andWhere('category')->eq($oldDeliverableID)->exec(); // 更新交付物评审的对象分类。

            if(isset($newDeliverables[$oldDeliverableName]))
            {
                $this->dao->update(TABLE_DESIGN)->set('type')->eq($newID)->where('type')->eq($oldDeliverableID)->andWhere('project')->eq($projectID)->exec();
            }
        }

        /* 突然有评审流程了。*/
        if($otherApprovalID)
        {
            $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('hasApproval')->eq('1')->where('deliverable')->eq($otherDeliverableID)->exec();
        }
        else
        {
            $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('hasApproval')->eq('0')->where('deliverable')->eq($otherDeliverableID)->andWhere('status')->ne('reviewing')->exec();
        }

        $oldProcesses   = $this->dao->select('id,name')->from(TABLE_PROCESS)->where('workflowGroup')->eq($oldGroupID)->fetchPairs();
        $newProcesses   = $this->dao->select('name,id')->from(TABLE_PROCESS)->where('workflowGroup')->eq($newGroupID)->fetchPairs();
        $otherProcessID = $this->dao->select('id')->from(TABLE_PROCESS)->where('workflowGroup')->eq($newGroupID)->andWhere('abbr')->eq('OTHER')->fetch('id');

        foreach($oldProcesses as $oldProcessID => $oldProcessName)
        {
            $newID = isset($newProcesses[$oldProcessName]) ? $newProcesses[$oldProcessName] : $otherProcessID;
            $this->dao->update(TABLE_PROGRAMACTIVITY)->set('process')->eq($newID)->where('process')->eq($oldProcessID)->andWhere('project')->eq($projectID)->exec();
            $this->dao->update(TABLE_PROGRAMOUTPUT)->set('process')->eq($newID)->where('process')->eq($oldProcessID)->andWhere('project')->eq($projectID)->exec();
        }

        $oldActivities   = $this->dao->select('id,name')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($oldGroupID)->fetchPairs();
        $newActivities   = $this->dao->select('name,id')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($newGroupID)->fetchPairs();
        $otherActivityID = $this->dao->select('id')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($newGroupID)->andWhere('name')->eq($this->lang->other)->fetch('id');

        foreach($oldActivities as $oldActivityID => $oldActivityName)
        {
            $newID = isset($newActivities[$oldActivityName]) ? $newActivities[$oldActivityName] : $otherActivityID;
            $this->dao->update(TABLE_PROGRAMACTIVITY)->set('activity')->eq($newID)->where('activity')->eq($oldActivityID)->andWhere('project')->eq($projectID)->exec();
            $this->dao->update(TABLE_PROGRAMOUTPUT)->set('activity')->eq($newID)->where('activity')->eq($oldActivityID)->andWhere('project')->eq($projectID)->exec();
        }

        $oldDecisions = $this->dao->select('id,category')->from(TABLE_DECISION)->where('workflowGroup')->eq($oldGroupID)->fetchPairs();
        $newDecisions = $this->dao->select('category,id')->from(TABLE_DECISION)->where('workflowGroup')->eq($newGroupID)->fetchPairs();

        foreach($oldDecisions as $oldDecisionID => $oldDecisionCategory)
        {
            $newID = isset($newDecisions[$oldDecisionCategory]) ? $newDecisions[$oldDecisionCategory] : 0;
            if(!$newID) continue;
            $this->dao->update(TABLE_OBJECT)->set('category')->eq($newID)->where('category')->eq($oldDecisionID)->andWhere('project')->eq($projectID)->andWhere('type')->eq('decision')->exec();
        }
    }

    /**
     * 获取项目交付物键值对。
     * Get deliverable pairs.
     *
     * @param  int    $projectID
     * @param  string $status
     * @access public
     * @return array
     */
    public function getDeliverablePairs($projectID, $status = '', $frozen = 'all')
    {
        $projectIdList = $this->dao->select('id')->from(TABLE_PROJECT)->where('project')->eq($projectID)->orWhere('id')->eq($projectID)->fetchPairs();
        return $this->dao->select('id, name')->from(TABLE_PROJECTDELIVERABLE)
            ->where('project')->in($projectIdList)
            ->beginIF($status)->andWhere('status')->eq($status)->fi()
            ->beginIF($frozen != 'all')->andWhere('frozen')->eq($frozen)->fi()
            ->fetchPairs();
    }

    /**
     * 获取按照交付物类型分组的项目交付物。
     * Get deliverable group by category.
     *
     * @param  int    $projectID
     * @param  string $status
     * @access public
     * @return array
     */
    public function getDeliverableGroupByCategory($projectID, $status = '')
    {
        $project       = $this->fetchByID($projectID);
        $categories    = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($project->workflowGroup)->fetchPairs();
        $projectIdList = $this->dao->select('id')->from(TABLE_PROJECT)->where('project')->eq($projectID)->orWhere('id')->eq($projectID)->fetchPairs();
        $deliverables  = $this->dao->select('t1.id, t1.name, t1.deliverable, t1.doc, t1.docVersion, t1.status, t1.review, t2.category, t2.systemList, t4.items')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')
            ->leftJoin(TABLE_REVIEW)->alias('t3')->on('t1.review = t3.id')
            ->leftJoin(TABLE_OBJECT)->alias('t4')->on('t3.object = t4.id')
            ->where('t1.project')->in($projectIdList)
            ->andWhere('t2.workflowGroup')->eq($project->workflowGroup)
            ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            ->fetchAll();

        /* 开启项目变更时，过滤掉有更新的文档交付物。*/
        $hasChange = $this->loadModel('workflowGroup')->hasFeature($project->workflowGroup, 'change');
        if($hasChange)
        {
            $docIdList   = array_filter(array_column($deliverables, 'doc'));
            $docVersions = $this->dao->select('id,version')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchAll('id');
            foreach($deliverables as $key => $deliverable)
            {
                $docInfo       = $deliverable->doc ? $docVersions[$deliverable->doc] : null;
                $versionStatus = $this->getVersionStatus($projectID, $deliverable, $docInfo);
                if($versionStatus == 'updated') unset($deliverables[$key]);
            }
        }

        $deliverableList = array();
        foreach($deliverables as $deliverable)
        {
            $items   = !empty($deliverableList[$deliverable->deliverable]['items']) ? $deliverableList[$deliverable->deliverable]['items'] : array();
            $items[] = array('text' => $deliverable->name, 'value' => $deliverable->id);
            $deliverableList[$deliverable->deliverable] = array('text' => $categories[$deliverable->deliverable], 'value' => $deliverable->deliverable, 'items' => $items);
        }
        return $deliverableList;
    }

    /**
     * 获取项目可提交评审交付物键值对。
     * Get deliverable pairs for submit review.
     *
     * @param  int    $projectID
     * @param  int    $categoryID
     * @param  int    $reviewID
     * @param  int    $deliverableID
     * @access public
     * @return array
     */
    public function getCanSubmitDeliverablePairs($projectID, $categoryID = 0, $reviewID = 0, $deliverableID = 0)
    {
        $projectIdList = $this->dao->select('id')->from(TABLE_PROJECT)->where('project')->eq($projectID)->orWhere('id')->eq($projectID)->fetchPairs();
        $deliverables  = $this->dao->select('t1.*, t2.category, t2.systemList, t4.items')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')
            ->leftJoin(TABLE_REVIEW)->alias('t3')->on('t1.review = t3.id')
            ->leftJoin(TABLE_OBJECT)->alias('t4')->on('t3.object = t4.id')
            ->where('t1.project')->in($projectIdList)
            ->andWhere('t1.hasApproval')->eq(1)
            ->beginIF($categoryID)->andWhere('t1.deliverable')->eq($categoryID)->fi()
            ->beginIF($deliverableID)->orWhere('t1.id')->eq($deliverableID)->fi()
            ->fetchAll('id');

        $docIdList = array_column($deliverables, 'doc');
        $docIdList = array_unique($docIdList);

        $deliverablePairs = array();
        $docList          = $this->dao->select('*')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchAll('id', false);
        foreach($deliverables as $deliverable)
        {
            if($categoryID && $deliverable->deliverable != $categoryID) continue;

            /* 过滤无数据的内置交付物。*/
            if(!empty($deliverable->systemList))
            {
                $objectData  = $this->loadModel('review')->getTemplateBlockData($categoryID, $projectID);
                $objectItems = isset($objectData['items']) ? json_decode($objectData['items'], true) : array();
                if(empty($objectItems)) continue;
            }

            $doc           = zget($docList, $deliverable->doc, null);
            $versionStatus = $this->getVersionStatus($projectID, $deliverable, $doc);
            $hasUpdated    = $versionStatus == 'updated' && $deliverable->status == 'pass';
            if(!$reviewID && (!$deliverable->review || $hasUpdated))
            {
                $deliverablePairs[$deliverable->id] = $deliverable->name;
            }
            elseif($reviewID && ($hasUpdated || !$deliverable->review || in_array($deliverable->status, array('fail', 'draft'))))
            {
                $deliverablePairs[$deliverable->id] = $deliverable->name;
            }

        }

        return $deliverablePairs;
    }

    /**
     * 获取项目交付物。
     * Get project deliverable.
     *
     * @param  int    $deliverableID
     * @param  int    $reviewID
     * @access public
     * @return object
     */
    public function getDeliverableByID($deliverableID, $reviewID = 0)
    {
        $deliverable = $this->dao->select('t1.*, t2.activity, t2.module, t2.category, t2.name AS deliverableName, t2.systemList')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')->where('t1.id')->eq($deliverableID)->fetch();

        $deliverable->stages   = $this->dao->select('stage,`required`')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->eq($deliverable->deliverable)->fetchPairs();
        $deliverable->reviewID = $deliverable->review;

        /* 取出所有交付物评审的历史记录。 */
        $reviews = $this->dao->select('id,version,isBaseline,deleted')->from(TABLE_REVIEW)->where('deliverable')->eq($deliverableID)->orderBy('id_desc')->fetchAll('id');
        $actions = $this->loadModel('action')->getList('projectdeliverable', $deliverable->id);

        if($deliverable->hasApproval)
        {
            foreach($reviews as $id => $review)
            {
                $reviewActions = $this->action->getList('review', $id);

                /* 删除评审的编辑操作，将评审的创建操作转换成提交评审操作。*/
                foreach($reviewActions as $actionID => $reviewAction)
                {
                    if($reviewAction->action == 'edited')
                    {
                        unset($reviewActions[$actionID]);
                    }
                    elseif($reviewAction->action == 'opened')
                    {
                        $reviewAction->action = 'submitedreview';
                    }
                }

                $actions = array_merge($actions, $reviewActions);
                if($review->deleted == '1') unset($reviews[$id]);
            }
        }

        /* 按照日期从小往大排序。*/
        usort($actions, function($a, $b) {
            return strtotime($a->date) <=> strtotime($b->date);
        });

        $deliverable->actions = $actions;
        $deliverable->reviews = $reviews;
        $deliverable->files   = array();
        $deliverable->items   = $deliverable->review ? $this->dao->select('t2.items')->from(TABLE_REVIEW)->alias('t1')->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object = t2.id')->where('t1.id')->eq($deliverable->review)->fetch('items') : '';

        if($reviewID)
        {
            $deliverable->review = $this->dao->select('t1.*, t2.data, t2.items, t2.category, t1.isBaseline')->from(TABLE_REVIEW)->alias('t1')->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object = t2.id')->where('t1.deliverable')->eq($deliverableID)->andWhere('t1.id')->eq($reviewID)->fetch();
        }
        else
        {
            $deliverable->review = $this->dao->select('t1.*, t2.data, t2.items, t2.category, t1.isBaseline')->from(TABLE_REVIEW)->alias('t1')->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object = t2.id')->where('t1.id')->eq($deliverable->reviewID)->fetch();
        }

        if($deliverable->review)
        {
            $deliverable->data  = $this->loadModel('review')->parseDocURL($deliverable->review->data);
            $deliverable->files = $this->loadModel('file')->getByObject('review', $deliverable->review->id);
        }

        $doc = null;
        if($deliverable->doc) $doc  = $this->loadModel('doc')->fetchByID($deliverable->doc);
        $deliverable->versionStatus = $this->getVersionStatus($deliverable->project, $deliverable, $doc);

        $deliverable->docInfo = null;
        if($deliverable->doc)
        {
            $docVersion = isset($deliverable->review->docVersion) ? $deliverable->review->docVersion : 0;
            $deliverable->docInfo = $this->loadModel('doc')->getByID($deliverable->doc, (int)$docVersion);
        }

        $project = $this->fetchByID((int)$deliverable->project);
        if($project->type != 'project') $project = $this->fetchByID((int)$project->project);

        $deliverable->editLink       = '';
        $deliverable->linkAttr       = '';
        $deliverable                 = $this->appendEditLink($deliverable, $deliverable->docInfo, $project->id);
        $submitFromPairs             = $this->getSubmitFromPairs((int)$this->session->project);
        $deliverable->submitFromName = zget($submitFromPairs, $deliverable->submitFrom, '');

        $pendingReviews = $this->loadModel('approval')->getPendingReviews('review');
        $deliverable->isPending = !empty($pendingReviews[$deliverable->reviewID]);

        $approval = $this->dao->select('max(approval) as approval')->from(TABLE_APPROVALOBJECT)
            ->where('objectType')->eq('review')
            ->andWhere('objectID')->eq($deliverable->reviewID)
            ->fetch('approval');
        $deliverable->approval = $approval ? $approval : 0;

        return $deliverable;
    }

    /**
     * 获取项目的交付物列表。
     * Get project deliverable list.
     *
     * @param  int         $projectID
     * @param  string      $browseType
     * @param  int|string  $param
     * @param  string      $orderBy
     * @param  object|null $pager
     *
     * @access public
     * @return array
     */
    public function getDeliverableList($projectID, $browseType = 'normal', $param = 0, $orderBy = 'id_desc', $pager = null)
    {
        if($browseType == 'wait' || $this->session->deliverableBrowseType == 'wait') return $this->getWaitDeliverableList($projectID, $orderBy, $pager);
        $moduleID = $browseType == 'bymodule' ? (int)$param : 0;

        $query = '';
        if($browseType == 'bysearch')
        {
            $queryID = (int)$param;
            $query   = $queryID ? $this->loadModel('search')->getQuery($queryID) : '';
            if($query)
            {
                $this->session->set('projectDeliverableQuery', $query->sql);
                $this->session->set('projectDeliverableForm',  $query->form);
            }
            if($this->session->projectDeliverableQuery == false) $this->session->set('projectDeliverableQuery', ' 1=1');
            $query = $this->session->projectDeliverableQuery;
            $query = str_replace(array('`createdBy`','`createdDate`', '`name`', '`id`', '`status`', '`project`', '`deliverable`'), array('t1.createdBy','t1.createdDate', 't1.name', 't1.id', 't1.status', 't1.project', 't1.deliverable'), $query);
        }

        /* 项目下展示所有执行的交付物。 */
        $projectIdList  = $this->dao->select('id')->from(TABLE_PROJECT)->where('project')->eq($projectID)->orWhere('id')->eq($projectID)->andWhere('deleted')->eq('0')->fetchPairs();
        $pendingReviews = $this->loadModel('approval')->getPendingReviews('review');

        $idList = array();
        if($browseType == 'submitbyme')
        {
            $idList = $this->dao->select('DISTINCT deliverable')->from(TABLE_REVIEW)->where('createdBy')->eq($this->app->user->account)->andWhere('deleted')->eq('0')->fetchPairs();
        }
        elseif($browseType == 'reviewedbyme')
        {
            $idList = $this->dao->select('DISTINCT deliverable')->from(TABLE_REVIEW)->where('CONCAT(",",reviewedBy,",")')->like("%,{$this->app->user->account},%")->andWhere('deleted')->eq('0')->fetchPairs();
        }

        $deliverables = $this->dao->select('t1.id, t1.deliverable, t1.frozen, t1.name AS title, t1.project, t1.submitFrom, t1.review, t1.doc, t1.docVersion, t1.version, t1.hasApproval, t2.id AS deliverableID, t3.isBaseline, t1.status, t1.createdBy, t1.createdDate, t2.name, t2.category, t2.systemList, t4.items')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')
            ->leftJoin(TABLE_REVIEW)->alias('t3')->on('t1.review = t3.id')
            ->leftJoin(TABLE_OBJECT)->alias('t4')->on('t3.object = t4.id')
            ->where('t1.project')->in($projectIdList)
            ->andWhere('t2.status')->eq('enabled')
            ->beginIF($moduleID != 0)->andWhere('t2.module')->eq($moduleID)->fi()
            ->beginIF($browseType == 'mine')->andWhere('t1.createdBy')->eq($this->app->user->account)->fi()
            ->beginIF($browseType == 'reviewing')->andWhere('t1.status')->eq('reviewing')->fi()
            ->beginIF($browseType == 'pending')->andWhere('t1.status')->eq('draft')->fi()
            ->beginIF($browseType == 'pendingme')->andWhere('t1.review')->in($pendingReviews)->fi()
            ->beginIF($browseType == 'submitbyme')->andWhere('t1.id')->in($idList)->fi()
            ->beginIF($browseType == 'reviewedbyme')->andWhere('t1.id')->in($idList)->fi()
            ->beginIF($browseType == 'pass')->andWhere('t1.status')->eq('pass')->fi()
            ->beginIF($browseType == 'fail')->andWhere('t1.status')->eq('fail')->fi()
            ->beginIF($browseType == 'bysearch')->andWhere($query)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');

        $docIdList = array_column($deliverables, 'doc');
        $docList   = $this->dao->select('*')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchAll('id', false);

        $this->loadModel('doc');
        $this->loadModel('deliverable');
        foreach($deliverables as $deliverable)
        {
            $deliverable->editLink = '';
            $deliverable->linkAttr = '';

            $doc = zget($docList, $deliverable->doc, null);
            $deliverable->versionStatus = $this->getVersionStatus($projectID, $deliverable, $doc);

            if($deliverable->status == 'reviewing') continue; // 评审中不展示编辑按钮。
            $deliverable = $this->appendEditLink($deliverable, $doc, $projectID);
        }

        $reviewIdList = array_column($deliverables, 'review');
        $reviewIdList = array_filter($reviewIdList);

        $approvals = $this->dao->select('MAX(approval) AS approval, objectID')->from(TABLE_APPROVALOBJECT)
            ->where('objectType')->eq('review')
            ->andWhere('objectID')->in($reviewIdList)
            ->groupBy('objectID')
            ->fetchAll('objectID');

        foreach($deliverables as $id => $deliverable)
        {
            $deliverables[$id]->approval  = isset($approvals[$deliverable->review]) ? $approvals[$deliverable->review]->approval : 0;
            $deliverables[$id]->isPending = !empty($pendingReviews[$deliverable->review]);
        }

        return $deliverables;
    }

    /**
     * 获取交付物版本状态。
     * Get deliverable version status.
     *
     * @param  int         $projectID
     * @param  object      $deliverable
     * @param  object|null $doc
     * @access public
     * @return string
     */
    public function getVersionStatus($projectID, $deliverable, $doc)
    {
        $versionStatus = '';
        if($deliverable->status != 'draft')
        {
            $versionStatus = 'latest';
            /* 使用系统列表的交付物，如果条目和当时记录的不一样，则认为有更新。*/
            if($deliverable->systemList)
            {
                $this->loadModel('doc');
                $this->app->loadLang('testcase');
                $currentItems = array();
                $stageList    = array_filter(array_keys($this->lang->testcase->stageList));
                if($deliverable->category == 'PP')
                {
                    $order = 1;
                    $currentGantt = $this->doc->getGanttData($projectID);
                    foreach($currentGantt['data'] as $data)
                    {
                        if($data->type != 'plan') continue;
                        $currentItems[$data->id] = array('name' => $data->name, 'begin' => $data->begin, 'end' => $data->deadline, 'order' => $order);
                        $order++;
                    }
                }
                elseif($deliverable->category == 'SRS')
                {
                    $stories = $this->doc->getProjectStoryTableData(array($projectID), array(0), 'allstory');
                    foreach($stories as $story)
                    {
                        $currentItems[$story->id] = $story->version;
                    }
                }
                elseif(in_array($deliverable->category, $stageList))
                {
                    $cases = $this->doc->getProjectCaseTableData(array($projectID), array(0), 'all', $deliverable->category);
                    foreach($cases as $case)
                    {
                        $currentItems[$case->id] = $case->version;
                    }
                }
                else
                {
                    $designs = $this->doc->getDesignTableData(array($projectID), array(0), $deliverable->deliverable);
                    foreach($designs as $design)
                    {
                        $currentItems[$design->id] = $design->version;
                    }
                }

                $currentItems = json_encode($currentItems);
                if($currentItems != $deliverable->items) $versionStatus = 'updated';
            }
            /* 使用文档的交付物，如果版本号不一样，则认为有更新。*/
            elseif($deliverable->doc && $doc && $doc->version > $deliverable->docVersion)
            {
                $versionStatus = 'updated';
            }
        }

        return $versionStatus;
    }

    /**
     * 填充编辑链接。
     * Append edit link.
     *
     * @param  object          $deliverable
     * @param  object|int|null $doc
     * @param  int             $projectID
     * @access public
     * @return object
     */
    public function appendEditLink($deliverable, $doc, $projectID)
    {
        /* 系统模板自动生成的交付物点击编辑去到各个列表。 */
        if($doc)
        {
            if($doc->deleted == '1')
            {
                $deliverable->editLink = helper::createLink('doc', 'view', "docID={$deliverable->doc}") . "#app=project";
                $deliverable->linkAttr = 'blank';
            }
            else
            {
                /* 文档交付物点击编辑去到文档库。 */
                $doc = $this->loadModel('doc')->setDocPriv($doc, 'project');
                $doc->editable = $doc->editable && $this->doc->checkPrivDoc($doc);

                if($doc->editable && common::hasPriv('doc', 'edit'))
                {
                    if($doc->type == 'attachment')
                    {
                        $deliverable->editLink = helper::createLink('doc', 'uploadDocs', "docID={$deliverable->doc}&objectType=project&objectID={$projectID}&libID={$doc->lib}&moduleID=0&type=attachment");
                    }
                    else
                    {
                        $deliverable->editLink = helper::createLink('doc', 'projectspace', "objectID={$projectID}&libID={$doc->lib}&moduleID=0&browseType=all&orderBy=&param=0&recTotal=0&recPerPage=20&pageID=1&mode=edit&docID={$deliverable->doc}") . "#app=project";
                        $deliverable->linkAttr = 'blank';
                    }
                }
            }
        }
        else
        {
            $deliverable->linkAttr = 'blank';
            $stageList = array_filter(array_keys($this->lang->testcase->stageList));
            if($deliverable->category == 'PP' && common::hasPriv('programplan', 'browse'))
            {
                $deliverable->editLink = helper::createLink('programplan', 'browse', "objectID={$projectID}");
            }
            elseif($deliverable->category == 'SRS' && common::hasPriv('projectstory', 'story'))
            {
                $deliverable->editLink = helper::createLink('projectstory', 'story', "objectID={$projectID}");
            }
            elseif(in_array($deliverable->category, $stageList) && common::hasPriv('project', 'testcase'))
            {
                $deliverable->editLink = helper::createLink('project', 'testcase', "objectID={$projectID}");
            }
            elseif(common::hasPriv('design', 'browse'))
            {
                $deliverable->editLink = helper::createLink('design', 'browse', "objectID={$projectID}");
            }
        }

        return $deliverable;
    }

    /**
     * 获取未提交交付物列表。
     * Get unsubmitted deliverable list.
     *
     * @param  int         $projectID
     * @param  int|string  $param
     * @param  string      $orderBy
     * @param  object|null $pager
     * @access public
     * @return array
     */
    public function getWaitDeliverableList($projectID, $orderBy, $pager = null)
    {
        $project = $this->loadModel('project')->fetchByID($projectID);
        $groupID = (int)$project->workflowGroup;

        $moduleID = $this->cookie->deliverableModule ? (int)$this->cookie->deliverableModule : 0;

        $idList = $this->dao->select('id')->from(TABLE_PROJECT)->where('id')->eq($projectID)->orWhere('project')->eq($projectID)->fetchPairs();
        $existDeliverables = $this->dao->select('DISTINCT deliverable')->from(TABLE_PROJECTDELIVERABLE)->where('project')->in($idList)->fetchPairs();

        $projectDisabledActivities   = $this->getDisabledActivities($projectID);
        $projectDisabledDeliverables = $this->getDisabledDeliverables($projectID);

        $deliverables = $this->dao->select('*')->from(TABLE_DELIVERABLE)
            ->where('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($groupID)
            ->andWhere('id')->notIn($existDeliverables)
            ->andWhere('status')->eq('enabled')
            ->andWhere('category')->ne('other')
            ->beginIF($moduleID != 0)->andWhere('module')->eq($moduleID)->fi()
            ->beginIF(!empty($projectDisabledActivities))->andWhere('activity')->notin($projectDisabledActivities)->fi()
            ->beginIF(!empty($projectDisabledDeliverables))->andWhere('id')->notin($projectDisabledDeliverables)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        $stages = $this->dao->select('*')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->in(array_keys($deliverables))->fetchGroup('deliverable', 'id');
        foreach($deliverables as $deliverable)
        {
            if(!isset($stages[$deliverable->id])) continue;
            $deliverable->stages = $stages[$deliverable->id];
        }

        return $deliverables;
    }

    /*
     * 获取后台的交付物配置。
     * Get deliverables for backend.
     *
     * @param  int    $groupID
     * @param  string $stageType project|stageList(release|design|request|mix...)|sprint|kanban
     * @param  int    $objectID
     * @param  string $status
     * @param  int    $appendID
     * @param  bool   $excludeSystemList
     * @param  int    $projectID
     * @access public
     * @return array
     */
    public function getDeliverables($groupID, $stageType = 'project', $objectID = 0, $status = 'enabled', $appendID = 0, $excludeSystemList = false, $projectID = 0)
    {
        $executionID          = $stageType != 'project' ? $objectID : 0;
        $disabledDeliverables = $this->getDisabledDeliverables($projectID, $executionID);

        $deliverables = $this->dao->select('t1.category, t1.template,t1.name,t2.required,t1.id')->from(TABLE_DELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLESTAGE)->alias('t2')->on('t1.id = t2.deliverable')
            ->where('t1.workflowGroup')->eq($groupID)
            ->andWhere('t1.id')->notin($disabledDeliverables)
            ->beginIF($excludeSystemList)->andWhere('t1.systemList')->eq('0')->fi()
            ->beginIF($status != 'all')->andWhere('t1.deleted')->eq('0')->fi()
            ->beginIF($status == 'enabled')->andWhere('t1.status')->eq($status)->fi()
            ->beginIF($stageType)->andWhere('t2.stage')->eq($stageType)->fi()
            ->orWhere('t1.id')->eq($appendID)
            ->fetchAll('id');

        /* 其他排在后面。 */
        uasort($deliverables, function($a, $b)
        {
            if($a->category === 'other' && $b->category !== 'other') return 1;
            if($a->category !== 'other' && $b->category === 'other') return -1;
            return 0;
        });

        $order = 0;
        foreach($deliverables as $id => $deliverable)
        {
            $deliverables[$id]->template = $this->getTemplateItems($deliverable->template, $stageType, $objectID);
            $deliverables[$id]->category = $deliverable->name;
            $deliverables[$id]->required = (bool)$deliverable->required;
            $deliverables[$id]->order    = ++$order;
            $deliverables[$id] = (array)$deliverables[$id];
        }

        return $deliverables;
    }

    /**
     * 获取项目的交付物，包含已上传的和未上传的。
     * Get project deliverables, include uploaded and not uploaded.
     *
     * @param  int    $groupID
     * @param  string $stageType project|stageList(release|design|request|mix...)|sprint|kanban
     * @param  array  $projectDeliverables
     * @param  int    $objectID
     * @param  bool   $withName
     * @access public
     * @return array
     */
    public function getProjectDeliverables($groupID, $stageType = 'project', $projectDeliverables = array(), $objectID = 0, $withName = false)
    {
        $object       = $this->fetchByID($objectID);
        $projectID    = $object->type == 'project' ? $object->id : $object->project;
        $deliverables = $this->getDeliverables($groupID, $stageType, $objectID, 'enabled', 0, true, $projectID);

        if(empty($projectDeliverables))
        {
            $projectDeliverables = $this->dao->select('*, id AS itemID, deliverable AS id')->from(TABLE_PROJECTDELIVERABLE)->where('deliverable')->in(array_keys($deliverables))->andWhere('project')->eq($projectID)->fetchAll('itemID');
            foreach($projectDeliverables as $id => $projectDeliverable) $projectDeliverables[$id] = (array)$projectDeliverable;
        }

        if(!empty($projectDeliverables))
        {
            /* 后台交付物没有上传过的，在这里填充。 */
            $projectDeliverableIdList = array_column($projectDeliverables, 'id');

            foreach($deliverables as $id => $deliverable)
            {
                if(!in_array($id, $projectDeliverableIdList)) $projectDeliverables[] = $deliverable;
            }

            /* 后台交付物停用了要放到其他里。 */
            foreach($projectDeliverables as $id => $deliverable)
            {
                unset($projectDeliverables[$id]['createdBy']);
                if(!$withName) unset($projectDeliverables[$id]['name']);
                if(isset($deliverables[$deliverable['id']]))
                {
                    $projectDeliverables[$id]['required'] = (bool)$deliverables[$deliverable['id']]['required'];
                    $projectDeliverables[$id]['category'] = $deliverables[$deliverable['id']]['name'];
                }
                else
                {
                    $projectDeliverables[$id]['id']       = "new_0";
                    $projectDeliverables[$id]['category'] = $this->lang->other;
                    $projectDeliverables[$id]['required'] = false;

                    $projectDeliverables[] = $projectDeliverables[$id];
                    unset($projectDeliverables[$id]);
                }
            }
        }
        else
        {
            $projectDeliverables = array();
            foreach($deliverables as $stage)
            {
                $projectDeliverables[] = array('id' => $stage['id'], 'required' => (bool)$stage['required'], 'doc' => '', 'file' => '', 'category' => $stage['name']);
            }
        }

        return array_values($projectDeliverables);
    }

    /**
     * 填充文档用于展示。
     * Fill doc for display.
     *
     * @param  array $deliverables
     * @param  string $objectType project|execution
     * @access public
     * @return array
     */
    public function fillDocForDisplay($deliverables, $objectType = 'project')
    {
        if(empty($deliverables)) return $deliverables;

        $docIdList = array_column($deliverables, 'doc');
        $docIdList = array_filter($docIdList);

        if(empty($docIdList)) return $deliverables;

        $docList = $this->dao->select('*')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchAll('id', false);

        $this->loadModel('doc');
        foreach($deliverables as $id => $deliverable)
        {
            if(empty($deliverable['doc'])) continue;

            $doc = $docList[$deliverable['doc']];
            $doc = $this->doc->setDocPriv($doc, $objectType); // 检查是否有编辑该文档的权限
            $doc->editable = $doc->editable && $this->doc->checkPrivDoc($doc); // 检查是否有该文档库的权限
            $deliverables[$id]['doc'] = $doc;
        }

        return $deliverables;
    }

    /**
     * 获取交付物模板项。
     * Get deliverable template items.
     *
     * @param  string $template
     * @param  string $type
     * @param  int    $objectID
     * @access public
     * @return array
     */
    public function getTemplateItems($template, $type, $objectID)
    {
        if(!common::hasPriv('doc', 'create') && !common::hasPriv('file', 'download')) return array();

        $objectType = $type == 'project' ? 'project' : 'execution';
        $libID      = $this->dao->select('id')->from(TABLE_DOCLIB)
            ->where('deleted')->eq('0')
            ->beginIF($objectType == 'project')
            ->andWhere('project')->eq($objectID)
            ->andWhere('type')->eq('project')
            ->fi()
            ->beginIF($objectType == 'execution')
            ->andWhere('execution')->eq($objectID)
            ->andWhere('type')->eq('execution')
            ->fi()
            ->andWhere('main')->eq('1')
            ->fetch('id');

        $items           = array();
        $templates       = json_decode($template, true);
        $canCreateDoc    = common::hasPriv('doc', 'create');
        $canDownloadFile = common::hasPriv('file', 'download');
        foreach($templates as $template)
        {
            $item           = array();
            $item['text']   = $template['name'];
            $item['target'] = '_blank';

            if(!empty($template['fileID']) && $canDownloadFile)
            {
                $item['url'] = helper::createLink('file', 'download', "fileID={$template['fileID']}");
            }
            elseif(!empty($template['doc']) && $canCreateDoc)
            {
                $item['url'] = helper::createLink('doc', 'projectSpace', "objectID=$objectID&libID=$libID&moduleID=0&browseType=all&params=0&orderBy=&recTotal=0&recPerPage=20&pageID=1&mode=create&docID={$template['doc']}") . "#app=project";
            }

            if(empty($item['url'])) continue; // 没有下载或创建权限，不显示。

            $items[] = $item;
        }
        return $items;
    }

    /**
     * 检查项目是否提交过交付物。
     * Check uploaded deliverable.
     *
     * @param  int $projectID
     * @access public
     * @return bool
     */
    public function checkUploadedDeliverable($projectID)
    {
        $uploadedDeliverable = $this->dao->select('id')->from(TABLE_PROJECTDELIVERABLE)->where('project')->eq($projectID)->andWhere('doc')->ne('')->fetch('id');
        return !empty($uploadedDeliverable);
    }

    /**
     * 保存单个交付物。
     * Save single deliverable.
     *
     * @param  object $project
     * @param  array  $postData
     * @param  object $deliverable
     * @access public
     * @return bool
     */
    public function saveSingleDeliverable($project, $postData, $deliverable)
    {
        if(empty($postData[$deliverable->id])) return false;

        $this->loadModel('deliverable');
        $this->loadModel('action');
        $docIdList = array_filter($postData[$deliverable->id]['doc']);

        /* 一个交付物也没选的情况。 */
        if(empty($docIdList))
        {
            dao::$errors[] = $this->lang->project->deliverableEmpty;
            return false;
        }

        $docs = $this->dao->select('id, title')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchPairs();

        $approval = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
            ->where('objectType')->eq('deliverable')
            ->andWhere('objectID')->eq($deliverable->id)
            ->fetch('objectID');

        $comment = '';
        $data    = new stdclass();
        $data->deliverable = $deliverable->id;
        $data->project     = $project->id;
        $data->submitFrom  = $project->id;
        $data->status      = 'draft';
        $data->createdBy   = $this->app->user->account;
        $data->createdDate = helper::today();
        if(empty($approval)) $data->hasApproval = 0;
        foreach($docIdList as $index => $docID)
        {
            $data->doc        = $docID;
            $data->docVersion = $postData[$deliverable->id]['docVersion'][$index] ?? 1;
            $data->name       = !empty($postData[$deliverable->id]['name'][$index]) ? $postData[$deliverable->id]['name'][$index] : $docs[$docID];

            $deliverableID = $this->dao->select('id')->from(TABLE_PROJECTDELIVERABLE)
                  ->where('project')->eq($data->project)
                  ->andWhere('deliverable')->eq($data->deliverable)
                  ->andWhere('doc')->eq($data->doc)
                  ->fetch('id');

            if(empty($deliverableID))
            {
                $this->dao->insert(TABLE_PROJECTDELIVERABLE)->data($data)->exec();
                $deliverableID = $this->dao->lastInsertId();
                $this->action->create('projectdeliverable', $deliverableID, 'submited');
            }

            $comment .= sprintf($this->lang->deliverable->addedDoc, $data->name) . '<br>';
        }

        if($comment) $this->action->create($project->type, $project->id, 'managedeliverable', $comment);

        return true;
    }

    /**
     * 维护交付物页面的保存逻辑。
     * Save deliverable.
     *
     * @param  object $object
     * @param  array  $newDeliverables
     * @access public
     * @return bool
     */
    public function saveDeliverable($object, $newDeliverables)
    {
        $objectType = $object->type == 'project' ? 'project' : 'execution';

        /* 执行沿用项目的流程。*/
        if($objectType == 'execution')
        {
            $project = $this->fetchByID((int)$object->project);
            $object->workflowGroup = (int)$project->workflowGroup;
            $projectID = $project->id;
            $stageType = $object->type == 'stage' ? $object->attribute : $object->type;
        }
        else
        {
            $projectID = $object->id;
            $stageType = 'project';
        }

        /* 旧交付物转数组。 */
        $deliverables    = $this->getDeliverables($object->workflowGroup, $stageType, $object->id, 'enable', 0, true, $projectID);
        $oldDeliverables = $this->dao->select('*')->from(TABLE_PROJECTDELIVERABLE)->where('deliverable')->in(array_keys($deliverables))->andWhere('project')->eq($projectID)->fetchAll('id');
        foreach($oldDeliverables as $id => $oldDeliverable) $oldDeliverables[$id] = (array)$oldDeliverable;

        /* 将交付物的多维数组转换成扁平的数组，填充附件和文件，同一交付物可以有多个文件，ID相同即可。 */
        $deliverables = array();
        $docIdList    = array();
        foreach($newDeliverables as $id => $newDeliverable)
        {
            foreach($newDeliverable['name'] as $index => $name)
            {
                $deliverable = array();
                $deliverable['id']         = $id;
                $deliverable['doc']        = $newDeliverable['doc'][$index] ?? '';
                $deliverable['docVersion'] = $newDeliverable['docVersion'][$index] ?? '';
                $deliverable['name']       = trim($newDeliverable['name'][$index]) ?? '';
                $deliverable['itemID']     = $newDeliverable['itemID'][$index] ?? '';

                if(empty($deliverable['doc'])) continue;

                $deliverables[] = $deliverable;
                $docIdList[]    = $deliverable['doc'];
            }
        }

        /* 填充文档名称。 */
        $docs = $this->dao->select('id, title')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchPairs();
        foreach($deliverables as $id => $deliverable)
        {
            if(!empty($deliverable['doc']) && empty($deliverable['name'])) $deliverables[$id]['name'] = $docs[$deliverable['doc']];
        }

        $stageType = $object->type == 'stage' ? $object->attribute : $object->type;
        if($stageType == 'kanban') $stageType = 'sprint';
        if(empty($deliverables)) $deliverables[] = array('id' => 'new_0', 'doc' => '', 'category' => $this->lang->other); // 清空所有交付物的情况
        $newDeliverables = $this->getProjectDeliverables($object->workflowGroup, $stageType, $deliverables, $object->id, true);

        /* 如果没有itemID，则说明交付物被删除了。 */
        $oldItemIdList    = array_column($oldDeliverables, 'id');
        $newItemIdList    = array_column($newDeliverables, 'itemID');
        $deleteItemIdList = array_diff($oldItemIdList, $newItemIdList);
        if(!empty($deleteItemIdList))
        {
            $this->dao->delete()->from(TABLE_PROJECTDELIVERABLE)->where('id')->in($deleteItemIdList)->exec();
        }

        /* 插入新的交付物配置。 */
        $this->loadModel('action');
        foreach($newDeliverables as $id => $deliverable)
        {
            if(empty($deliverable['doc']))
            {
                unset($newDeliverables[$id]);
                continue;
            }

            $data = new stdclass();
            $data->deliverable = $deliverable['id'];
            $data->doc         = $deliverable['doc'];
            $data->docVersion  = !empty($deliverable['docVersion']) ? $deliverable['docVersion'] : 1;
            $data->name        = $deliverable['name'];

            if(empty($deliverable['itemID']))
            {
                $approval = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
                    ->where('objectType')->eq('deliverable')
                    ->andWhere('objectID')->eq($data->deliverable)
                    ->fetch('objectID');

                $data->project     = $projectID;
                $data->submitFrom  = $object->id;
                $data->status      = 'draft';
                $data->createdBy   = $this->app->user->account;
                $data->createdDate = helper::today();
                $data->hasApproval = empty($approval) ? 0 : 1;
                $this->dao->replace(TABLE_PROJECTDELIVERABLE)->data($data)->exec();
                $deliverableID = $this->dao->select('id')->from(TABLE_PROJECTDELIVERABLE)->where('project')->eq($projectID)->andWhere('deliverable')->eq($data->deliverable)->andWhere('doc')->eq($data->doc)->fetch('id');
                $this->action->create('projectdeliverable', $deliverableID, 'submited');
            }
            else
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)->data($data)->where('id')->eq($deliverable['itemID'])->exec();
            }
        }

        $comment = $this->loadModel('deliverable')->deleteOrRenameFiles($oldDeliverables, $newDeliverables);
        if($comment) $this->loadModel('action')->create($objectType, $object->id, 'managedeliverable', $comment);

        return true;
    }

    /**
     * 计算交付物数量。
     * Count deliverable.
     *
     * @param  array  $objects
     * @access public
     * @return array
     */
    public function countDeliverable($objects, $objectType = 'project')
    {
        if($objectType == 'execution')
        {
            $projectIdList = array_column($objects, 'projectID');
            $projectIdList = array_unique($projectIdList);
        }
        else
        {
            $projectIdList = array_keys($objects);
        }

        $projectWorkflows     = $this->dao->select('id, workflowGroup')->from(TABLE_PROJECT)->where('id')->in($projectIdList)->fetchPairs();
        $deliverables         = $this->dao->select('*')->from(TABLE_DELIVERABLE)->where('workflowGroup')->in($projectWorkflows)->andWhere('deleted')->eq('0')->andWhere('status')->eq('enabled')->andWhere('systemList')->eq('0')->fetchAll('id');
        $deliverableStages    = $this->dao->select('*')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->in(array_keys($deliverables))->fetchGroup('deliverable', 'id');
        $disabledDeliverables = $this->dao->select('project,execution,output')->from(TABLE_PROGRAMOUTPUT)->where('deleted')->eq('0')->andWhere('project')->in($projectIdList)->andWhere('result')->eq('no')->fetchAll();

        $projectDisabledDeliverables = $executionDisabledDeliverables = array();
        foreach($disabledDeliverables as $disabledDeliverable)
        {
            $projectDisabledDeliverables[$disabledDeliverable->project][] = $disabledDeliverable->output;
            if($disabledDeliverable->execution) $executionDisabledDeliverables[$disabledDeliverable->execution] = $disabledDeliverable->output;
        }

        /* 为项目/执行列表的每个条目获取后台的交付物配置，并按项目ID和校验环节分组。 */
        $deliverableGroup = array();
        foreach($deliverables as $id => $deliverable)
        {
            $stages = zget($deliverableStages, $id, array());
            foreach($stages as $stage)
            {
                $deliverable->required = $stage->required;
                $deliverableGroup[$deliverable->workflowGroup][$stage->stage][$deliverable->id] = clone $deliverable;
            }
        }

        $projectDeliverables = $this->dao->select('*')->from(TABLE_PROJECTDELIVERABLE)->where('deliverable')->in(array_keys($deliverables))->fetchAll('id');
        $workflowGroups      = $this->dao->select('id, disabledFeatures')->from(TABLE_WORKFLOWGROUP)->where('id')->in($projectWorkflows)->fetchPairs();

        $projectDeliverableGroup = array();
        foreach($projectDeliverables as $id => $projectDeliverable)
        {
            $projectDeliverableGroup[$projectDeliverable->project][$projectDeliverable->deliverable][$id] = $projectDeliverable;
        }

        $this->loadModel('workflowgroup');
        $group = new stdclass();
        foreach($objects as $object)
        {
            if(isset($object->model) && $object->model == 'kanban' || (isset($object->projectModel) && $object->projectModel == 'kanban')) continue; // 看板没有交付物
            if(!empty($object->execution)) continue; // 有执行字段的是任务，没有交付物
            if($objectType == 'execution' && $object->grade != 1) continue; // 只有顶级阶段才有交付物

            $projectID = $objectType == 'project' ? $object->id : $object->projectID;

            /* 项目流程禁用交付物，则不显示交付物数量。 */
            $workflowGroupID  = zget($projectWorkflows, $projectID, 0);
            $disabledFeatures = zget($workflowGroups, $workflowGroupID, '');
            if($disabledFeatures)
            {
                $group->disabledFeatures = $disabledFeatures;
                $hasDeliverable = $this->workflowgroup->hasFeature(0, 'deliverable', $group);
                if(!$hasDeliverable) continue;
            }

            $attr     = $objectType == 'execution' ? 'data-toggle="modal"' : '';
            $objectID = $objectType == 'project' ? $object->id : $object->rawID;

            /* 校验环节默认是迭代(sprint)，看板下为kanban，其他读取阶段类型(mix|request|devel|test|release等等)。 */
            if($object->type == 'stage')
            {
                $stage = $object->attribute;
            }
            else
            {
                $stage = $object->type == 'kanban' ? 'sprint' : $object->type;
            }

            /* 将已上传的交付物合并到交付物配置中，因为后台的必填项配置可能会变，以后台的为准。 */
            $deliverables       = isset($deliverableGroup[$workflowGroupID][$stage]) ? $deliverableGroup[$workflowGroupID][$stage] : array();
            $objectDeliverables = array();

            /* 计算交付物数量。 */
            $numerator   = 0;
            $denominator = 0;
            if(!empty($deliverables))
            {
                $currentDeliverables = zget($projectDeliverableGroup, $projectID, array());
                foreach($deliverables as $deliverable)
                {
                    $projectDeliverables = zget($currentDeliverables, $deliverable->id, array());
                    $objectDeliverables  = array_merge($objectDeliverables, $projectDeliverables);

                    if($objectType == 'project' && isset($projectDisabledDeliverables[$projectID]) && in_array($deliverable->id, $projectDisabledDeliverables[$projectID]))
                    {
                        continue; // 项目不适用的交付物
                    }
                    elseif(isset($executionDisabledDeliverables[$object->id]) && in_array($deliverable->id, $executionDisabledDeliverables[$object->id]))
                    {
                        continue; // 执行不适用的交付物
                    }

                    if(!empty($deliverable->required)) $denominator ++;
                }

                foreach($objectDeliverables as $deliverable)
                {
                    $numerator ++;
                    $isRequired = isset($deliverables[$deliverable->deliverable]) && !empty($deliverables[$deliverable->deliverable]->required);
                    if(!$isRequired) $denominator ++; // 必填交付物不算分母了，上面已经算过了。
                }

                if($numerator > $denominator) $denominator = $numerator; // 分子不超过分母

                $object->deliverable = (common::hasPriv($objectType, 'deliverable') && common::canModify($objectType, $object)) ? html::a(helper::createLink($objectType, 'deliverable', "projectID={$objectID}"), $numerator . ' / ' . $denominator, '', "title='{$this->lang->project->deliverableTips}' {$attr}") : $numerator . ' / ' . $denominator;
            }
            else
            {
                $object->deliverable = (common::hasPriv($objectType, 'deliverable') && common::canModify($objectType, $object)) ? html::a(helper::createLink($objectType, 'deliverable', "projectID={$objectID}"), '0 / 0', '', "title='{$this->lang->project->deliverableTips}' {$attr}") : '0 / 0';
            }
        }

        return $objects;
    }

    /**
     * 获取项目模板列表。
     * Get template list.
     *
     * @param  string $status
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getTemplateList($status = 'all', $orderBy = 'id_asc', $pager = null)
    {
        return $this->dao->select('*')->from(TABLE_PROJECT)
            ->where('deleted')->eq('0')
            ->andWhere('isTpl')->eq('1')
            ->andWhere('type')->eq('project')
            ->andWhere('vision')->eq($this->config->vision)
            ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
            ->beginIF(!$this->app->user->admin)
            ->andWhere('(tplAcl')->eq('open')
            ->orWhere("CONCAT(',', `tplWhiteList`, ',')")->like("%,{$this->app->user->account},%")
            ->orWhere("openedBy")->eq($this->app->user->account)
            ->markRight(1)
            ->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);
    }

    /**
     * 检查交付物是否必填。
     * Check deliverable is required.
     *
     * @param  array  $categories
     * @param  array  $currentDeliverables
     * @access public
     * @return bool
     */
    public function checkDeliverables($categories, $currentDeliverables)
    {
        $requires = array();
        foreach($categories as $category)
        {
            $requires[$category['id']] = $category['required'];
        }

        foreach($currentDeliverables as $id => $deliverable)
        {
            /* 没有上传附件，并且没有选择文档，并且没有历史上传的附件。 */
            $fileKey       = "deliverable_{$id}";
            $oldFiles      = array_filter($deliverable['fileID']);
            $currentFiles  = isset($_FILES[$fileKey]) ? array_filter($_FILES[$fileKey]['name']) : array();
            $docs          = array_filter($deliverable['doc']);
            $required      = !empty($requires[$id]);
            if($required && empty($oldFiles) && empty($currentFiles) && empty($docs))
            {
                dao::$errors["deliverable[{$id}]"] = sprintf($this->lang->error->notempty, $this->lang->project->deliverableAbbr);
            }
        }

        return !dao::isError();
    }

    /**
     * 构建交付物搜索表单。
     * Build deliverable search form.
     *
     * @param  string $actionURL
     * @param  int    $queryID
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function buildDeliverableSearchForm($actionURL, $queryID, $projectID)
    {
        $project  = $this->loadModel('project')->fetchByID($projectID);
        $groupID  = (int)$project->workflowGroup;
        $projects = $this->getSubmitFromPairs($projectID);

        $this->config->project->deliverableSearch['params']['activity']['values']    = $this->loadModel('activity')->getOptions($groupID);
        $this->config->project->deliverableSearch['params']['module']['values']      = $this->loadModel('tree')->getOptionMenu($groupID, 'deliverable');
        $this->config->project->deliverableSearch['params']['deliverable']['values'] = $this->loadModel('deliverable')->getPairs($groupID, 'project', 'all');
        $this->config->project->deliverableSearch['params']['submitFrom']['values']  = $projects;

        $this->config->project->deliverableSearch['params']['status']['values']['draft'] .= '(' . $this->lang->project->needConfirm . ')';
        $this->config->project->deliverableSearch['params']['status']['values']['pass']  .= '(' . $this->lang->project->confirmed . ')';

        $this->config->project->deliverableSearch['actionURL'] = $actionURL;
        $this->config->project->deliverableSearch['queryID']   = $queryID;

        unset($this->config->project->deliverableSearch['params']['status']['values']['done']);
        unset($this->config->project->deliverableSearch['params']['status']['values']['reverting']);
        if(in_array($project->model, array('scrum', 'agileplus'))) unset($this->config->project->deliverableSearch['fields']['isBaseline']);

        $this->loadModel('search')->setSearchParams($this->config->project->deliverableSearch);
    }

    /**
     * 获取提交来源列表。
     * Get submit source pairs.
     *
     * @param  int    $projectID
     * @access public
     * @return array
     */
    public function getSubmitFromPairs($projectID)
    {
        $projects[$projectID] = $this->lang->project->common .  $this->lang->process->common;
        $executions = $this->dao->select('id, name')->from(TABLE_PROJECT)->where('project')->eq($projectID)->andWhere('multiple')->eq('1')->andWhere('grade')->eq('1')->andWhere('deleted')->eq('0')->fetchPairs();
        foreach($executions as $id => $name)
        {
            $projects[$id] = '[' . $this->lang->execution->common . '] ' . $name;
        }

        return $projects;
    }

    /**
     * 获取交付物检查列表。
     * Get deliverable checklist.
     *
     * @param  int    $groupID
     * @param  int    $projectID
     * @param  int    $executionID
     * @param  string $browseType all|wait|normal
     * @access public
     * @return array
     */
    public function getDeliverableChecklist($groupID, $projectID, $executionID = 0, $browseType = 'all')
    {
        /* 获取裁剪后不适用的活动和交付物。*/
        $projectDisabledActivities   = $this->getDisabledActivities($projectID, $executionID);
        $projectDisabledDeliverables = $this->getDisabledDeliverables($projectID, $executionID);

        /* 需要检查的活动。*/
        $activityChecklist = $this->dao->select('id,process')->from(TABLE_ACTIVITY)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($groupID)
            ->beginIF(!empty($projectDisabledActivities))->andWhere('id')->notin($projectDisabledActivities)->fi()
            ->fetchPairs('id');

        /* 已提交的交付物。*/
        $projectDeliverableList = $this->dao->select('deliverable,id,project,createdBy,createdDate')->from(TABLE_PROJECTDELIVERABLE)
            ->where('project')->eq($projectID)
            ->fetchGroup('deliverable', 'id');

        /* 需要检查的交付物类型。*/
        $deliverableChecklist = $this->dao->select('id,activity')->from(TABLE_DELIVERABLE)
            ->where('status')->eq('enabled')
            ->andWhere('workflowGroup')->eq($groupID)
            ->andWhere('activity')->in(array_keys($activityChecklist))
            ->beginIF(!empty($projectDisabledDeliverables))->andWhere('id')->notin($projectDisabledDeliverables)->fi()
            ->fetchAll('id');

        $checklist = array();
        foreach($deliverableChecklist as $deliverableType => $checkDeliverable)
        {
            $checkDeliverable->process         = zget($activityChecklist, $checkDeliverable->activity, 0);
            $checkDeliverable->deliverableType = $deliverableType;

            if(isset($projectDeliverableList[$deliverableType]))
            {
                foreach($projectDeliverableList[$deliverableType] as $deliverable)
                {
                    if($browseType == 'wait') continue;

                    $checkDeliverableCopy = clone $checkDeliverable;
                    $checkDeliverableCopy->deliverableID = $deliverable->id;
                    $checkDeliverableCopy->project       = $deliverable->project;
                    $checkDeliverableCopy->createdBy     = $deliverable->createdBy;
                    $checkDeliverableCopy->createdDate   = $deliverable->createdDate;
                    $checklist[] = $checkDeliverableCopy;
                }
            }
            else
            {
                if($browseType != 'normal') $checklist[] = $checkDeliverable;
            }
        }

        /* 统计过程、活动、交付物类型，用于合并单元格。*/
        $processCountList         = array_count_values(array_map(fn($list) => $list->process, $checklist));
        $activityCountList        = array_count_values(array_map(fn($list) => $list->activity, $checklist));
        $deliverableTypeCountList = array_count_values(array_map(fn($list) => $list->id, $checklist));

        foreach($checklist as $deliverable)
        {
            $deliverable->processCount         = $processCountList[$deliverable->process];
            $deliverable->activityCount        = $activityCountList[$deliverable->activity];
            $deliverable->deliverableTypeCount = $deliverableTypeCountList[$deliverable->id];
        }

        /* 先按 process 升序，再按 activity 升序。*/
        usort($checklist, function($a, $b) {
            if($a->process != $b->process) return $a->process - $b->process;
            return $a->activity - $b->activity;
        });
        ksort($processCountList);

        return array('checklist' => $checklist, 'processCountList' => $processCountList);
    }

    /**
     * 获取项目过程裁剪后不适用的活动。
     * Get disabled activities.
     *
     * @param  int    $projectID
     * @param  int    $executionID
     * @access public
     * @return array
     */
    public function getDisabledActivities($projectID, $executionID = 0)
    {
        return $this->dao->select('activity')->from(TABLE_PROGRAMACTIVITY)
            ->where('deleted')->eq('0')
            ->andWhere('project')->eq($projectID)
            ->andWhere('result')->eq('no')
            ->beginIF($executionID)->andWhere('execution')->eq($executionID)->fi()
            ->fetchPairs('activity');
    }

    /**
     * 获取项目过程裁剪后不适用的交付物类型。
     * Get disabled deliverables.
     *
     * @param  int    $projectID
     * @param  int    $executionID
     * @access public
     * @return array
     */
    public function getDisabledDeliverables($projectID, $executionID = 0)
    {
        return $this->dao->select('output')->from(TABLE_PROGRAMOUTPUT)
            ->where('deleted')->eq('0')
            ->andWhere('project')->eq($projectID)
            ->andWhere('result')->eq('no')
            ->beginIF($executionID)->andWhere('execution')->eq($executionID)->fi()
            ->fetchPairs('output');
    }

    /**
     * 复制目标数据。
     * Copy targets.
     *
     * @param  int    $copyProjectID
     * @param  int    $projectID
     * @access public
     * @return bool
     */
    public function copyProjectTargets($copyProjectID, $projectID)
    {
        /* Copy story data. */
        $productID = $this->dao->select('product')->from(TABLE_PROJECTPRODUCT)->where('project')->eq($projectID)->fetch('product');
        $stories   = $this->dao->select('t2.*')->from(TABLE_PROJECTSTORY)->alias('t1')
            ->leftJoin(TABLE_STORY)->alias('t2')->on('t1.story=t2.id')
            ->where('t1.project')->eq($copyProjectID)
            ->orderBy('grade asc')
            ->fetchAll('', false);

        $insertStory = new stdclass();
        $insertStory->product    = $productID;
        $insertStory->status     = 'draft';
        $insertStory->type       = 'story';
        $insertStory->stage      = 'projected';
        $insertStory->openedBy   = $this->app->user->account;
        $insertStory->openedDate = helper::now();
        $insertStory->vision     = $this->config->vision;

        $storyIdList = array();
        $pathList    = array();
        foreach($stories as $story)
        {
            $insertStory->title    = $story->title;
            $insertStory->isParent = $story->isParent;
            $insertStory->grade    = $story->grade;
            $insertStory->category = $story->category;
            $insertStory->pri      = $story->pri;
            $insertStory->estimate = $story->estimate;
            $insertStory->keywords = $story->keywords;
            $this->dao->insert(TABLE_STORY)->data($insertStory)->exec();

            $storyID    = $this->dao->lastInsertId();
            $parentPath = $story->parent ? zget($pathList, $story->parent, '') : '';

            /* Update story's root,parent,path data. */
            $updateData = new stdclass();
            $updateData->root   = $story->root ? zget($storyIdList, $story->root, 0) : 0;
            $updateData->parent = $updateData->root;
            $updateData->path   = $parentPath ? $parentPath . "{$storyID}," : ",{$storyID},";
            $this->dao->update(TABLE_STORY)->data($updateData)->where('id')->eq($storyID)->exec();

            $pathList[$story->id]    = $updateData->path;
            $storyIdList[$story->id] = $storyID;
        }
        if(dao::isError()) return false;

        /* Copy project and story relationship. */
        $projectStories     = $this->dao->select('*')->from(TABLE_PROJECTSTORY)->where('project')->eq($copyProjectID)->fetchAll();
        $insertProjectStory = new stdclass();
        $insertProjectStory->project = $projectID;
        $insertProjectStory->product = $productID;
        foreach($projectStories as $projectStory)
        {
            if(empty($storyIdList[$projectStory->story])) continue;

            $insertProjectStory->story = $storyIdList[$projectStory->story];
            $insertProjectStory->order = $projectStory->order;
            $this->dao->insert(TABLE_PROJECTSTORY)->data($insertProjectStory, 'id')->exec();
        }
        if(dao::isError()) return false;

        /* Copy story's spec data. */
        $storySpecs = $this->dao->select('t3.*')->from(TABLE_PROJECTSTORY)->alias('t1')
            ->leftJoin(TABLE_STORY)->alias('t2')->on('t1.story=t2.id')
            ->leftJoin(TABLE_STORYSPEC)->alias('t3')->on('t1.story=t3.story AND t2.version=t3.version')
            ->where('t1.project')->eq($copyProjectID)
            ->fetchAll('story', false);
        foreach($storySpecs as $storySpec)
        {
            if(empty($storyIdList[$storySpec->story])) continue;

            $storySpec->version = 1;
            $storySpec->story   = $storyIdList[$storySpec->story];
            $this->dao->insert(TABLE_STORYSPEC)->data($storySpec, 'id')->exec();
        }
        if(dao::isError()) return false;

        /* Copy story's files. */
        $files = $this->dao->select('t1.*')->from(TABLE_FILE)->alias('t1')
            ->leftJoin(TABLE_PROJECTSTORY)->alias('t2')->on('t1.objectID=t2.story')
            ->where('t1.objectType')->eq('story')
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.extra')->ne('editor')
            ->andWhere('t2.project')->eq($copyProjectID)
            ->fetchAll('id', false);

        $account = $this->app->user->account;
        $now     = helper::now();
        foreach($files as $file)
        {
            unset($file->id);

            $file->objectID  = $storyIdList[$file->objectID];
            $file->addedBy   = $account;
            $file->addedDate = $now;
            $this->dao->insert(TABLE_FILE)->data($file)->exec();
        }
        if(dao::isError()) return false;
        return true;
    }
}
