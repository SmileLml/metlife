<?php
class reportTask extends taskModel
{
    /**
     * 根据传入的统计项，获取统计数。
     * Get the metrics count by items.
     *
     * @param  array   $taskList
     * @param  array   $items
     * @access public
     * @return object
     */
    public function getMetricsCount($taskList, $items)
    {
        $metrics = array();
        $metrics['taskNum']        = array('code' => 'count_of_task',                             'scope' => 'system',    'purpose' => 'scale');
        $metrics['doneNum']        = array('code' => 'count_of_finished_task',                    'scope' => 'system',    'purpose' => 'scale');
        $metrics['consumed']       = array('code' => 'consume_of_task_in_execution',              'scope' => 'execution', 'purpose' => 'hour');
        $metrics['left']           = array('code' => 'left_of_task_in_execution',                 'scope' => 'execution', 'purpose' => 'hour');
        $metrics['doneRate']       = array('code' => 'rate_of_finished_task',                     'scope' => 'task',      'purpose' => 'rate');
        $metrics['taskRate']       = array('code' => 'rate_of_hour_process_task',                 'scope' => 'task',      'purpose' => 'rate');
        $metrics['devRate']        = array('code' => 'rate_of_devel_finished_task',               'scope' => 'task',      'purpose' => 'rate');
        $metrics['testRate']       = array('code' => 'rate_of_test_finished_task',                'scope' => 'task',      'purpose' => 'rate');
        $metrics['bugTaskNum']     = array('code' => 'count_of_frombug_task_in_execution',        'scope' => 'execution', 'purpose' => 'scale');
        $metrics['bugConsume']     = array('code' => 'consume_of_frombug_task_in_execution',      'scope' => 'execution', 'purpose' => 'hour');
        $metrics['bugRate']        = array('code' => 'rate_of_frombug_task_in_execution',         'scope' => 'execution', 'purpose' => 'rate');
        $metrics['bugConsumeRate'] = array('code' => 'consume_rate_of_frombug_task_in_execution', 'scope' => 'execution', 'purpose' => 'rate');

        $useMetrics = array();
        foreach($items as $item)
        {
            if(isset($metrics[$item])) $useMetrics[] = (object)$metrics[$item];
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $taskList);

        $statistics = new stdclass();
        foreach($items as $type)
        {
            $statistics->{$type} = 0;
            $code = zget(zget($metrics, $type, array()), 'code', '');
            if($code && isset($results[$code][0]))
            {
                $statistics->{$type} = $results[$code][0]['value'];
                if($this->app->tab == 'project' && in_array($type, array('consumed', 'left', 'bugRate', 'bugConsumeRate'))) $statistics->{$type} = array_sum(array_column($results[$code], 'value'));
            }
        }

        return $statistics;
    }

    /**
     * 根据传入的统计项，获取表格数据。
     * Get the metrics table by items.
     *
     * @param  array   $taskList
     * @param  array   $items
     * @param  object  $data
     * @param  string  $type       execution|project
     * @access public
     * @return object
     */
    public function getMetricsTable($taskList, $items, $data = null, $type = 'execution')
    {
        $statistics = new stdclass();

        $metrics = array();
        $metrics['typeHour']   = array('code' => 'rate_of_hour_process_task_in_type', 'scope' => 'task', 'purpose' => 'rate');
        $metrics['statusData'] = array('code' => 'count_of_task_in_type_status',      'scope' => 'task', 'purpose' => 'scale');

        $useMetrics = array();
        foreach($items as $item)
        {
            if(isset($metrics[$item])) $useMetrics[$item] = (object)$metrics[$item];
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData(array_values($useMetrics), $taskList);

        if(in_array('typeHour',   $items)) $statistics->typeHour   = $this->buildTypeHourTable($results);
        if(in_array('statusData', $items)) $statistics->statusData = $this->buildStatusDataTable($results);

        if(empty($data)) return $statistics;
        if(!in_array('teamEfforts', $items) && !in_array('workSummary', $items) && !in_array('workAssignSummary', $items)) $statistics;

        $effortItems = array('userPairs');
        if(in_array('teamEfforts', $items)) $effortItems[] = 'teamEfforts';

        $effortMetrics = $this->getEffortMetrics($taskList, $effortItems, $data->id, $type);
        if(in_array('teamEfforts', $items))
        {
            $headers = array(array(
                array('field' => 'name',     'name' => 'name',     'label' => $this->lang->task->report->member),
                array('field' => 'effort',   'name' => 'effort',   'label' => $this->lang->task->report->effort),
                array('field' => 'consumed', 'name' => 'consumed', 'label' => $this->lang->task->report->consumedHour),
                array('field' => 'rate',     'name' => 'rate',     'label' => $this->lang->task->report->consumedRate),
            ));
            $statistics->teamEfforts = $this->buildTableData($headers, $effortMetrics->teamEfforts);
        }
        if(in_array('workAssignSummary', $items)) $statistics->workAssignSummary = $this->buildTaskSummaryTable($taskList, $effortMetrics->userPairs, 'workAssignSummary', $type, $data);
        if(in_array('workSummary',       $items)) $statistics->workSummary       = $this->buildTaskSummaryTable($taskList, $effortMetrics->userPairs, 'workSummary', $type, $data);
        return $statistics;
    }

    /**
     * 根据传入的统计项，获取图表数据。
     * Get the metrics chart by items.
     *
     * @param  array   $taskList
     * @param  array   $items
     * @param  int     $objectID
     * @param  string  $type        execution|project
     * @access public
     * @return object
     */
    public function getMetricsChart($taskList, $items, $objectID = 0, $type = 'execution')
    {
        $users      = $this->loadModel('user')->getPairs('noletter');
        $moduleList = $this->loadModel('tree')->getAllModulePairs('task');
        foreach($taskList as $task)
        {
            $task->projectStatus = $task->executionStatus = $task->teamStatus = 'doing';
            $task->finishedBy    = zget($users, $task->finishedBy);
            $task->assignedTo    = zget($users, $task->assignedTo);
            $task->account       = $task->assignedTo;
            if(!$task->account && !empty($task->team[0]->account)) $task->account = zget($users, $task->team[0]->account);
            if($task->module)
            {
                $moduleName = zget($moduleList, $task->module, '/');
                if($moduleName != '/') $moduleName = explode('/', trim($moduleName, '/'))[0];
                $task->module = $moduleName;
            }
        }

        $metrics = array();
        $metrics['assignMap']  = array('code' => 'count_of_assigned_task',            'scope' => 'task', 'purpose' => 'scale');
        $metrics['ownerMap']   = array('code' => 'count_of_finished_task_in_user',    'scope' => 'user', 'purpose' => 'scale');
        $metrics['moduleMap']  = array('code' => 'count_of_task_in_module',           'scope' => 'task', 'purpose' => 'scale');
        $metrics['statusMap']  = array('code' => 'count_of_task_in_status',           'scope' => 'task', 'purpose' => 'scale');
        $metrics['typeMap']    = array('code' => 'count_of_task_in_type',             'scope' => 'task', 'purpose' => 'scale');
        $metrics['priMap']     = array('code' => 'count_of_task_in_pri',              'scope' => 'task', 'purpose' => 'scale');
        $metrics['reasonMap']  = array('code' => 'count_of_task_in_reason',           'scope' => 'task', 'purpose' => 'scale');
        $metrics['dailyNum']   = array('code' => 'count_of_delayed_finished_task',    'scope' => 'task', 'purpose' => 'scale');

        $useMetrics = array();
        foreach($items as $item)
        {
            if(isset($metrics[$item])) $useMetrics[$item] = (object)$metrics[$item];
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData(array_values($useMetrics), $taskList);

        $statistics = new stdclass();
        if(in_array('assignMap', $items)) $statistics->assignMap = isset($results['count_of_assigned_task'])         ? $results['count_of_assigned_task']         : array();
        if(in_array('ownerMap',  $items)) $statistics->ownerMap  = isset($results['count_of_finished_task_in_user']) ? $results['count_of_finished_task_in_user'] : array();
        if(in_array('moduleMap', $items)) $statistics->moduleMap = isset($results['count_of_task_in_module'])        ? $results['count_of_task_in_module']        : array();
        if(in_array('dailyNum',  $items)) $statistics->dailyNum  = isset($results['count_of_delayed_finished_task']) ? $results['count_of_delayed_finished_task'] : array();

        $chars = array('"', "'", '\\');
        foreach($useMetrics as $mapName => $metricConfig)
        {
            if(strpos($mapName, 'Map') === false) continue;
            if(isset($statistics->{$mapName})) continue;

            $field        = str_replace('Map', '', $mapName);
            $fieldMetrics = zget($results, $metricConfig->code, array());
            $fieldList    = zget($this->lang->task, $field . 'List', array());
            $chartData = array();
            foreach($fieldList as $key => $name) $chartData[$key] = array('count' => 0, 'name' => str_replace($chars, '', $name));
            foreach($fieldMetrics as $metric)
            {
                $key = $metric[$field];
                if(isset($chartData[$key])) $chartData[$key]['count'] = $metric['value'];
            }

            $statistics->$mapName = $chartData;
        }

        $effortStatistics = $this->getEffortMetrics($taskList, $items, $objectID, $type);
        foreach($effortStatistics as $key => $value) $statistics->$key = $value;

        return $statistics;
    }

    /**
     * 根据传入的统计项，获取日志统计数据。
     * Get the effort metrics by items.
     *
     * @param  array   $taskList
     * @param  array   $items
     * @param  int     $objectID
     * @param  string  $type        execution|project
     * @access public
     * @return object
     */
    public function getEffortMetrics($taskList, $items, $objectID = 0, $type = 'execution')
    {
        $hasTeamEfforts = in_array('teamEfforts', $items);
        $hasUserEfforts = in_array('userEfforts', $items);
        $hasUserPairs   = in_array('userPairs', $items);

        $statistics = new stdclass();
        if(empty($objectID)) return $statistics;
        if(!$hasTeamEfforts && !$hasUserEfforts && !$hasUserPairs) return $statistics;

        $efforts = !$hasUserEfforts && !$hasTeamEfforts ? array() : $this->getTaskEfforts(array_keys($taskList));
        $members = $this->loadModel($type)->getTeamMembers($objectID);
        foreach($efforts as $taskID => $effort)
        {
            if(!isset($members[$effort->account])) unset($efforts[$taskID]);
        }

        if($hasUserPairs) $statistics->userPairs = array();
        foreach($members as $member)
        {
            if($hasUserEfforts || $hasTeamEfforts)
            {
                $effort = new stdclass();
                $effort->consumed   = 0;
                $effort->left       = 0;
                $effort->totalHours = $member->totalHours;
                $effort->execution  = $objectID;
                $effort->account    = $member->account;
                $efforts[] = $effort;
            }

            if($hasUserPairs) $statistics->userPairs[$member->account] = $member->realname;
        }

        if($hasUserEfforts || $hasTeamEfforts)
        {
            $metrics = array((object)array('code' => 'consume_of_task_in_user', 'scope' => 'user', 'purpose' => 'scale'));
            $statistics->userEfforts = zget($this->loadModel('metric')->getResultByCodeFromData($metrics, $efforts), 'consume_of_task_in_user', array());
        }
        if(!isset($statistics->userEfforts)) return $statistics;

        $sortFields = array();
        if($hasTeamEfforts) $statistics->teamEfforts = array();
        foreach($statistics->userEfforts as $index => $userEffort)
        {
            $statistics->userEfforts[$index]['name'] = isset($members[$userEffort['user']]) ? $members[$userEffort['user']]->realname : $userEffort['user'];

            if(!isset($statistics->teamEfforts)) continue;
            $estimate = (float)zget(zget($members, $userEffort['user'], array()), 'totalHours', 0);
            $rate     = ($estimate != 0 && $estimate != 0.0) ? round(($userEffort['value'] / $estimate) * 100, 2) . '%' : '-';
            $statistics->teamEfforts[] = array($statistics->userEfforts[$index]['name'], $estimate, $userEffort['value'], $rate);
            $sortFields[] = $rate;
        }
        if(isset($statistics->teamEfforts)) array_multisort($sortFields, SORT_DESC, SORT_NUMERIC, $statistics->teamEfforts);

        return $statistics;
    }

    /**
     * 构建 statusData 表格数据。
     * Build the statusData table data.
     *
     * @param  array   $results
     * @access public
     * @return object
     */
    public function buildStatusDataTable($results)
    {
        $chars      = array('"', "'", '\\');
        $statusData = zget($results, 'count_of_task_in_type_status', array());
        $statusMap  = array();
        foreach($this->lang->task->typeList as $type => $typeName)
        {
            $row = array(str_replace($chars, '', $typeName));
            foreach(array_keys($this->lang->task->statusList) as $status) $row[] = zget(zget($statusData, $type, array()), $status, 0);
            $statusMap[] = $row;
        }

        $headers = array(array(
            array('field' => 'type',   'label' => $this->lang->task->report->taskType, 'name' => 'type',   'isGroup' => true,  'isSlice' => false, 'rowspan' => 2),
            array('field' => 'status', 'label' => $this->lang->task->report->taskNum,  'name' => 'status', 'isGroup' => false, 'isSlice' => true,  'colspan' => count($this->lang->task->statusList)),
        ));
        foreach($this->lang->task->statusList as $status => $statusName) $headers[1][] = array('field' => $status, 'label' => $statusName, 'name' => $status, 'isGroup' => true, 'isSlice' => false, 'rowspan' => 1);

        return $this->buildTableData($headers, $statusMap);
    }

    /**
     * 构建 typeHour 表格数据。
     * Build the typeHour table data.
     *
     * @param  array   $results
     * @access public
     * @return object
     */
    public function buildTypeHourTable($results)
    {
        $chars    = array('"', "'", '\\');
        $typeHour = zget($results, 'rate_of_hour_process_task_in_type', array());
        $typeMap  = array();
        foreach($this->lang->task->typeList as $type => $typeName)
        {
            $typeName = str_replace($chars, '', $typeName);
            $consumed = isset($typeHour[$type]['consumed']) ? round($typeHour[$type]['consumed'], 2)         : 0;
            $left     = isset($typeHour[$type]['left'])     ? round($typeHour[$type]['left'], 2)             : 0;
            $rate     = isset($typeHour[$type]['rate'])     ? round($typeHour[$type]['rate'] * 100, 2) . '%' : '0%';

            if(!$type && !$consumed && !$left) continue;
            $typeMap[] = array($typeName, $consumed, $left, $rate);
        }

        $headers = array(array(
            array('field' => 'name',     'label' => $this->lang->task->report->taskType, 'name' => 'name'),
            array('field' => 'consumed', 'label' => $this->lang->task->report->taskCost, 'name' => 'consumed'),
            array('field' => 'left',     'label' => $this->lang->task->report->leftTime, 'name' => 'left'),
            array('field' => 'rate',     'label' => $this->lang->task->report->progress, 'name' => 'rate', 'helpIcon' => 'HelpCircleOutline', 'helpIconSize' => 20, 'helpIconColor' => '#52525B', 'helpPosition' => 'end', 'hint' => $this->lang->task->report->tips->progress),
        ));

        return $this->buildTableData($headers, $typeMap);
    }

    /**
     * 获取基本统计数据。
     * Get basic metrics.
     *
     * @param  array  $taskList
     * @access public
     * @return object
     */
    public function getBasicMetrics($taskList)
    {
        $countItems = array('taskNum', 'doneNum', 'consumed', 'left', 'doneRate', 'taskRate');
        $chartItems = array('assignMap', 'ownerMap', 'moduleMap', 'statusMap', 'typeMap', 'priMap', 'reasonMap');
        $metricsCount = $this->getMetricsCount($taskList, $countItems);
        $metricsChart = $this->getMetricsChart($taskList, $chartItems);

        $statistics = new stdclass();
        foreach($countItems as $item) $statistics->{$item} = $metricsCount->{$item};
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};
        return $statistics;
    }

    /**
     * 构建图表配置。
     * Build chart config.
     *
     * @param  array  $taskList
     * @access public
     * @return array
     */
    public function buildBasicChartConfig($taskList)
    {
        $this->loadModel('report');
        $metrics = $this->getBasicMetrics($taskList);

        $settings = array();
        $xAxis    = $this->config->report->reportChart->xAxis;
        $yAxis    = 100;
        foreach(array('taskNum', 'doneNum', 'consumed', 'left') as $index => $field) $settings = array_merge($settings, $this->report->buildTextChartConfig($metrics->$field, $this->lang->task->report->$field, $xAxis, $yAxis, $index));

        $xAxis  = 0;
        $yAxis += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 8;
        foreach(array('doneRate', 'taskRate') as $index => $field) $settings = array_merge($settings, $this->report->buildWaterChartConfig($this->lang->task->report->$field, $metrics->$field, $xAxis, $yAxis, $index, $this->lang->task->report->tips->$field));

        $yAxis   += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 9;
        $settings = array_merge($settings, $this->report->buildBarChartConfig($this->lang->task->report->statusDistribution, $metrics->statusMap, $yAxis));

        $xAxis  = $this->config->report->reportChart->xAxis;
        $yAxis += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 6;
        foreach(array('assign', 'owner', 'module', 'type', 'pri', 'reason') as $index => $field) $settings = array_merge($settings, $this->report->buildPieChartConfig($this->lang->task->report->{$field . 'Distribution'}, $metrics->{$field . 'Map'}, $xAxis, $yAxis, $index));
        return $settings;
    }

    /**
     * 任务执行日期限制处理。
     * Process date limit for tasks.
     *
     * @param  array  $taskList
     * @param  object $data
     * @param  string $type
     * @access public
     * @return array
     */
    public function processDateLimitForTasks($taskList, $data, $type)
    {
        $startDate = date('Y-m-d', strtotime('-13 days'));
        $endDate   = date('Y-m-d');
        if($type == 'execution')
        {
            $startDate = helper::isZeroDate($data->realBegan) ? $data->begin  : $data->realBegan;
            $endDate   = helper::isZeroDate($data->realEnd)   ? date('Y-m-d') : $data->realEnd;
        }

        foreach($taskList as $task)
        {
            $task->executionStartDate = $startDate;
            $task->executionEndDate   = $endDate;
            $task->finishedDate       = helper::isZeroDate($task->finishedDate) ? '' : substr($task->finishedDate, 0, 10);
        }
        return $taskList;
    }

    /**
     * 获取精度分析数据。
     * Get precision analysis data.
     *
     * @param  array  $taskList
     * @param  object $data     项目|执行
     * @param  string $type
     * @access public
     * @return object
     */
    public function getProgressMetrics($taskList, $data, $type = 'execution')
    {
        $this->lang->task->statusList[''] = $this->lang->null;
        $this->lang->task->typeList['']   = $this->lang->null;

        $taskList = $this->processDateLimitForTasks($taskList, $data, $type);

        $countItems = array('doneRate', 'devRate', 'testRate');
        $chartItems = array('dailyNum');
        $tableItems = array('typeHour', 'statusData');
        $metricsCount = $this->getMetricsCount($taskList, $countItems);
        $metricsChart = $this->getMetricsChart($taskList, $chartItems);
        $metricsTable = $this->getMetricsTable($taskList, $tableItems);

        $statistics = new stdclass();
        foreach($countItems as $item) $statistics->{$item} = $metricsCount->{$item};
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};
        foreach($tableItems as $item) $statistics->{$item} = $metricsTable->{$item};
        return $statistics;
    }

    /**
     * 构建进度分析图表配置。
     * Build process chart config.
     *
     * @param  array  $taskList
     * @param  object $data     项目|执行
     * @param  string $type
     * @access public
     * @return array
     */
    public function buildProgressChartConfig($taskList, $data, $type = 'execution')
    {
        $this->loadModel('report');
        $metrics  = $this->getProgressMetrics($taskList, $data, $type);
        $xAxis    = 0;
        $yAxis    = 150;
        $settings = array();
        foreach(array('doneRate', 'devRate', 'testRate') as $index => $field) $settings = array_merge($settings, $this->report->buildWaterChartConfig($this->lang->task->report->$field, $metrics->$field, $xAxis, $yAxis, $index, $this->lang->task->report->tips->$field, 3));

        $xAxis   = $this->config->report->reportChart->xAxis;
        $yAxis  += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 7;
        $settings = array_merge($settings, $this->report->buildTableChartConfig($this->lang->task->report->typeMap, zget($metrics->typeHour, 'headers', array()), zget($metrics->typeHour, 'dataset', array()), $yAxis, 4));

        $yAxis  += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 9;
        $settings = array_merge($settings, $this->report->buildTableChartConfig($this->lang->task->report->statusMap, zget($metrics->statusData, 'headers', array()), zget($metrics->statusData, 'dataset', array()), $yAxis, count($this->lang->task->statusList) + 1));

        $yAxis     += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 10 + 10;
        $dailyTitle = $this->app->tab == 'project' ? $this->lang->task->report->projectDailyNum : $this->lang->task->report->dailyNum;
        $settings   = array_merge($settings, $this->report->buildBarChartConfig($dailyTitle, $metrics->dailyNum, $yAxis));
        return $settings;
    }

    /**
     * 获取资源分析数据。
     * Get resource analysis data.
     *
     * @param  array  $taskList
     * @param  object $data     项目|执行
     * @param  string $type
     * @access public
     * @return object
     */
    public function getResourceMetrics($taskList, $data, $type = 'execution')
    {
        $countItems = array('taskNum', 'consumed', 'bugTaskNum', 'bugConsume', 'bugRate', 'bugConsumeRate');
        $chartItems = array('userPairs', 'userEfforts');
        $tableItems = array('workAssignSummary', 'workSummary', 'teamEfforts');
        $metricsCount = $this->getMetricsCount($taskList, $countItems);
        $metricsTable = $this->getMetricsTable($taskList, $tableItems, $data, $type);
        $metricsChart = $this->getMetricsChart($taskList, $chartItems, $data->id, $type);

        $statistics = new stdclass();
        foreach($countItems as $item) $statistics->{$item} = $metricsCount->{$item};
        foreach($tableItems as $item) $statistics->{$item} = $metricsTable->{$item};
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};
        return $statistics;
    }

    /**
     * 构建资源分析图表配置。
     * Build resource chart config.
     *
     * @param  array  $taskList
     * @param  object $data     项目|执行
     * @param  string $type
     * @access public
     * @return array
     */
    public function buildResourceChartConfig($taskList, $data, $type = 'execution')
    {
        $this->loadModel('report');
        $metrics  = $this->getResourceMetrics($taskList, $data, $type);
        $settings = array();
        $xAxis    = $this->config->report->reportChart->xAxis;
        $yAxis    = 100;
        if($this->config->vision == 'lite')
        {
            foreach(array('taskNum', 'consumed') as $index => $field) $settings = array_merge($settings, $this->report->buildTextChartConfig($metrics->$field, $this->lang->task->report->$field, $xAxis, $yAxis, $index, $this->config->report->reportChart->oneHalf + 20));

            $xAxis  = 0;
            $yAxis += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 5;
        }
        else
        {
            foreach(array('taskNum', 'consumed', 'bugTaskNum', 'bugConsume') as $index => $field) $settings = array_merge($settings, $this->report->buildTextChartConfig($metrics->$field, $this->lang->task->report->$field, $xAxis, $yAxis, $index));

            $xAxis  = 0;
            $yAxis += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 8;
            foreach(array('bugRate', 'bugConsumeRate') as $index => $field) $settings = array_merge($settings, $this->report->buildWaterChartConfig($this->lang->task->report->$field, $metrics->$field, $xAxis, $yAxis, $index, $this->lang->task->report->tips->$field));
            $yAxis += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 9;
        }

        $settings = array_merge($settings, $this->report->buildBarChartConfig($this->lang->task->report->userEfforts, $metrics->userEfforts, $yAxis, 'cluBarY'));

        $yAxis   += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 4;
        $settings = array_merge($settings, $this->report->buildTableChartConfig($this->lang->task->report->teamEfforts, zget($metrics->teamEfforts, 'headers', array()), zget($metrics->teamEfforts, 'dataset', array()), $yAxis, 4));

        $lineNum = $this->app->tab == 'project' ? 7 : 0;
        foreach(array('workAssignSummary', 'workSummary') as $type)
        {
            $yAxis   += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 9;
            $tips     = $type == 'workSummary' ? $this->lang->task->report->tips->notFinished : $this->lang->task->report->tips->assigned;
            $settings = array_merge($settings, $this->report->buildTableChartConfig($this->lang->pivot->{$type}, $metrics->{$type}->headers, $metrics->{$type}->dataset, $yAxis, $lineNum, $metrics->{$type}->rowspan, $tips));
        }
        return $settings;
    }

    /**
     * 构建任务汇总表数据结构。
     * Build task summary table data structure.
     *
     * @param  array  $taskList
     * @param  array  $users
     * @param  string $type
     * @access public
     * @return object
     */
    public function buildTaskSummaryTable($taskList, $users, $type = 'workAssignSummary', $from = 'execution', $data = null)
    {
        $isAssign = $type == 'workAssignSummary';
        $summary  = $this->loadModel('pivot')->getTaskSummary($taskList, array_keys($users), strtolower($type));

        $tableData = new stdclass();
        $tableData->dataset = array();
        $tableData->rowspan = array();
        $tableData->headers = array(array(
            array('field' => 'type',          'name' => 'type',          'label' => zget($this->lang->task, $isAssign ? 'assignedTo' : 'finishedByAB')),
            array('field' => 'name',          'name' => 'name',          'label' => $this->lang->task->name),
            array('field' => 'priAB',         'name' => 'priAB',         'label' => $this->lang->pri),
            array('field' => 'estStarted',    'name' => 'estStarted',    'label' => $this->lang->task->estStarted),
            array('field' => 'realStarted',   'name' => 'realStarted',   'label' => $this->lang->task->realStarted),
            array('field' => 'deadline',      'name' => 'deadline',      'label' => $this->lang->task->deadline),
            array('field' => 'delay',         'name' => 'delay',         'label' => $this->lang->pivot->delay . '(' . $this->lang->pivot->day . ')'),
            array('field' => 'estimate',      'name' => 'estimate',      'label' => $this->lang->task->estimate),
            array('field' => 'taskConsumed',  'name' => 'taskConsumed',  'label' => $this->lang->pivot->taskConsumed),
            array('field' => 'taskTotal',     'name' => 'taskTotal',     'label' => $this->lang->pivot->taskTotal),
            array('field' => 'totalConsumed', 'name' => 'totalConsumed', 'label' => $this->lang->pivot->totalConsumed, 'helpIcon' => 'HelpCircleOutline', 'helpIconSize' => 20, 'helpIconColor' => '#52525B', 'helpPosition' => 'end', 'hint' => $this->lang->task->report->tips->totalConsumed)
        ));
        if($from == 'project')
        {
            $name = in_array($data->model, array('waterfall', 'waterfallplus', 'ipd')) ? $this->lang->stage->common : $this->lang->execution->common;
            $tableData->headers = array(array(
                array('field' => 'type',          'name' => 'type',          'label' => zget($this->lang->task, $isAssign ? 'assignedTo' : 'finishedByAB')),
                array('field' => 'execution',     'name' => 'execution',     'label' => sprintf($this->lang->task->report->execution, $name)),
                array('field' => 'taskID',        'name' => 'taskID',        'label' => $this->lang->task->id),
                array('field' => 'name',          'name' => 'name',          'label' => $this->lang->task->name),
                array('field' => 'priAB',         'name' => 'priAB',         'label' => $this->lang->pri),
                array('field' => 'estStarted',    'name' => 'estStarted',    'label' => $this->lang->task->estStarted),
                array('field' => 'realStarted',   'name' => 'realStarted',   'label' => $this->lang->task->realStarted),
                array('field' => 'deadline',      'name' => 'deadline',      'label' => $this->lang->task->deadline),
                array('field' => 'delay',         'name' => 'delay',         'label' => $this->lang->pivot->delay . '(' . $this->lang->pivot->day . ')'),
                array('field' => 'estimate',      'name' => 'estimate',      'label' => $this->lang->task->estimate),
                array('field' => 'taskConsumed',  'name' => 'taskConsumed',  'label' => $this->lang->pivot->taskConsumed),
                array('field' => 'taskTotal',     'name' => 'taskTotal',     'label' => $this->lang->pivot->taskTotal),
                array('field' => 'execConsumed',  'name' => 'execConsumed',  'label' => sprintf($this->lang->task->report->executionConsumed, $name)),
                array('field' => 'totalConsumed', 'name' => 'totalConsumed', 'label' => $this->lang->pivot->totalConsumed, 'helpIcon' => 'HelpCircleOutline', 'helpIconSize' => 20, 'helpIconColor' => '#52525B', 'helpPosition' => 'end', 'hint' => $this->lang->task->report->tips->totalConsumed)
            ));
        }

        $this->loadModel('execution');
        foreach($summary as $user => $projectTaskGroup)
        {
            if(!isset($users[$user])) continue;

            $taskTotal         = $totalConsumed = 0;
            $executionConsumed = $executionGroup = array();
            foreach($projectTaskGroup as $executionTasks)
            {
                foreach($executionTasks as $executionID => $tasks)
                {
                    $taskNum = count($tasks);
                    $executionGroup[$executionID] = $taskNum;
                    $taskTotal += $taskNum;
                    foreach($tasks as $task)
                    {
                        if(!isset($executionConsumed[$task->execution])) $executionConsumed[$task->execution] = 0;
                        if($task->isParent != 1)
                        {
                            $executionConsumed[$task->execution] += $task->consumed;
                            $totalConsumed += $task->consumed;
                        }
                    }
                }
            }
            $totalConsumed = round($totalConsumed, 2);

            foreach($projectTaskGroup as $executionTasks)
            {
                foreach($executionTasks as $executionID => $tasks)
                {
                    $executionName = $this->execution->getById($executionID)->name;
                    $index         = 0;
                    foreach($tasks as $task)
                    {
                        if($index == 1 && $taskTotal) $taskTotal = 0;

                        $taskName  = $task->name;
                        $prefix    = "[{$this->lang->task->childrenAB}]";
                        $hasPrefix = strpos($taskName, $prefix) !== false;
                        if($task->parent > 0 && !$hasPrefix) $taskName = "$prefix " . $taskName;
                        if($task->multiple)                  $taskName = "[{$this->lang->task->multipleAB}] " . $taskName;

                        $days = '';
                        if(!helper::isZeroDate($task->deadline))
                        {
                            if(!empty($task->deadline) && !helper::isZeroDate($task->deadline))
                            {
                                $finishedDate = ($task->status == 'done' || $task->status == 'closed') && !helper::isZeroDate($task->finishedDate) ? substr($task->finishedDate, 0, 10) : helper::today();
                                $actualDays   = $this->loadModel('holiday')->getActualWorkingDays($task->deadline, $finishedDate);
                                $delay        = !is_array($actualDays) ? 0 : count($actualDays) - 1;
                                if($delay > 0) $days = $delay;
                            }
                        }

                        if($from == 'project')
                        {
                            $tableData->rowspan[] = array($taskTotal, $executionGroup[$executionID], 1, 1, 1, 1, 1, 1, 1, 1, 1, $taskTotal, $executionGroup[$executionID], $taskTotal, $taskTotal);
                            $tableData->dataset[] = array(zget($users, $user), $executionName, $task->id, $taskName, zget($this->lang->task->priList, $task->pri), $task->estStarted, $task->realStarted ? substr($task->realStarted, 0, 10) : '', $task->deadline, $days, $task->estimate, round($task->consumed, 2), $taskTotal, round($executionConsumed[$executionID], 2), $totalConsumed);
                        }
                        else
                        {
                            $tableData->rowspan[] = array($taskTotal, 1, 1, 1, 1, 1, 1, 1, 1, $taskTotal, $taskTotal, $taskTotal);
                            $tableData->dataset[] = array(zget($users, $user), $taskName, zget($this->lang->task->priList, $task->pri), $task->estStarted, $task->realStarted ? substr($task->realStarted, 0, 10) : '', $task->deadline, $days, $task->estimate, round($task->consumed, 2), $taskTotal, $totalConsumed);
                        }
                        $index ++;
                    }
                }
            }
        }

        return $tableData;
    }

    /**
     * 构建表格数据。
     * Build table data.
     *
     * @param  array  $headers
     * @param  array  $data
     * @access public
     * @return object
     */
    public function buildTableData($headers, $data)
    {
        $tableData = new stdClass();
        $tableData->headers = $headers;
        $tableData->dataset = $data;
        $tableData->rowspan = array();

        return $tableData;
    }
}
