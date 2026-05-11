<?php
/**
 * The model file of reporttemplate module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2025 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Shujie Tian <tianshujie@chandao.com>
 * @package     reporttemplate
 * @link        https://www.zentao.net
 */
class reporttemplateModel extends model
{
    /**
     * Get the scope of template.
     * @access public
     * @return array
     */
    public function getTemplateScopes()
    {
        return $this->dao->select('id,name')->from(TABLE_DOCLIB)->where('type')->eq('reportTemplate')->andWhere('vision')->eq($this->config->vision)->andWhere('deleted')->eq('0')->fetchPairs('id', 'name');
    }

    /**
     * 获取内置报告模板。
     * Get the scope of template.
     *
     * @access public
     * @return array
     */
    public function getMainTemplateScopes()
    {
        return $this->dao->select('id')->from(TABLE_DOCLIB)->where('type')->eq('reportTemplate')->andWhere('main')->eq('1')->fetchAll('id');
    }

    /**
     * 获取模板范围数据。
     * Get template scope data.
     *
     * @access public
     * @return array
     */
    public function getScopes()
    {
        return $this->dao->select('*')->from(TABLE_DOCLIB)->where('type')->eq('reportTemplate')->andWhere('vision')->eq($this->config->vision)->andWhere('deleted')->eq('0')->fetchAll('id');
    }

    /**
     * 添加内置的模板范围。
     * Add built in scopes.
     *
     * @access public
     * @return int
     */
    public function addBuiltInScopes()
    {
        $builtInScopes = $this->getMainTemplateScopes();
        if(!empty($builtInScopes)) return key($builtInScopes);

        $this->loadModel('weekly')->addBuiltinWeeklyTemplate();
        return $this->dao->select('id')->from(TABLE_DOCLIB)->where('type')->eq('reportTemplate')->andWhere('main')->eq('1')->limit(1)->fetch('id');
    }

    /**
     * 添加报告模板分类。
     * Add report template category.
     *
     * @param  object $moduleData
     * @access public
     * @return bool
     */
    public function addCategory($moduleData)
    {
        $this->lang->module = new stdclass();
        $this->lang->module->name = $this->lang->reporttemplate->categoryName;
        $this->dao->insert(TABLE_MODULE)->data($moduleData)
            ->autoCheck()
            ->checkIF(!empty($moduleData->name), 'name', 'unique', "`type`='reportTemplate' and `root` = {$moduleData->root}")
            ->exec();
        if(dao::isError()) return false;

        $moduleID = $this->dao->lastInsertID();
        $this->dao->update(TABLE_MODULE)->set('path')->eq(",{$moduleID},")->where('id')->eq($moduleID)->exec();

        return !dao::isError();
    }

    /**
     * 获取分类数据。
     * Get category data.
     *
     * @param  int|string $root
     * @access public
     * @return array
     */
    public function getModules($root = 'all')
    {
        return $this->dao->select('*')->from(TABLE_MODULE)
            ->where('deleted')->eq('0')
            ->andWhere('type')->eq('reportTemplate')
            ->beginIF($root != 'all')->andWhere('root')->eq($root)->fi()
            ->fetchAll('id');
    }

    /**
     * 更新报告模板分类。
     * Update report template category.
     *
     * @param  object $moduleData
     * @access public
     * @return bool
     */
    public function updateCategory($moduleID, $moduleData)
    {
        $this->lang->module = new stdclass();
        $this->lang->module->name = $this->lang->reporttemplate->categoryName;
        $this->dao->update(TABLE_MODULE)->data($moduleData)
            ->autoCheck()
            ->checkIF(!empty($moduleData->name), 'name', 'unique', "`type`='reportTemplate' and `root` = {$moduleData->root} and `id` != {$moduleID}")
            ->where('id')->eq($moduleID)
            ->exec();

        return !dao::isError();
    }

    /**
     * 删除报告模板分类。
     * Delete report template category.
     *
     * @param  int    $moduleID
     * @access public
     * @return bool
     */
    public function deleteCategory($moduleID)
    {
        $this->dao->update(TABLE_MODULE)->set('deleted')->eq('1')->where('path')->like("%,{$moduleID},%")->andWhere('type')->eq('reportTemplate')->exec();
        return !dao::isError();
    }

    /**
     * 获取指定分类下的报告模板。
     * Get report templates by category.
     *
     * @param  int    $moduleID
     * @access public
     * @return array
     */
    public function getTemplatesByCategory($moduleID)
    {
        $moduleIdList = $this->dao->select('id')->from(TABLE_MODULE)->where('path')->like("%,{$moduleID},%")->andWhere('type')->eq('reportTemplate')->andWhere('deleted')->eq('0')->fetchPairs();
        if(empty($moduleIdList)) return array();

        return $this->dao->select('*')->from(TABLE_DOC)
            ->where('deleted')->eq('0')
            ->andWhere('templateType')->eq('reportTemplate')
            ->andWhere('vision')->eq($this->config->vision)
            ->andWhere('module')->in($moduleIdList)
            ->fetchAll('id', false);
    }

    /**
     * 删除报告模板。
     * Delete report template.
     *
     * @param  int    $id
     * @access public
     * @return bool
     */
    public function deleteTemplate($id)
    {
        if(empty($id)) return false;

        $this->loadModel('action');
        $this->dao->update(TABLE_DOC)->set('deleted')->eq(ACTIONMODEL::CAN_UNDELETED)->where('id')->eq($id)->exec();
        $this->action->create('reporttemplate', $id, 'deleted', '', ACTIONMODEL::CAN_UNDELETED);
        return true;
    }

    /**
     * 获取报告模板数据。
     * Get report template data.
     *
     * @param  int        $libID
     * @param  string     $status
     * @param  string     $orderBy
     * @param  string     $searchName
     * @param  int|string $objectID
     * @access public
     * @return array
     */
    public function getList($libID = 0, $status = 'all', $orderBy = 'id_desc', $searchName = '', $objectID = 0)
    {
        return $this->dao->select('*')->from(TABLE_DOC)
            ->where('deleted')->eq(0)
            ->andWhere('templateType')->eq('reportTemplate')
            ->andWhere('vision')->eq($this->config->vision)
            ->beginIF($libID)->andWhere('lib')->eq($libID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
            ->beginIF($searchName)->andWhere('title')->like("%{$searchName}%")->fi()
            ->beginIF($objectID)
            ->andWhere("(`objects`")->like("%,{$objectID},%")
            ->orWhere('`objects`')->eq('all')
            ->markRight(1)
            ->fi()
            ->orderBy($orderBy)
            ->fetchAll('id', false);
    }

    /**
     * 获取适用对象键值对。
     * Get object pairs.
     *
     * @access public
     * @return array
     */
    public function getObjectsPairs()
    {
        $objects = array();
        $workflowGroups = $this->loadModel('workflowgroup')->getList('project', 'main_desc,id_asc');
        foreach($workflowGroups as $group)
        {
            if($group->status != 'normal') continue;
            if($group->projectModel == 'kanban') continue;
            $objects[$group->id] = $group->name;
        }
        return $objects;
    }

    /**
     * 批量处理报告模板。
     * Batch process report templates.
     *
     * @param  array  $templateList
     * @access public
     * @return array
     */
    public function processTemplates($templateList, $modules = array(), $objects = array())
    {
        if(empty($templateList)) return array();

        $order   = 1;
        $modules = empty($modules) ? $this->getModules() : $modules;
        $objects = empty($objects) ? $this->getObjectsPairs() : $objects;
        foreach($templateList as $template)
        {
            $template->order       = $template->id;
            $template->moduleName  = '/' . (isset($modules[$template->module]) ? $modules[$template->module]->name : '');
            $template->cycle       = zget($this->lang->reporttemplate->cronFrequencyList, $template->cycle, '');
            $template->objectsName =  '';
            if(!empty($template->objects))
            {
                if($template->objects == 'all')
                {
                    $template->objectsName = $this->lang->all;
                }
                else
                {
                    $objectNameList = array();
                    $objectIdList   = explode(',', $template->objects);
                    foreach($objectIdList as $objectID) $objectNameList[$objectID] = zget($objects, $objectID, '');
                    $template->objectsName = implode($this->lang->comma, array_filter($objectNameList));
                }
            }
        }
        return $templateList;
    }

    /**
     * 检查模板是否有权限访问。
     * Check if template has permission.
     *
     * @param  object|bool $template
     * @access public
     * @return bool
     */
    public function checkPrivTemplate($template)
    {
        if(empty($template)) return false;

        if($template->status == 'draft' && $this->app->user->account != $template->addedBy) return false;
        if($this->app->user->admin) return true;
        if($template->acl == 'open') return true;

        $currentAccount = $this->app->user->account;
        if(!empty($template->addedBy) && $template->addedBy == $currentAccount) return true;
        if(!empty($template->users) && strpos(",{$template->users},", ",{$currentAccount},") !== false) return true;

        if(!empty($template->groups))
        {
            $userGroups = $this->app->user->groups;
            foreach($userGroups as $groupID)
            {
                if(strpos(",$template->groups,", ",$groupID,") !== false) return true;
            }
        }

        return false;
    }

    /**
     * 过滤掉无权限访问的模板。
     * Filter out templates without permission.
     *
     * @param  array  $templateList
     * @access public
     * @return array
     */
    public function filterPrivTemplates($templateList = array())
    {
        if(empty($templateList)) return array();

        foreach($templateList as $key => $template)
        {
            if(!$this->checkPrivTemplate($template)) unset($templateList[$key]);
        }
        return $templateList;
    }

    /**
     * 获取有权限查看的报告模板。
     * Get report templates with permission.
     *
     * @param  int    $libID
     * @param  string $status all|normal|draft
     * @access public
     * @return array
     */
    public function getTemplatePairs($libID = 0, $status = 'all')
    {
        $stmt = $this->dao->select('*')->from(TABLE_DOC)
            ->where('deleted')->eq(0)
            ->andWhere('templateType')->eq('reportTemplate')
            ->andWhere('vision')->eq($this->config->vision)
            ->beginIF($libID)->andWhere('lib')->eq($libID)->fi()
            ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
            ->query();

        $templatePairs = array();
        while($template = $stmt->fetch())
        {
            if(!$this->app->user->admin && !$this->checkPrivTemplate($template)) continue;
            $templatePairs[$template->id] = $template->title;
        }
        return $templatePairs;
    }

    /**
     * 保存docblock配置。
     * Save block config.
     *
     * @param  int      $templateID
     * @param  string   $type
     * @param  object   $blockContent
     * @param  int      $projectID
     * @access public
     * @return bool|int
     */
    public function saveBlockConfig($templateID, $type, $blockContent, $projectID = 0)
    {
        $docblock = new stdClass();
        $docblock->type    = $type;
        $docblock->doc     = $templateID;
        $docblock->content = json_encode($blockContent);
        $docblock->extra   = !empty($projectID) ? 'fromProject' : '';
        if($projectID) $docblock = $this->instantiationBlockContent($docblock, $projectID);

        $this->dao->insert(TABLE_DOCBLOCK)->data($docblock)->exec();
        return dao::isError() ? false : $this->dao->lastInsertId();
    }

    /**
     * 保存定时生成报告的配置。
     * Save the configuration of generating reports by timing.
     *
     * @param  int      $templateID
     * @param  object   $cycleConfig
     * @access public
     * @return array
     */
    public function saveCycleConfig($templateID, $cycleConfig)
    {
        if(empty($templateID)) return array();
        $oldTemplate = $this->loadModel('doc')->fetchByID($templateID);

        $template = new stdClass();
        $template->cycle       = $cycleConfig->turnon == 'on' ? $cycleConfig->frequency : '';
        $template->cycleConfig = json_encode($cycleConfig);
        if($oldTemplate->cycleConfig == $template->cycleConfig) return array();

        $this->dao->update(TABLE_DOC)->data($template)->where('id')->eq($templateID)->exec();
        $this->loadModel('action')->create('reporttemplate', $templateID, 'Editedcron');
        return common::createChanges($oldTemplate, $template);
    }

    /**
     * 停用一个报告模板。
     * Pause a report template.
     *
     * @param  int    $templateID
     * @access public
     * @return bool
     */
    public function pause($templateID)
    {
        $this->dao->update(TABLE_DOC)->set('status')->eq('pause')->where('id')->eq($templateID)->exec();
        return !dao::isError();
    }

    /**
     * 获取占位符数。
     * Get holder count.
     *
     * @param  string       $module
     * @param  string       $type
     * @param  int          $projectID
     * @param  array|object $blockContent
     * @access public
     * @return int|float
     */
    public function getHolderCount($module, $type, $projectID, $blockContent = array())
    {
        $condition = $this->reporttemplateTao->buildBlockCondition($module, $blockContent);

        if($module == 'weekly')
        {
            if($type == 'term')
            {
                if(empty($blockContent['date'])) return ' ';
                return substr($blockContent['date']['begin'], 0, 10) . ' ~ ' . substr($blockContent['date']['end'], 0, 10);
            }
            if($type == 'staff') return $this->getWeeklyStaffCount($projectID, $condition);
        }

        if($module == 'execution') return $this->getExecutionHolderCount($type, $projectID);
        if($module == 'task')      return $this->getTaskHolderCount($type, $projectID, $condition);
        if($module == 'story')     return $this->getStoryHolderCount($type, $projectID, $condition);
        if($module == 'bug')       return $this->getBugHolderCount($type, $projectID, $condition);
        if($module == 'testcase')  return $this->getCaseHolderCount($type, $projectID, $condition);
    }

    /**
     * 获取执行模块占位符数。
     * Get execution holder count.
     *
     * @param  string    $type
     * @param  int       $projectID
     * @access public
     * @return int
     */
    public function getExecutionHolderCount($type, $projectID)
    {
        static $statistics = array();
        if(isset($statistics[$type])) return $statistics[$type];

        $executions   = $this->loadModel('execution')->fetchExecutionList($projectID, 'all');
        $countStatics = $this->loadModel('project')->getMetricsCount($executions, array($type));

        $statistics[$type] = $countStatics->{$type};
        return $statistics[$type];
    }

    /**
     * 获取任务模块占位符数。
     * Get task holder count.
     *
     * @param  string    $type
     * @param  int       $projectID
     * @param  string    $condition
     * @access public
     * @return int
     */
    public function getTaskHolderCount($type, $projectID, $condition)
    {
        $tasks = $this->dao->select('*')->from(TABLE_TASK)->where('project')->eq($projectID)
            ->andWhere('deleted')->eq(0)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll();

        $statistics = $this->loadModel('task')->getMetricsCount($tasks, array($type));
        return zget($statistics, $type, 0);
    }

    /**
     * 获取需求模块占位符数。
     * Get story holder count.
     *
     * @param  string    $type
     * @param  int       $projectID
     * @param  string    $condition
     * @access public
     * @return int|float
     */
    public function getStoryHolderCount($type, $projectID, $condition)
    {
        $storyIdList = $this->dao->select("story")->from(TABLE_PROJECTSTORY)->where('project')->eq($projectID)->fetchPairs('story', 'story');
        $storyList   = $this->dao->select("*")->from(TABLE_STORY)->where('deleted')->eq(0)
            ->andWhere('id')->in($storyIdList)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');

        $project = $this->loadModel('project')->fetchByID($projectID);
        if($type == 'defect')
        {
            $bugList    = $this->dao->select("*")->from(TABLE_BUG)->where('deleted')->eq('0')->andWhere('project')->eq($projectID)->fetchAll('id');
            $statistics = $this->loadModel('execution')->getBugMetricsCount($bugList, $project, array($type));
        }
        elseif(in_array($type, array('hasCaseStoryNum', 'caseCoverage', 'caseDensity')))
        {
            $caseList   = $this->loadModel('testcase')->getExecutionCases('all', $projectID);
            $statistics = $this->testcase->getMetricsCount($caseList, $project, $storyList);
        }
        else
        {
            $statistics = $this->loadModel('story')->getMetricsCount($storyList, $project, array($type));
        }

        return zget($statistics, $type, 0);
    }

    /**
     * 获取Bug模块占位符数。
     * Get bug holder count.
     *
     * @param  string    $type
     * @param  int       $projectID
     * @param  string    $condition
     * @access public
     * @return int
     */
    public function getBugHolderCount($type, $projectID, $condition)
    {
        $bugList = $this->dao->select("*")->from(TABLE_BUG)->where('deleted')->eq('0')
            ->andWhere('project')->eq($projectID)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');
        $project    = $this->loadModel('project')->fetchByID($projectID);
        $statistics = $this->loadModel('execution')->getBugMetricsCount($bugList, $project, array($type));

        return zget($statistics, $type, 0);
    }

    /**
     * 获取用例模块占位符数。
     * Get case holder count.
     *
     * @param  string    $type
     * @param  int       $projectID
     * @param  string    $condition
     * @access public
     * @return int
     */
    public function getCaseHolderCount($type, $projectID, $condition)
    {
        $caseIdList = $this->dao->select('`case`')->from(TABLE_PROJECTCASE)->where('project')->eq($projectID)->fetchPairs('case', 'case');
        $caseList   = $this->dao->select('id,story')->from(TABLE_CASE)->where('deleted')->eq(0)
            ->andWhere('id')->in($caseIdList)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll();

        $statistics = $this->loadModel('testcase')->getMetricsCount($caseList);
        return zget($statistics, $type, 0);
    }

    /**
     * 获取周报投入人数。
     * Get weekly staff count.
     *
     * @param  int     $projectID
     * @param  string  $condition
     * @access public
     * @return int
     */
    public function getWeeklyStaffCount($projectID, $condition)
    {
        $executionSQL = $this->dao->select('id')->from(TABLE_EXECUTION)->where('project')->eq($projectID)->andWhere('type')->in('sprint,kanban,stage')->get();
        $teams        = $this->dao->select('account')->from(TABLE_EFFORT)->where('objectType')->eq('task')
            ->andWhere('deleted')->eq(0)
            ->andWhere('execution')->subIn($executionSQL)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchPairs();
        return count($teams);
    }

    /**
     * 获取图表选项。
     * Get chart options.
     *
     * @param  string       $module
     * @param  string       $type
     * @param  int          $projectID
     * @param  array|object $blockContent
     * @access public
     * @return array
     */
    public function getChartOptions($module, $type, $projectID, $blockContent = array())
    {
        $condition = isset($this->config->reporttemplate->weeklyChart[$type]) ? $this->reporttemplateTao->buildWeeklyCondition($type, $blockContent) : $this->reporttemplateTao->buildBlockCondition($module, $blockContent);
        if($module == 'execution') return $this->reporttemplateTao->getExecutionChartOptions($type, $projectID);
        if($module == 'story')     return $this->reporttemplateTao->getStoryChartOptions($type, $projectID, $condition);
        if($module == 'task')      return $this->reporttemplateTao->getTaskChartOptions($type, $projectID, $condition);
        if($module == 'bug')       return $this->reporttemplateTao->getBugChartOptions($type, $projectID, $condition);
        if($module == 'testcase')  return $this->reporttemplateTao->getCaseChartOptions($type, $projectID, $condition);
        if($module == 'project')   return $this->reporttemplateTao->getProjectChartOptions($type, $projectID, isset($blockContent['date']['end']) ? $blockContent['date']['end'] : '');
        return array();
    }

    /**
     * 实例化区块内容，将模板中的变量替换成实际值。
     * Instantiation block content.
     *
     * @param  object $block
     * @param  int    $projectID
     * @access public
     * @return object
     */
    public function instantiationBlockContent($block, $projectID)
    {
        $content = json_decode($block->content, true);
        if(empty($content)) $content = array();

        $content['project'] = $projectID;

        $this->app->loadClass('date');
        $datepickerFields = array();
        if(strpos($block->type, '_') !== false)
        {
            list($module)     = explode('_', $block->type);
            $datepickerFields = zget(zget($this->config->reporttemplate->measuremenuConditions, $module, array()), 'datepicker', array());
        }
        foreach($content as $field => $value)
        {
            if(in_array($field, $datepickerFields) || $field == 'date')
            {
                if(empty($value)) continue;
                if(!is_string($value) || $value[0] != '$') continue;

                $dateLimit = array();
                if($value == '$today')     $dateLimit = date::today();
                if($value == '$yesterday') $dateLimit = date::yesterday();
                if($value == '$lastWeek')  $dateLimit = date::getLastWeek();
                if($value == '$thisWeek')  $dateLimit = date::getThisWeek();
                if($value == '$nextWeek')  $dateLimit = date::getNextWeek();
                if($value == '$lastMonth') $dateLimit = date::getLastMonth();
                if($value == '$thisMonth') $dateLimit = date::getThisMonth();
                if($value == '$nextMonth') $dateLimit = date::getNextMonth();
                if(is_string($dateLimit))  $dateLimit = array('begin' => $dateLimit . ' 00:00:00', 'end' => $dateLimit . ' 23:59:59');
                if(empty($dateLimit)) continue;

                $content[$field] = $dateLimit;
            }
        }

        if(strpos($block->type, '_gantt') !== false)
        {
            $this->loadModel('doc');
            $this->loadModel('programplan');

            $content['ganttOptions'] = $this->doc->getGanttData($projectID);
            $content['showFields']   = $this->config->programplan->ganttCustom->ganttFields;
            $content['ganttFields']  = $this->doc->getGanttFields();
        }

        $block->content = json_encode($content);
        return $block;
    }

    /**
     * 获取项目属性占位符。
     * Get project properties.
     *
     * @param  array    $properties
     * @param  int      $projectID
     * @access public
     * @return array
     */
    public function getPropertyValues($properties, $projectID)
    {
        if(empty($properties)) return array();

        $project = $this->loadModel('project')->fetchByID($projectID);
        $users   = $this->loadModel('user')->getPairs('noletter|noempty');
        foreach($properties as $key => $property)
        {
            if(strpos($this->config->reporttemplate->builtinProperties, ",{$property},") !== false)
            {
                $properties[$key] = empty($project->{$property}) ? ' ' : $project->{$property};
                if($property == 'budget') $properties[$key] = !empty($project->budget) ? zget($this->lang->project->currencySymbol, $project->budgetUnit) . ' ' . $project->budget : $this->lang->project->future;
                if($property == 'end' && $properties[$key] == LONG_TIME) $properties[$key] = $this->lang->project->longTime;
                if($property == 'desc' && !empty($project->desc)) $properties[$key] = strip_tags($project->desc);
            }
            elseif(strpos($this->config->reporttemplate->userProperties, ",{$property},") !== false)
            {
                $properties[$key] = zget($users, $project->{$property}, ' ');
            }
            elseif(strpos($this->config->reporttemplate->multipleUserProperties, ",{$property},") !== false)
            {
                $userNameList = array();
                $userList     = explode(',', $project->{$property});
                foreach($userList as $user) $userNameList[$user] = zget($users, $user, ' ');
                $properties[$key] = !empty($userNameList) ? implode($this->lang->comma, array_filter($userNameList)) : ' ';
            }
            elseif($property == 'parent')
            {
                $properties[$key] = !empty($project->parent) ? $this->dao->select('name')->from(TABLE_PROJECT)->where('id')->eq($project->parent)->fetch('name') : ' ';
            }
            else
            {
                $fieldListVar = isset($this->config->reporttemplate->propertyMap[$property]) ? $this->config->reporttemplate->propertyMap[$property] : $property . 'List';
                $fieldList    = isset($this->lang->project->{$fieldListVar}) ? $this->lang->project->{$fieldListVar} : array();
                $properties[$key] = zget($fieldList, $project->{$property}, ' ');
            }
        }
        return $properties;
    }

    /**
     * 获取项目下需求、Bug、用例、任务等列表数据。
     * Get story, Bug, testcase, task list data under project.
     *
     * @param  object $block
     * @param  int    $projectID
     * @access public
     * @return object
     */
    public function getDataList($block, $projectID)
    {
        $this->loadModel('doc');

        $type = $block->type;
        $block->settings = helper::createLink('reporttemplate', 'ajaxBuildZentaoListConfig', "type={$block->type}&oldBlockID={blockID}&projectID={$projectID}");

        $blockContent = json_decode($block->content);
        $blockContent->project   = array($projectID);
        $blockContent->projectID = $projectID;
        $blockContent->product   = $this->dao->select('product')->from(TABLE_PROJECTPRODUCT)->where('project')->eq($projectID)->fetchPairs();
        $blockContent->execution = $this->dao->select('id')->from(TABLE_EXECUTION)->where('project')->eq($projectID)->fetchPairs();

        $getColsMethod = isset($this->config->reporttemplate->getTableColsMethod[$type]) ? $this->config->reporttemplate->getTableColsMethod[$type] : "get{$type}TableCols";
        $getDataMethod = isset($this->config->reporttemplate->getTableDataMethod[$type]) ? $this->config->reporttemplate->getTableDataMethod[$type] : "get{$type}TableData";
        if(method_exists($this->doc, $getColsMethod)) $blockContent->cols = call_user_func_array(array($this->doc, $getColsMethod), array());
        if(method_exists($this->doc, $getDataMethod))
        {
            $params     = array();
            $filterType = strpos(',HLDS,DDS,DBDS,ADS,', ",{$type},") !== false ? 'design' : $type;
            foreach($this->config->doc->getTableDataParams[$filterType] as $paramKey) $params[$paramKey] = !isset($blockContent->{$paramKey}) ? '' : $blockContent->{$paramKey};
            if(strpos(',HLDS,DDS,DBDS,ADS,', ",{$type},") !== false) $params['type'] = $type;

            $contentData = call_user_func_array(array($this->doc, $getDataMethod), $params);
            if(is_array($contentData) && isset($contentData['result']) && $contentData['result'] == 'fail') $contentData = array();
            $blockContent->data = $contentData;
        }
        $block->content = json_encode($blockContent);
        return $block;
    }

    /**
     * 保存需求、Bug、用例、任务等列表数据。
     * Save story, Bug, testcase, task list data.
     *
     * @param  int          $templateID
     * @param  int          $projectID
     * @param  string       $type
     * @param  object|array $blockContent
     * @param  bool         $isTemplate
     * @access public
     * @return bool|int
     */
    public function saveDataList($templateID, $projectID, $type, $blockContent = null, $isTemplate = true)
    {
        $block = new stdClass();
        $block->doc      = $templateID;
        $block->extra    = $isTemplate ? 'fromTemplate' : 'fromReport';
        $block->type     = $type;
        $block->settings = inlink('ajaxBuildZentaoListConfig', "type=$type&oldBlockID={blockID}&projectID={$projectID}");
        $block->content  = json_encode($blockContent);
        if(!$isTemplate) $block = $this->getDataList($block, $projectID);

        $this->dao->insert(TABLE_DOCBLOCK)->data($block)->exec();

        if(dao::isError()) return false;
        return $this->dao->lastInsertId();
    }

    /**
     * 构建条件字段配置，用于前端。
     * Build condition fields.
     *
     * @param  string $module
     * @param  array  $conditions
     * @param  bool   $isTemplate
     * @param  string $type
     * @access public
     * @return array
     */
    public function buildConditionFields($module, $conditions = array(), $isTemplate = true, $type  = '')
    {
        $this->loadModel($module);

        $dpText      = $this->lang->datepicker->dpText;
        $datePeriods = array('$yesterday' => $dpText->TEXT_YESTERDAY, '$today' => $dpText->TEXT_TODAY, '$lastWeek' => $dpText->TEXT_PREV_WEEK, '$thisWeek' => $dpText->TEXT_THIS_WEEK, '$lastMonth' => $dpText->TEXT_PREV_MONTH, '$thisMonth' => $dpText->TEXT_THIS_MONTH);

        $conditionFields = array();
        if(isset($this->config->reporttemplate->weeklyChart[$type]))
        {
            $moduleConditionFields = $this->config->reporttemplate->weeklyChart[$type];

            /* Build weekly report date fields. */
            if(isset($moduleConditionFields['dateperiods']))
            {
                $dateItems = array();
                $periods   = arrayUnion($datePeriods, array('$nextWeek' => $dpText->TEXT_NEXT_WEEK, '$nextMonth' => $dpText->TEXT_NEXT_MONTH));
                foreach($moduleConditionFields['dateperiods'] as $period) $dateItems[$period] = $periods[$period];

                if($isTemplate) $conditionFields['date'] = array('name' => 'date', 'label' => $this->lang->reporttemplate->dateRange, 'control' => 'picker', 'width' => '1/2', 'items' => $dateItems, 'value' => zget($conditions, 'date', ''));
                if(!$isTemplate)
                {
                    $dateLimit = zget($conditions, 'date', '');
                    if(empty($dateLimit)) $dateLimit = array('begin' => '', 'end' => '');
                    $conditionFields['date'] = array('name' => 'date', 'label' => $this->lang->reporttemplate->dateRange, 'control' => 'datepicker', 'width' => 'full', 'value' => $dateLimit);
                }
            }
        }
        elseif(isset($this->config->reporttemplate->measuremenuConditions[$module]))
        {
            $moduleConditionFields = $this->config->reporttemplate->measuremenuConditions[$module];
            /* Build picker fields. */
            foreach($moduleConditionFields['picker'] as $field)
            {
                $itemsKey = "{$field}List";
                if($module == 'task' && $field == 'closedReason')      $itemsKey = 'reasonList';
                if($module == 'testcase' && $field == 'lastRunResult') $itemsKey = 'resultList';
                $conditionFields[$field] = array('name' => $field, 'label' => zget($this->lang->{$module}, $field), 'control' => 'picker', 'width' => '1/2', 'items' => array_filter(zget($this->lang->{$module}, $itemsKey, array())), 'multiple' => true, 'value' => zget($conditions, $field, ''));
            }
            /* Build date fields. */
            foreach($moduleConditionFields['datepicker'] as $field)
            {
                if($isTemplate)  $conditionFields[$field] = array('name' => $field, 'label' => zget($this->lang->{$module}, $field), 'control' => 'picker', 'width' => '1/2', 'items' => $datePeriods, 'value' => zget($conditions, $field, ''));
                if(!$isTemplate)
                {
                    $dateLimit = zget($conditions, $field, '');
                    if(empty($dateLimit)) $dateLimit = array('begin' => '', 'end' => '');
                    $conditionFields[$field] = array('name' => $field, 'label' => zget($this->lang->{$module}, $field), 'control' => 'datepicker', 'width' => 'full', 'value' => $dateLimit);
                }
            }
        }

        return $conditionFields;
    }

    /**
     * 解析zentao配置，生成可读条件。
     * Parse zentao config to a string.
     *
     * @param  string $module
     * @param  array  $conditions
     * @param  string $type
     * @access public
     * @return string
     */
    public function parseZentaoConfig($module, $conditions = array(), $type = '')
    {
        if($type) list($module, $classKey, $chartKey) = explode('_', $type);
        if($module == 'execution') return $this->lang->reporttemplate->executionDataTips;
        if($module == 'project' && !empty($chartKey))
        {
            if($chartKey == 'gantt') return $this->lang->reporttemplate->executionDataTips;
            if($chartKey == 'workload') return sprintf($this->lang->reporttemplate->notice->noSettings, $this->lang->reporttemplate->task);
        }

        $conditionFields = $this->buildConditionFields($module, $conditions, true, $type);

        $this->app->loadLang('search');
        $parsedConditions = array();
        foreach($conditions as $field => $values)
        {
            if(is_array($values)) $values = array_filter($values);
            if(empty($values)) continue;
            if(!isset($conditionFields[$field])) continue;

            $conditionField  = $conditionFields[$field];
            $parsedCondition = '“' . $conditionField['label'] . '”';
            if(in_array($field, $this->config->reporttemplate->measuremenuConditions[$module]['datepicker']) || isset($this->config->reporttemplate->weeklyChart[$type]))
            {
                $parsedCondition .= $this->lang->search->operators['between'];
                $parsedCondition .= is_string($values) ? $conditionField['items'][$values] : implode($this->lang->to, $values);
            }
            else
            {
                $parsedCondition .= $this->lang->search->operators['include'];
                $parsedCondition .= implode('、', array_map(function($value) use ($conditionField)
                {
                    return zget($conditionField['items'], $value);
                }, $values));
            }
            $parsedConditions[] = $parsedCondition;
        }

        if(empty($parsedConditions)) return sprintf($this->lang->reporttemplate->notice->noSettings, $this->lang->reporttemplate->{$module});
        return implode(' ' . $this->lang->search->andor['and'] . ' ', $parsedConditions);
    }

    /**
     * 从session中更新docblock表的content字段。
     * Update block content from session.
     *
     * @access public
     * @return void
     */
    public function updateBlockContentFromSession()
    {
        $newBlockContents = $this->session->blockContents;
        if(empty($newBlockContents) || !is_array($newBlockContents)) return;

        foreach($newBlockContents as $blockID => $blockContent) $this->dao->update(TABLE_DOCBLOCK)->set('content')->eq($blockContent)->where('id')->eq($blockID)->exec();
        unset($_SESSION['blockContents']);
    }

    /**
     * 获取用户列表。
     * Get user list.
     *
     * @access public
     * @return array
     */
    public function getUserList()
    {
        return $this->dao->select('account,realname,avatar')->from(TABLE_USER)->where('deleted')->eq(0)->fetchAll('account');
    }

    /**
     * 获取文档区块数据。
     * Get doc block data.
     *
     * @param  array $idList
     * @access public
     * @return array
     */
    public function getDocBlocks($idList = array())
    {
        return $this->dao->select('*')->from(TABLE_DOCBLOCK)
            ->where('1=1')
            ->beginIF(!empty($idList))->andWhere('id')->in($idList)->fi()
            ->fetchAll('id', false);
    }

    /**
     * 定时创建报告。
     * Generate weekly report.
     *
     * @access public
     * @return array
     */
    public function createCycleReport()
    {
        $templates = $this->dao->select('id,objects,cycle,cycleConfig,vision')->from(TABLE_DOC)
            ->where('deleted')->eq(0)
            ->andWhere('templateType')->eq('reportTemplate')
            ->andWhere('status')->eq('normal')
            ->andWhere('cycle')->ne('')
            ->beginIF(!helper::hasFeature('BI'))->andWhere('builtIn')->eq('0')->fi()
            ->fetchAll('id');

        $workflowGroups = $this->dao->select('id,projectModel')->from(TABLE_WORKFLOWGROUP)->where('deleted')->eq(0)->andWhere('objectID')->eq('0')->andWhere('status')->eq('normal')->andWhere('type')->eq('project')->fetchPairs('id', 'projectModel');
        $projects       = $this->dao->select('id,name,model,PM,type,begin,end,vision,whitelist')->from(TABLE_PROJECT)->where('deleted')->eq(0)->andWhere('status')->eq('doing')->andWhere('type')->eq('project')->andWhere('model')->ne('kanban')->fetchAll('id');
        $projectIdList  = array_keys($projects);
        $teamGroups     = $this->dao->select('root,account')->from(TABLE_TEAM)->where('type')->eq('project')->andWhere('root')->in($projectIdList)->fetchGroup('root', 'account');
        $stakeholders   = $this->loadModel('stakeholder')->getStakeholderGroup($projectIdList);

        $projectModels = array('scrum' => array('scrum', 'agileplus'), 'waterfall' => array('waterfall', 'waterfallplus', 'ipd'));
        $weekIndex     = ceil((date('j') + date('w', strtotime(date('Y-m-01')))) / 7);
        $weekIndex     = $this->lang->reporttemplate->weekNumber[$weekIndex - 1];

        $this->loadModel('action');
        $this->loadModel('weekly');

        $log = new stdclass();
        $log->objectType  = 'reporttemplate';
        $log->contentType = 'text';
        $log->date        = helper::now();

        $errors = array();
        $report = new stdclass();
        $report->templateType = 'projectReport';
        $report->type         = 'text';
        $report->addedBy      = 'system';
        $report->addedDate    = helper::now();
        foreach($templates as $template)
        {
            $successCount = $failCount = 0;
            $selectedModels = array_merge($projectModels['scrum'], $projectModels['waterfall']);
            if($template->objects != 'all')
            {
                $selectedModels = array();
                $mergedModels   = array();
                foreach(array_filter(explode(',', $template->objects)) as $groupID)
                {
                    $model = zget($workflowGroups, $groupID, '');
                    if(isset($mergedModels[$model])) continue;
                    if(isset($projectModels[$model]))
                    {
                        $selectedModels = array_merge($selectedModels, $projectModels[$model]);
                        $mergedModels[$model] = $model;
                    }
                }
            }

            $cycleConfig = json_decode($template->cycleConfig);
            $frequency   = $cycleConfig->frequency;
            if($frequency == 'day') $reportTitle = sprintf($this->lang->reporttemplate->titleTemplate['day'], date(DT_DATE3));
            if($frequency == 'week')
            {
                if(date('w') != 1) continue;
                $reportTitle = sprintf($this->lang->reporttemplate->titleTemplate['week'],  mb_substr(date(DT_DATE3), 0, -3) . $weekIndex);
            }
            if($frequency == 'month')
            {
                if(date('j') != 1) continue;
                $reportTitle = sprintf($this->lang->reporttemplate->titleTemplate['month'], mb_substr(date(DT_DATE3), 0, -3));
            }
            if(empty($reportTitle)) continue;

            $report->title        = $reportTitle;
            $report->reportModule = $frequency;
            foreach($projects as $project)
            {
                if($project->vision != $template->vision) continue;
                if(!in_array($project->model, $selectedModels)) continue;

                $projectTeams        = implode(',', array_keys(zget($teamGroups,   $project->id, array())));
                $projectStakeholders = implode(',', array_keys(zget($stakeholders, $project->id, array())));

                $report->project    = $project->id;
                $report->template   = $template->id;
                $report->acl        = $cycleConfig->acl;
                $report->readGroups = zget($cycleConfig, 'readGroups', '');
                $report->readUsers  = $this->reporttemplateTao->replaceProjectUsers($project, $projectTeams, $projectStakeholders, zget($cycleConfig, 'readUsers', ''));
                $report->groups     = zget($cycleConfig, 'groups', '');
                $report->users      = $this->reporttemplateTao->replaceProjectUsers($project, $projectTeams, $projectStakeholders, zget($cycleConfig, 'users', ''));

                $reportID = $this->weekly->create($report);
                if(dao::isError())
                {
                    $errors[] = dao::getError();
                    $failCount++;
                    continue;
                }

                $this->dao->update(TABLE_DOC)->set('version')->eq(1)->where('id')->eq($reportID)->andWhere('version')->eq('0')->exec();
                $this->dao->update(TABLE_DOCCONTENT)->set('version')->eq(1)->where('doc')->eq($reportID)->andWhere('version')->eq('0')->exec();
                $this->action->create('weekly', $reportID, 'created', '', '', 'system');
                $successCount++;
            }

            $log->objectID = $template->id;
            $log->result   = sprintf($this->lang->reporttemplate->logTemplate, $successCount, $failCount);
            $this->dao->insert(TABLE_LOG)->data($log)->exec();
        }

        return $errors;
    }

    /**
     * 获取指定reportTemplate的定时日志。
     * Get the timing log of the specified report template.
     *
     * @param  int    $templateID
     * @param  int    $limit
     * @access public
     * @return array
     */
    public function getCronLogs($templateID, $limit = 20)
    {
        return $this->dao->select('id,`date`,`result`')->from(TABLE_LOG)->where('objectType')->eq('reporttemplate')
            ->andWhere('objectID')->eq($templateID)
            ->orderBy('id_desc')
            ->limit($limit)
            ->fetchAll('id', false);
    }

    /**
     * 处理awContent 的 fetcher。
     * Process fetcher for raw content.
     *
     * @param  string $rawContent
     * @access public
     * @return string
     */
    public function processFetcher($rawContent)
    {
        $content = json_decode($rawContent);

        $regs = array('/reporttemplate-ajaxZentaoChart-' => array('reporttemplate', 'ajaxZentaoChart', 'type=%s&blockID=%s'), '/doc-zentaoList-' => array('doc', 'zentaoList', 'type=%s&blockID=%s'));
        if($this->config->requestType == 'PATH_INFO') $regs = array('m=reporttemplate&f=ajaxZentaoChart&' => array('reporttemplate', 'ajaxZentaoChart', ''), 'm=doc&f=zentaoList&' => array('doc', 'zentaoList', ''));
        $replaceFetcher = function($content) use (&$replaceFetcher, $regs)
        {
            if(!is_array($content) && !is_object($content)) return;
            foreach($content as $key => $value)
            {
                if($key == 'content' && isset($value->fetcher))
                {
                    foreach($regs as $reg => $method)
                    {
                        $pos = stripos($value->fetcher, $reg);
                        if($pos !== false)
                        {
                            $params = substr($value->fetcher, $pos + strlen($reg));
                            if(!empty($method[2]))
                            {
                                $pos = strrpos($params, '.');
                                if($pos !== false) $params = substr($params, 0, $pos);
                                $params = str_replace('%s', '', vsprintf($method[2], explode('-', $params)));
                            }
                            $value->fetcher = helper::createLink($method[0], $method[1], $params);
                        }
                    }
                }
                if(is_array($value) || is_object($value)) $replaceFetcher($value);
            }
        };

        $replaceFetcher($content);
        $rawContent = json_encode($content);

        return $rawContent;
    }
}
