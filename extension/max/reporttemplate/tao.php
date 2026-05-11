<?php
/**
 * The tao file of reporttemplate module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Yidong Wang <wangyidong@chandao.com>
 * @package     reporttemplate
 * @link        https://www.zentao.net
 */

class reporttemplateTao extends reporttemplateModel
{
    /**
     * 根据blockContent构造SQL条件。
     * Build SQL condition by blockContent.
     *
     * @param  string       $module
     * @param  object|array $blockContent
     * @access public
     * @return string
     */
    public function buildBlockCondition($module,$blockContent = array())
    {
        if(empty($blockContent)) return '';

        $condition        = array();
        $datepickerFields = zget(zget($this->config->reporttemplate->measuremenuConditions, $module, array()), 'datepicker', array());
        foreach($blockContent as $field => $value)
        {
            if($field == 'project') continue;

            if(is_array($value)) $value = array_filter($value);
            if(empty($value)) continue;

            if(in_array($field, $datepickerFields))
            {
                $begin = zget($value, 'begin', '');
                $end   = zget($value, 'end', '');
                if(!$begin || !$end) continue;

                $condition[] = "`{$field}` >= '" . $begin . "' AND `{$field}` <= '" . $end . "'";
            }
            else
            {
                $condition[] = "`{$field}`" . (is_array($value) ? helper::dbIN($value) : " = " . $this->dbh->quote($value));
            }
        }
        return implode(' AND ', $condition);
    }

    /**
     * 根据blockContent构造周报SQL条件。
     * Build weekly SQL condition by blockContent.
     *
     * @param  string $type
     * @param  object|array $blockContent
     * @access public
     * @return string
     */
    public function buildWeeklyCondition($type, $blockContent = array())
    {
        $dateList = zget($blockContent, 'date', array());
        $begin    = zget($dateList, 'begin', '');
        $end      = zget($dateList, 'end', '');

        list($module, $classKey, $chartKey) = explode('_', $type);

        $condition = '`isParent` = 0';
        switch($chartKey)
        {
            /*
             * 1. 没有选择日期范围，获取所有已完成、关闭原因是已完成的任务。
             * 2. 选择了日期范围，获取所有已完成、关闭原因是已完成的任务，且完成日期在开始日期和结束日期内。
             */
            case 'finished':
                $condition .= " AND (`status` = 'done' OR `closedReason` = 'done')";
                if($begin && $end) $condition .= " AND `finishedDate` >= '{$begin}' AND `finishedDate` <= '{$end}'";
                return $condition;

            /*
             * 1. 没有选择日期范围，获取所有未开始、进行中、已暂停的任务。
             * 2. 选择了日期范围，获取所有未开始、进行中、已暂停且截止日期在开始日期和结束日期内的任务。
             */
            case 'unfinished':
                $isZeroDate = empty($begin) || empty($end);
                $condition .= " AND (`status` IN ('wait', 'pause', 'doing'))";
                if($begin && $end) $condition .= " AND (`deadline` >= '{$begin}' AND `deadline` <= '{$end}')";
                return $condition;

            /*
             * 1. 没有选择日期范围，获取所有的任务。
             * 2. 选择了日期范围，获取所有预计开始或截止日期在开始日期和结束日期内或截止日期在开始日期和结束日期之外的任务
             */
            case 'workplan':
                if($begin && $end) $condition .= " AND ((`estStarted` >= '{$begin}' AND `estStarted` <= '{$end}') OR (`deadline` >= '{$begin}' AND `deadline` <= '{$end}') OR (`estStarted` < '{$begin}' AND `deadline` > '{$end}'))";
                return $condition;

            default:
                return $this->buildBlockCondition($module, $blockContent);
        }
    }

    /**
     * 根据条件获取需求。
     * Get stories by condition.
     *
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return string
     */
    public function getStoryForStat($projectID, $condition)
    {
        $storyIdList = $this->dao->select("story")->from(TABLE_PROJECTSTORY)->where('project')->eq($projectID)->fetchPairs('story', 'story');
        $storyList   = $this->dao->select("*")->from(TABLE_STORY)->where('deleted')->eq(0)
            ->andWhere('id')->in($storyIdList)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');

        $productIdList = array_unique(array_column($storyList, 'product'));
        $productList   = $this->loadModel('product')->getByIdList($productIdList);
        foreach($storyList as $story) $story->product = zget(zget($productList, $story->product, array()), 'name', $story->product);
        return $storyList;
    }

    /**
     * 获取story的echart选项。
     * Get echart options for story.
     *
     * @param  string $type
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return array
     */
    public function getStoryChartOptions($type, $projectID, $condition)
    {
        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $storyList = $this->getStoryForStat($projectID, $condition);
        if(empty($storyList) && $getOptionsConfig['chartType'] != 'waterpolo') return array();

        $this->loadModel('story');
        $statistics = array();
        if($getOptionsConfig['chartType'] == 'waterpolo')
        {
            $project    = $this->loadModel('project')->fetchByID($projectID);
            $statistics = $this->story->getMetricsCount($storyList, $project, array($chartKey));
        }
        elseif(in_array($getOptionsConfig['chartType'], array('line', 'bar', 'pie', 'sunburst')))
        {
            if($chartKey == 'sourceMap') $this->lang->story->sourceList[''] = $this->lang->null;
            $statistics = $this->story->getMetricsChart($storyList, array($chartKey));
        }

        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 获取execution的echart选项。
     * Get echart options for execution.
     *
     * @param  string $type
     * @param  int    $projectID
     * @access public
     * @return array
     */
    public function getExecutionChartOptions($type, $projectID)
    {
        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $executions = $this->loadModel('execution')->fetchExecutionList($projectID, 'all');
        if(empty($executions) && $getOptionsConfig['chartType'] != 'waterpolo') return array();

        $this->loadModel('project');
        $statistics = array();
        if($getOptionsConfig['chartType'] == 'waterpolo')
        {
            $statistics = $this->project->getMetricsCount($executions, array($chartKey));
        }
        elseif(in_array($getOptionsConfig['chartType'], array('line', 'bar', 'pie', 'sunburst')))
        {
            $statistics = $this->project->getMetricsChart($executions, array($chartKey));
        }
        elseif($getOptionsConfig['chartType'] == 'table')
        {
            $project    = $this->project->fetchByID($projectID);
            $statistics = $this->project->getMetricsTable($executions, $project, array($chartKey));
        }
        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 构建 doc block 的echart选项。
     * Build echart options for doc block.
     *
     * @param  mixed   $settings
     * @param  array   $optionsConfig
     * @access public
     * @return array
     */
    public function buildBlockOptions($settings, $optionsConfig)
    {
        $chartType = $optionsConfig['chartType'];
        if($chartType == 'table') return array('options' => $settings, 'chartType' => $chartType);

        if(is_array($settings) && empty($settings[''])) unset($settings['']);
        if(is_numeric($settings)) $settings = (string)$settings;

        $method  = $optionsConfig['method'];
        $options = $this->loadModel('report')->{$method}($settings);
        return array('options' => $options, 'chartType' => $chartType);
    }

    /**
     * 获取Bug的echart选项。
     * Get echart options for bug.
     *
     * @param  string $type
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return array
     */
    public function getBugChartOptions($type, $projectID, $condition)
    {
        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $bugs = $this->getBugForStat($projectID, $condition, $chartKey == 'productMap');
        if(empty($bugs) && $getOptionsConfig['chartType'] != 'waterpolo') return array();

        $project = $this->loadModel('project')->fetchByID($projectID);
        if(!$project) return array();

        $this->loadModel('execution');
        if($getOptionsConfig['chartType'] == 'waterpolo')
        {
            $statistics = $this->execution->getBugMetricsCount($bugs, $project, array($chartKey));
        }
        elseif(in_array($getOptionsConfig['chartType'], array('line', 'bar', 'pie', 'sunburst')))
        {
            $statistics = $this->execution->getBugMetricsChart($bugs, array($chartKey), $project, 'project');
            if(in_array($chartKey, array('userCreatedBugs', 'userResolvedBugs')))
            {
                $items = array();
                foreach($statistics->$chartKey as $value) $items[] = array('name' => $value['name'], 'count' => $value['value']);

                $statistics->$chartKey = $items;
            }
        }
        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 根据条件获取Bug。
     * Get bugs by condition.
     *
     * @param  int    $projectID
     * @param  string $condition
     * @param  bool   $hasModule
     * @access public
     * @return array
     */
    public function getBugForStat($projectID, $condition, $hasModule = false)
    {
        $bugs = $this->dao->select('*')->from(TABLE_BUG)
            ->where('deleted')->eq(0)
            ->andWhere('project')->eq($projectID)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');

        if($hasModule)
        {
            $moduleList = $this->loadModel('tree')->getAllModulePairs('bug');
            $products   = $this->loadModel('product')->getProducts($projectID);
            foreach($bugs as $bug)
            {
                if(isset($products[$bug->product])) $bug->product = $products[$bug->product]->name;

                $bug->secondModule = '';
                if($bug->module)
                {
                    $moduleName  = zget($moduleList, $bug->module, '/');
                    $modules     = explode('/', trim($moduleName, '/'));
                    $bug->module = $modules[0];
                    if(isset($modules[1])) $bug->secondModule = $modules[1];
                }
            }
        }
        return $bugs;
    }

    /**
     * 获取任务的echart选项。
     * Get echart options for tasks.
     *
     * @param  string $type
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return array
     */
    public function getTaskChartOptions($type, $projectID, $condition)
    {
        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $this->loadModel('task');
        $taskList = $this->dao->select('*')->from(TABLE_TASK)->where('project')->eq($projectID)
            ->andWhere('deleted')->eq(0)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');
        if(empty($taskList) && $getOptionsConfig['chartType'] != 'waterpolo') return array();

        $taskTeam = $this->task->getTeamMembersByIdList(array_keys($taskList));
        foreach($taskList as $task) $task->team = isset($taskTeam[$task->id]) ? $taskTeam[$task->id] : array();

        $project  = $this->loadModel('project')->fetchByID($projectID);
        $taskList = $this->task->processTasks($taskList);
        $taskList = $this->task->processDateLimitForTasks($taskList, $project, 'project');

        unset($this->lang->task->statusList[''], $this->lang->task->typeList['']);

        $statistics = array();
        if($getOptionsConfig['chartType'] == 'waterpolo')
        {
            $statistics = $this->task->getMetricsCount($taskList, array($chartKey));
        }
        elseif($getOptionsConfig['chartType'] == 'table')
        {
            $statistics = isset($this->config->reporttemplate->weeklyChart[$type]) ? $this->getWeeklyTable($taskList, array($chartKey)) : $this->task->getMetricsTable($taskList, array($chartKey), $project, 'project');
        }
        else
        {
            $statistics = $this->task->getMetricsChart($taskList, array($chartKey), $projectID, 'project');

            $fieldMap = array();
            if(in_array($chartKey, array('assignMap', 'ownerMap', 'moduleMap', 'userEfforts', 'dailyNum')))
            {
                $nameField = 'name';
                if($chartKey == 'moduleMap') $nameField = 'module';
                if($chartKey == 'dailyNum')  $nameField = 'date';
                if(in_array($chartKey, array('assignMap', 'ownerMap'))) $nameField = 'user';
                foreach($statistics->{$chartKey} as $value)
                {
                    $nameValue = zget($value, $nameField, '');
                    if(empty($nameValue) && in_array($nameField, array('module', 'user'))) $nameValue = $this->lang->null;

                    $fieldMap[] = array('name' => $nameValue, 'count' => $value['value']);
                }
            }
            if($fieldMap) $statistics->{$chartKey} = $fieldMap;
        }

        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 获取图表的提示信息。
     * Get chart tips.
     *
     * @param  string $module
     * @param  string $chartKey
     * @param  string $name
     * @access public
     * @return string
     */
    public function getChartTips($module, $chartKey, $name = '')
    {
        $loadModule = $module;
        if($module == 'bug')       $loadModule = 'execution';
        if($module == 'execution') $loadModule = 'project';

        $tips = '';
        if($loadModule)
        {
            $this->loadModel($loadModule);
            $tips = (string)zget(zget(zget($this->lang->{$loadModule}, 'report', array()), 'tips', array()), $chartKey, '');
        }
        if($module == 'execution')
        {
            $tipVar = $chartKey == 'doingSummary' ? 'doingSummaryTip' : 'closedSummaryTip';
            $tips   = in_array($chartKey, array('doingSummary', 'closedSummary')) ? $this->lang->reporttemplate->{$tipVar} : zget($this->lang->project->reportSettings->tips, $chartKey, '');
            return str_replace('%s', $name, $tips);
        }
        elseif($module == 'task')
        {
            if($chartKey == 'doneRate') return sprintf($tips, zget($this->lang->task->statusList, 'done'));
            if($chartKey == 'devRate')  return sprintf($this->lang->reporttemplate->devRateTip, zget($this->lang->task->typeList, 'devel'), zget($this->lang->task->statusList, 'done'));
            if($chartKey == 'testRate') return sprintf($this->lang->reporttemplate->testRateTip, zget($this->lang->task->typeList, 'test'),  zget($this->lang->task->statusList, 'done'));
        }
        elseif($module == 'project')
        {
            if($chartKey == 'summary')
            {
                $this->app->loadLang('weekly');
                return $this->lang->weekly->reportHelpNotice;
            }
        }

        return $tips;
    }

    /**
     * 获取用例的echart选项。
     * Get echart options for case.
     *
     * @param  string $type
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return array
     */
    public function getCaseChartOptions($type, $projectID, $condition)
    {
        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $cases = $this->getCaseForStat($projectID, $condition);
        if(empty($cases) && $getOptionsConfig['chartType'] != 'waterpolo') return array();

        $project = $this->loadModel('project')->fetchByID($projectID);
        if(!$project) return array();

        $this->loadModel('testcase');
        if($getOptionsConfig['chartType'] == 'waterpolo')
        {
            $statistics = $this->testcase->getMetricsCount($cases, $project);
        }
        elseif(in_array($getOptionsConfig['chartType'], array('line', 'bar', 'pie', 'sunburst')))
        {
            $statistics = $this->testcase->getMetricsChart($cases, $project, array($chartKey));
            if(in_array($chartKey, array('userCreatedCases', 'userExecutedCases')))
            {
                $items = array();
                foreach($statistics->$chartKey as $value) $items[] = array('name' => $value['name'], 'count' => $value['value']);

                $statistics->$chartKey = $items;
            }
        }
        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 根据条件获取用例。
     * Get cases by condition.
     *
     * @param  int    $projectID
     * @param  string $condition
     * @access public
     * @return array
     */
    public function getCaseForStat($projectID, $condition = '')
    {
        $caseIdQuery = $this->dao->select('`case`')->from(TABLE_PROJECTCASE)->where('project')->eq($projectID)->get();
        return $this->dao->select('*')->from(TABLE_CASE)
            ->where('deleted')->eq(0)
            ->andWhere('id')->subIn($caseIdQuery)
            ->beginIF(!empty($condition))->andWhere($condition)->fi()
            ->fetchAll('id');
    }

    /**
     * 根据项目ID获取echart选项。
     * Get echart options by project id.
     *
     * @param  string $type
     * @param  int    $projectID
     * @param  string $end
     * @access public
     * @return array
     */
    public function getProjectChartOptions($type, $projectID, $end = '')
    {
        if(empty($end)) $end = date('Y-m-d');

        list($module, $category, $chartKey) = explode('_', $type);
        $getOptionsConfig = $this->config->reporttemplate->getChartOptions[$module][$chartKey];

        $statistics = new stdclass();
        if($chartKey == 'summary') $statistics->$chartKey = $this->loadModel('weekly')->buildSummaryTable($projectID, $end);
        if($chartKey == 'workload') $statistics->$chartKey = $this->loadModel('weekly')->buildWorkloadTable($projectID);
        return $this->buildBlockOptions(zget($statistics, $chartKey, array()), $getOptionsConfig);
    }

    /**
     * 根据传入的统计项，获取表格数据。
     * Get table data by statistics.
     *
     * @param  array  $taskList
     * @param  array  $items
     * @access public
     * @return object
     */
    public function getWeeklyTable($taskList, $items)
    {
        $statistics = new stdclass();
        if(in_array('finished', $items)) $statistics->finished = $this->buildWeeklyTable($taskList, 'finished');
        if(in_array('unfinished', $items)) $statistics->unfinished = $this->buildWeeklyTable($taskList, 'unfinished');
        if(in_array('workplan', $items)) $statistics->workplan = $this->buildWeeklyTable($taskList, 'workplan');
        return $statistics;
    }

    /**
     * 构建周报表格数据结构。
     * Build weekly table data.
     *
     * @param  array  $taskList
     * @param  string $type
     * @access public
     * @return object
     */
    public function buildWeeklyTable($taskList, $type)
    {
        $tableData = new stdclass();
        $tableData->dataset = array();
        $tableData->rowspan = array();
        $tableData->headers = array($this->config->reporttemplate->weeklyTableHeader[$type]);

        $users = $this->loadModel('user')->getPairs('noletter');
        foreach($taskList as $task)
        {
            $rowData = array();
            foreach($this->config->reporttemplate->weeklyTableHeader[$type] as $header)
            {
                if(empty($header['field'])) continue;

                $field = $header['field'];
                $value = zget($task, $field, '');
                if($field == 'name') $value = array('className' => 'max-w-300px clip', 'text' => html::a(helper::createLink('task', 'view', "taskID=$task->id"), $value, '', "data-toggle='modal' data-size='lg'"));
                if($field == 'progress') $value .='%';
                if(in_array($field, array('realStarted'))) $value = !helper::isZeroDate($task->realStarted) ? substr($value, 0, 11) : '';
                if(in_array($field, array('finishedBy', 'assignedTo'))) $value = zget($users, $value);

                $rowData[] = $value;
            }
            $tableData->dataset[] = $rowData;
        }
        if(in_array($type, array('finished', 'unfinished', 'workplan'))) $tableData->dataset[] = array(array('text' => sprintf($this->lang->reporttemplate->taskTotalCount, count($taskList)), 'colspan' => count($rowData), 'className' => 'text-right'));
        return $tableData;
    }

    /**
     * 替换由模板创建报告时的占位符。
     * Replace project user related placeholders with actual values.
     *
     * @param object $project
     * @param string $teams
     * @param string $stakeholders
     * @param string $users
     * @access public
     * @return string
     */
    public function replaceProjectUsers($project, $teams, $stakeholders, $users)
    {
        $users = str_replace(array(',PROJECTPM,', ',PROJECTTEAM,', ',PROJECTSTAKEHOLDER,', ',PROJECTWHITELIST,'), array(",{$project->PM},", ",{$teams},", ",{$stakeholders},", ",{$project->whitelist},"), ",{$users},");
        return implode(',', array_filter(array_unique(explode(',', $users))));
    }
}
