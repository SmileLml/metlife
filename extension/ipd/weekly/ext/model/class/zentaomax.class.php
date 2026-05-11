<?php
class zentaomaxWeekly extends weeklyModel
{
    /**
     * 创建报告。
     * Create report.
     *
     * @param  object   $report
     * @access public
     * @return bool|int
     */
    public function create($report)
    {
        $report->lib     = 0;
        $report->vision  = $this->config->vision;
        $report->version = 0;
        $this->dao->insert(TABLE_DOC)->data($report)->autoCheck()->exec();
        if(dao::isError()) return false;

        $reportID = $this->dao->lastInsertID();
        $this->dao->update(TABLE_DOC)->set('`order`')->eq($reportID)->set('path')->eq(",{$reportID},")->where('id')->eq($reportID)->exec();
        if(dao::isError()) return false;

        if($report->template)     $reportContent = $this->dao->select('*')->from(TABLE_DOCCONTENT)->where('doc')->eq($report->template)->orderBy('version desc')->limit(1)->fetch();
        if(empty($reportContent)) $reportContent = new stdclass();
        unset($reportContent->id);

        if(!empty($reportContent->rawContent)) $reportContent = $this->copyDocBlock($reportID, $reportContent, $report->project);

        $reportContent->doc        = $reportID;
        $reportContent->title      = $report->title;
        $reportContent->type       = 'doc';
        $reportContent->content    = '';
        $reportContent->version    = 0;
        $reportContent->addedBy    = $this->app->user->account;
        $reportContent->addedDate  = helper::now();
        $reportContent->editedBy   = $reportContent->addedBy;
        $reportContent->editedDate = $reportContent->addedDate;
        $this->dao->insert(TABLE_DOCCONTENT)->data($reportContent)->exec();

        return dao::isError() ? false : $reportID;
    }

    /**
     * 复制模板中的区块数据。
     * Copy the block data from the template.
     *
     * @param  int    $reportID
     * @param  object $reportContent
     * @param  int    $projectID
     * @access public
     * @return object
     */
    public function copyDocBlock($reportID, $reportContent, $projectID)
    {
        if(empty($reportContent->rawContent)) return $reportContent;

        $content     = json_decode($reportContent->rawContent);
        $blockIdList = array();
        $holderNames = array();
        $zentaoList  = array();
        $foundDocBlocks = function($content) use (&$blockIdList, &$holderNames, &$foundDocBlocks, &$zentaoList)
        {
            if(!is_array($content) && !is_object($content)) return;
            foreach($content as $key => $value)
            {
                if($key == 'holder' && isset($value->name))
                {
                    $holderNames[] = $value->name;
                    if(!empty($value->data->blockID)) $blockIdList[] = $value->data->blockID;
                }
                if(!empty($value->props->content->fetcher))
                {
                    preg_match('/(__TML_ZENTAOLIST__|__TML_ZENTAOCHART__)(\d+)/', $value->props->content->fetcher, $matches);
                    $blockType = $matches[1] == '__TML_ZENTAOCHART__' ? 'chart' : 'list';
                    $blockID   = $matches[2];
                    $blockIdList[$blockID] = $blockID;
                    if($blockType == 'list') $zentaoList[$blockID] = $blockID;
                }
                if(is_array($value) || is_object($value)) $foundDocBlocks($value);
            }
        };
        $foundDocBlocks($content);

        $this->loadModel('reporttemplate');

        $blockMaps = array();
        $blocks    = $this->dao->select('*')->from(TABLE_DOCBLOCK)->where('id')->in($blockIdList)->fetchAll('id', false);
        foreach($blocks as $blockID => $block)
        {
            unset($block->id);
            $block = isset($zentaoList[$blockID]) ? $this->reporttemplate->getDataList($block, $projectID) : $this->reporttemplate->instantiationBlockContent($block, $projectID);
            $block->doc   = $reportID;
            $block->extra = isset($zentaoList[$blockID]) ? 'fromReport' : 'fromTemplate';

            $this->dao->insert(TABLE_DOCBLOCK)->data($block)->exec();
            $blockMaps[$blockID] = $this->dao->lastInsertID();
        }

        $counts     = array();
        $hints      = array();
        $properties = array();
        foreach($holderNames as $holderName)
        {
            list($module, $type, $blockID) = explode('_', "{$holderName}_0");

            $newHolderName = $module . '_' . $type;
            if($module == 'property')
            {
                $properties[$newHolderName] = $type;
                continue;
            }

            if(isset($blockMaps[$blockID])) $newHolderName .= '_' . $blockMaps[$blockID];
            $block        = zget($blocks, $blockID, null);
            $blockContent = empty($block->content) ? array() : json_decode($block->content, true);
            $counts[$newHolderName] = $this->reporttemplate->getHolderCount($module, $type, $projectID, $blockContent);
            $hints[$newHolderName]  = $this->lang->reporttemplate->notice->filter . $this->lang->colon . $this->reporttemplate->parseZentaoConfig($module, $blockContent);
        }

        $properties       = $this->reporttemplate->getPropertyValues($properties, $projectID);
        $replaceDocBlocks = function($content) use (&$replaceDocBlocks, $blockMaps, $counts, $properties, $hints)
        {
            if(!is_array($content) && !is_object($content)) return;
            foreach($content as $key => $value)
            {
                if($key == 'holder' && isset($value->name))
                {
                    if(!empty($value->data->blockID))
                    {
                        $value->data->blockID = $blockMaps[$value->data->blockID];
                        $value->name = $value->data->type . '_' . $value->data->blockID; // 替换新 blockID
                    }
                    if(isset($counts[$value->name]))     $value->text = (string)$counts[$value->name]; // 替换占位符数据
                    if(isset($properties[$value->name])) $value->text = (string)$properties[$value->name]; // 替换占位符数据
                    if(isset($hints[$value->name]))      $value->hint = (string)$hints[$value->name]; // 替换占位符提示信息
                }
                if(!empty($value->props->content->fetcher))
                {
                    preg_match('/(__TML_ZENTAOLIST__|__TML_ZENTAOCHART__)(\d+)/', $value->props->content->fetcher, $matches);
                    $blockID = $matches[2];
                    if($blockID)
                    {
                        $value->props->content->fetcher = str_replace($matches[0], $blockMaps[$blockID], $value->props->content->fetcher);
                        if(!empty($value->props->content->exportUrl)) $value->props->content->exportUrl = str_replace($matches[0], $blockMaps[$blockID], $value->props->content->exportUrl);
                    }
                }
                if(is_array($value) || is_object($value)) $replaceDocBlocks($value);
            }
        };
        $replaceDocBlocks($content);

        $reportContent->rawContent = json_encode($content);
        return $reportContent;
    }

    /**
     * 获取报告列表。
     * Get report list.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  string $moduleID
     * @param  string $orderBy
     * @param  int    $limit
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $browseType = 'all', $moduleID = '', $orderBy = 'id_desc', $limit = 0)
    {
        if(empty($projectID)) return array();

        $browseType = ($browseType == 'bymodule' && $this->session->weeklyBrowseType) ? $this->session->weeklyBrowseType : $browseType;
        $begin      = $end = '';
        if(in_array($browseType, array('today', 'thisweek', 'thismonth'))) list($begin, $end) = $this->getBeginAndEnd($browseType);
        return $this->dao->select('*')->from(TABLE_DOC)
            ->where('deleted')->eq(0)
            ->andWhere('project')->eq($projectID)
            ->andWhere('templateType')->eq('projectReport')
            ->andWhere("(status = 'normal' or (status = 'draft' and addedBy='{$this->app->user->account}'))")
            ->beginIF($begin && $end)->andWhere('addedDate')->between($begin, $end)->fi()
            ->beginIF(!empty($moduleID))->andWhere('reportModule')->eq($moduleID)->fi()
            ->beginIF(!common::hasPriv('milestone', 'index'))->andWhere('reportModule')->ne('milestone')->fi()
            ->orderBy($orderBy)
            ->beginIF($limit > 0)->limit($limit)->fi()
            ->fetchAll('id', false);
    }

    /**
     * 根据给定的周期获取开始和结束日期。
     * Get begin and end date by given period.
     *
     * @param  string $period
     * @access public
     * @return array
     */
    public function getBeginAndEnd($period = '')
    {
        if(!in_array($period, array('today', 'thisweek', 'thismonth'))) return array();

        if($period == 'today') return array(date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59'));

        $this->app->loadClass('date');
        $func = "get{$period}";
        extract(date::$func());
        return array($begin, $end);
    }

    /**
     * 判断报告操作是否可以点击。
     * Check if report action is clickable.
     *
     * @param  object $report
     * @param  string $action
     * @access public
     * @return bool
     */
    public function isClickable($report, $action)
    {
        if((!empty($report->weeklyDate) || $report->reportModule == 'milestone') && in_array($action, array('edit', 'delete'))) return false;
        if($action == 'edit') return (bool)$report->editable;
        return true;
    }

    /**
     * 构建搜索表单。
     * Build search form.
     *
     * @param  int    $queryID
     * @param  string $actionURL
     * @access public
     * @return void
     */
    public function buildSearchForm($queryID, $actionURL)
    {
        $this->config->weekly->search['actionURL'] = $actionURL;
        $this->config->weekly->search['queryID']   = $queryID;
        $this->config->weekly->search['params']['template']['values']     = $this->loadModel('reporttemplate')->getTemplatePairs(0, 'normal');
        $this->config->weekly->search['params']['reportModule']['values'] = $this->getModulePairs($this->session->project, 'withMilestone');

        $this->loadModel('search')->setSearchParams($this->config->weekly->search);
    }

    /**
     * 根据查询条件获取报告列表。
     * Get report list by query.
     *
     * @param  int    $projectID
     * @param  int    $queryID
     * @param  string $orderBy
     * @access public
     * @return array
     */
    public function getBySearch($projectID = 0, $queryID = 0, $orderBy = 'id_desc')
    {
        if($queryID)
        {
            $query = $this->loadModel('search')->getQuery($queryID);
            if($query)
            {
                $this->session->set('weeklyQuery', $query->sql);
                $this->session->set('weeklyForm', $query->form);
            }
            else
            {
                $this->session->set('weeklyQuery', ' 1 = 1');
            }
        }
        else
        {
            if($this->session->weeklyQuery == false) $this->session->set('weeklyQuery', ' 1 = 1');
        }

        return $this->dao->select('*')->from(TABLE_DOC)
            ->where($this->session->weeklyQuery)
            ->andWhere('deleted')->eq(0)
            ->andWhere('project')->eq($projectID)
            ->andWhere('templateType')->eq('projectReport')
            ->andWhere("(status = 'normal' or (status = 'draft' and addedBy='{$this->app->user->account}'))")
            ->beginIF(!common::hasPriv('milestone', 'index'))->andWhere('reportModule')->ne('milestone')->fi()
            ->orderBy($orderBy)
            ->fetchAll('id', false);
    }

    /**
     * 删除一个报告。
     *
     * @param  int    $reportID
     * @access public
     * @return bool
     */
    public function deleteReport($reportID)
    {
        $this->dao->update(TABLE_DOC)->set('deleted')->eq(1)->where('id')->eq($reportID)->exec();
        if(dao::isError()) return false;

        $this->loadModel('action')->create('weekly', $reportID, 'deleted', '', ACTIONMODEL::CAN_UNDELETED);
        return !dao::isError();
    }

    /**
     * 构建周报项目进度表格。
     * Build the progress of a project.
     *
     * @param  int    $projectID
     * @param  string $end
     * @access public
     * @return object
     */
    public function buildSummaryTable($projectID, $end = '')
    {
        $tableData = new stdclass();
        $tableData->headers = array();
        $tableData->rowspan = array();
        $tableData->dataset = array();
        if(empty($projectID)) return $tableData;
        if(empty($end)) $end = date('Y-m-d');

        $executions = $this->dao->select('id,begin,end,realBegan,realEnd,status')->from(TABLE_EXECUTION)->where('deleted')->eq(0)->andWhere('vision')->eq($this->config->vision)->andWhere('project')->eq($projectID)->fetchAll('id');
        $stmt       = $this->dao->select('id,execution,estStarted,deadline,estimate,consumed,`left`,status,closedReason')->from(TABLE_TASK)->where('execution')->in(array_keys($executions))->andWhere("isParent")->eq(0)->andWhere("deleted")->eq(0)->andWhere("status")->ne('cancel')->query();

        $PV = $EV = 0;
        $this->loadModel('holiday');
        while($task = $stmt->fetch())
        {
            if(empty($task->execution)) continue;
            $execution = $executions[$task->execution];
            if(helper::isZeroDate($task->estStarted)) $task->estStarted = $execution->begin;
            if(helper::isZeroDate($task->deadline))   $task->deadline   = $execution->end;

            if($task->deadline <= $end)
            {
                $PV += $task->estimate;
            }
            elseif($task->estStarted <= $end)
            {
                $fullDays       = $this->holiday->getActualWorkingDays($task->estStarted, $task->deadline);
                $weekActualDays = $this->holiday->getActualWorkingDays($task->estStarted, $end);
                if(!empty($fullDays) and !empty($weekActualDays)) $PV += round(count($weekActualDays) / count($fullDays) * $task->estimate, 2);
            }

            if($task->status == 'done' || $task->closedReason == 'done')
            {
                $EV += $task->estimate;
            }
            else
            {
                $task->progress = 0;
                if(($task->consumed + $task->left) > 0) $task->progress = round($task->consumed / ($task->consumed + $task->left) * 100, 2);
                $EV += round($task->estimate * $task->progress / 100, 2);
            }
        }
        $AC = round((float)$this->dao->select('sum(consumed) as consumed')->from(TABLE_EFFORT)->where('project')->eq($projectID)->andWhere('date')->le($end)->andWhere('deleted')->eq(0)->fetch('consumed'), 2);
        $SV = $PV == 0 ? 0 : -1 * round(1 - ($EV / $PV), 2);
        $CV = $AC == 0 ? 0 : -1 * round(1 - ($EV / $AC), 2);

        $tableData->rowspan   = array(1 => array(2 => 4, 3 => 4));
        $tableData->dataset[] = array($this->lang->weekly->progress, '', $this->lang->weekly->analysisResult, '');
        $tableData->dataset[] = array($this->lang->weekly->pv, $PV, $this->lang->weekly->progress, $this->getTips('progress', $SV) . '<br/>' . $this->getTips('cost', $CV));
        $tableData->dataset[] = array($this->lang->weekly->ev, $EV, '', '');
        $tableData->dataset[] = array($this->lang->weekly->ac, $AC, '', '');
        $tableData->dataset[] = array($this->lang->weekly->sv, $SV ? $SV . '%' : '', '', '');
        $tableData->dataset[] = array($this->lang->weekly->cv, ($CV ? $CV . '%' : ''), $this->lang->weekly->cost, $AC * zget($this->config->custom, 'cost', 1));

        return $tableData;
    }

    /**
     * 构建项目计划工作量统计表格。
     * Build project workload table.
     *
     * @param  int    $projectID
     * @access public
     * @return object
     */
    public function buildWorkloadTable($projectID)
    {
        global $app;
        $app->loadLang('task');

        $tasks        = $this->dao->select('id,type,estimate')->from(TABLE_TASK)->where('deleted')->eq(0)->andWhere('project')->eq($projectID)->andWhere('`isParent`')->eq(0)->fetchAll();
        $total        = 0;
        $estimateList = array();
        foreach($tasks as $task)
        {
            $total += $task->estimate;

            if(!isset($estimateList[$task->type])) $estimateList[$task->type] = 0;
            $estimateList[$task->type] += $task->estimate;
        }

        $headers[] = array('field' => 'type', 'name' => 'type', 'label' => $this->lang->task->type);
        $dataset[] = $this->lang->weekly->workload;
        foreach($this->lang->task->typeList as $key => $value)
        {
            if(!$key) continue;
            $headers[] = array('field' => $key, 'name' => $key, 'label' => $value);
            $dataset[] = isset($estimateList[$key]) ? round((float)$estimateList[$key], 2) : 0;
        }
        $headers[] = array('field' => 'total', 'name' => 'total', 'label' => $this->lang->weekly->total);
        $dataset[] = $total;

        $tableData = new stdclass();
        $tableData->headers[] = $headers;
        $tableData->dataset[] = $dataset;

        return $tableData;
    }

    /**
     * 获取模块树。
     * Get module tree.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @access public
     * @return array
     */
    public function getModuleTree($projectID, $browseType)
    {
        $modules    = $this->dao->select('id,name,parent,root')->from(TABLE_MODULE)->where('deleted')->eq('0')->andWhere('root')->eq($projectID)->andWhere('type')->eq('projectReport')->fetchAll('id');
        $project    = $this->loadModel('project')->fetchByID($projectID);
        $moduleTree = array();
        foreach($this->lang->weekly->categoryList as $key => $value)
        {
            if($key == 'milestone' && (!common::hasPriv('milestone', 'index') || in_array($project->model, array('scrum', 'kanban', 'agileplus')))) continue;
            $module = new stdclass();
            $module->id     = $key;
            $module->name   = $value;
            $module->parent = 0;
            $module->url    = helper::createLink('weekly', 'browse', "projectID={$projectID}&browseType=bymodule&param={$key}");

            $moduleTree[$key] = $module;
        }

        $canManageCategroy = common::hasPriv('weekly', 'manageCategroy');
        foreach($modules as $moduleID => $module)
        {
            $module->url = helper::createLink('weekly', 'browse', "projectID={$projectID}&browseType=bymodule&param={$moduleID}");
            if($canManageCategroy)
            {
                $module->actions['items'][] = array('icon' => 'edit',  'hint' => $this->lang->edit,   'url' => helper::createLink('weekly', 'editCategory', "moduleID={$moduleID}"), 'data-toggle' => 'modal', 'data-size' => 'sm');
                $module->actions['items'][] = array('icon' => 'trash', 'hint' => $this->lang->delete, 'url' => "javascript:confirmDeleteCategory('{$module->root}', '{$moduleID}')");
            }
            $moduleTree[$moduleID] = $module;
        }
        return $moduleTree;
    }

    /**
     * 添加报告分类。
     * Add report category.
     *
     * @param  object $moduleData
     * @access public
     * @return bool
     */
    public function addCategory($moduleData)
    {
        if(in_array($moduleData->name, $this->lang->weekly->categoryList))
        {
            dao::$errors['name'] = sprintf($this->lang->error->unique, $this->lang->weekly->categoryName, $moduleData->name);
            return false;
        }

        $this->lang->module = new stdclass();
        $this->lang->module->name = $this->lang->weekly->categoryName;
        $this->dao->insert(TABLE_MODULE)->data($moduleData)
            ->autoCheck()
            ->checkIF(!empty($moduleData->name), 'name', 'unique', "`type`='projectReport' and `root` = {$moduleData->root}")
            ->exec();
        if(dao::isError()) return false;

        $moduleID = $this->dao->lastInsertID();
        $this->dao->update(TABLE_MODULE)->set('path')->eq(",{$moduleID},")->where('id')->eq($moduleID)->exec();

        return !dao::isError();

    }

    /**
     * 更新报告分类。
     * Update report category.
     *
     * @param  int    $moduleID
     * @param  object $moduleData
     * @access public
     * @return bool
     */
    public function updateCategory($moduleID, $moduleData)
    {
        if(in_array($moduleData->name, $this->lang->weekly->categoryList))
        {
            dao::$errors['name'] = sprintf($this->lang->error->unique, $this->lang->weekly->categoryName, $moduleData->name);
            return false;
        }

        $this->lang->module = new stdclass();
        $this->lang->module->name = $this->lang->weekly->categoryName;
        $this->dao->update(TABLE_MODULE)->data($moduleData)
            ->autoCheck()
            ->checkIF(!empty($moduleData->name), 'name', 'unique', "`type`='projectReport' and `root` = {$moduleData->root} and `id` != {$moduleID}")
            ->where('id')->eq($moduleID)
            ->exec();

        return !dao::isError();
    }

    /**
     * 删除报告分类。
     * Delete report category.
     *
     * @param  int    $moduleID
     * @access public
     * @return bool
     */
    public function deleteCategory($moduleID)
    {
        $this->dao->update(TABLE_MODULE)->set('deleted')->eq('1')->where('path')->like("%,{$moduleID},%")->andWhere('type')->eq('projectReport')->exec();
        return !dao::isError();
    }

    /**
     * 获取模块的下拉菜单。
     * Get option menu.
     *
     * @param  int    $projectID
     * @param  string $mode      withMilestone
     * @access public
     * @return array
     */
    public function getModulePairs($projectID, $mode = '')
    {
        if(!$projectID) return array();

        $skipMilestone = true;
        if(strpos($mode, 'withMilestone') !== false)
        {
            $projectModel  = $this->dao->select('model')->from(TABLE_PROJECT)->where('id')->eq($projectID)->fetch('model');
            $skipMilestone = !common::hasPriv('milestone', 'index') || in_array($projectModel, array('scrum', 'kanban', 'agileplus'));
        }

        $modulePairs   = array();
        foreach($this->lang->weekly->categoryList as $key => $value)
        {
            if($key == 'milestone' && $skipMilestone) continue;
            $modulePairs[$key] = "/{$value}";
        }

        $modules = $this->dao->select('id,name')->from(TABLE_MODULE)->where('deleted')->eq('0')->andWhere('root')->eq($projectID)->andWhere('type')->eq('projectReport')->fetchPairs('id', 'name');
        foreach($modules as $key => $value) $modulePairs[$key] = "/{$value}";

        return $modulePairs;
    }
}
