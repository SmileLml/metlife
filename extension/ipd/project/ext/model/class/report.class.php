<?php
class reportProject extends projectModel
{
    /**
     * 根据传入的统计项，获取统计数。
     * Get the metrics count by items.
     *
     * @param  array  $executionList
     * @param  array  $items
     * @return object
     * @access public
     */
    public function getMetricsCount($executionList, $items = array())
    {
        $metrics = array();
        $metrics['doingNum']   = array('scope' => 'project',   'purpose' => 'scale', 'code' => 'count_of_doing_execution_in_project');
        $metrics['closedNum']  = array('scope' => 'project',   'purpose' => 'scale', 'code' => 'count_of_closed_execution_in_project');
        $metrics['delayNum']   = array('scope' => 'project',   'purpose' => 'scale', 'code' => 'count_of_delayed_execution_in_project');

        foreach($items as $type)
        {
            if(strpos($type, 'Rate') === false) continue;

            $metricKey = substr($type, 0, -4) . 'Num';
            if(!in_array($metricKey, $items)) $items[] = $metricKey;
            if(!in_array('total', $items))    $items[] = 'total';
        }

        $useMetrics = array();
        foreach($metrics as $type => $metric)
        {
            if(in_array($type, $items)) $useMetrics[] = (object)$metric;
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $executionList);

        $statistics = new stdclass();
        if(in_array('total',      $items)) $statistics->total      = count($executionList);
        if(in_array('doingNum',   $items)) $statistics->doingNum   = isset($results['count_of_doing_execution_in_project'][0])   ? $results['count_of_doing_execution_in_project'][0]['value']   : 0;
        if(in_array('closedNum',  $items)) $statistics->closedNum  = isset($results['count_of_closed_execution_in_project'][0])  ? $results['count_of_closed_execution_in_project'][0]['value']  : 0;
        if(in_array('delayNum',   $items)) $statistics->delayNum   = isset($results['count_of_delayed_execution_in_project'][0]) ? $results['count_of_delayed_execution_in_project'][0]['value'] : 0;
        if(in_array('closedRate', $items)) $statistics->closedRate = empty($statistics->total) ? 0 : round($statistics->closedNum / $statistics->total, 4);
        if(in_array('delayRate',  $items)) $statistics->delayRate  = empty($statistics->total) ? 0 : round($statistics->delayNum / $statistics->total, 4);

        return $statistics;
    }

    /**
     * 根据传入的统计项，获取统计图表数据。
     * Get the metrics chart data by items.
     *
     * @param  array  $executionList
     * @param  array  $items
     * @return object
     * @access public
     */
    public function getMetricsChart($executionList, $items = array())
    {
        $metrics['statusMap'] = array('scope' => 'execution', 'purpose' => 'scale', 'code' => 'count_of_bug_in_status_execution');

        $useMetrics = array();
        foreach($metrics as $type => $metric)
        {
            if(in_array($type, $items)) $useMetrics[] = (object)$metric;
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $executionList);

        $chars      = array('"', "'", '\\');
        $statistics = new stdclass();
        foreach($items as $type)
        {
            $code = zget(zget($metrics, $type, array()), 'code', '');
            if(empty($code)) continue;

            $field     = str_replace('Map', '', $type);
            $listName  = $field . 'List';
            $fieldList = $this->lang->execution->$listName;
            $chart     = array();

            $fieldMetrics = zget($results, $code, array());
            foreach($fieldList as $key => $value) $chart[$key] = array('count' => 0, 'name' => str_replace($chars, '', $value));
            foreach($fieldMetrics as $metric)
            {
                $key = $metric[$field];
                if(isset($chart[$key])) $chart[$key]['count'] = $metric['value'];
            }

            $statistics->{$type} = $chart;
        }
        return $statistics;
    }

    /**
     * 根据传入的统计项，获取统计表格数据。
     * Get the metrics table data by items.
     *
     * @param  array  $executionList
     * @param  object $project
     * @param  array  $items
     * @return object
     * @access public
     */
    public function getMetricsTable($executionList, $project, $items = array())
    {
        $statistics = new stdclass();
        if(in_array('doingSummary',  $items)) $statistics->doingSummary  = $this->buildExecutionSummaryTable($executionList, $project, 'doingSummary');
        if(in_array('closedSummary', $items)) $statistics->closedSummary = $this->buildExecutionSummaryTable($executionList, $project, 'closedSummary');
        return $statistics;
    }

    /**
     * 构建进行中迭代汇总表。
     * Build an ongoing execution summary table.
     *
     * @param  array  $executions
     * @param  object $project
     * @param  string $type
     * @access public
     * @return object
     */
    public function buildExecutionSummaryTable($executions, $project, $type)
    {
        $name          = (isset($project->model) && in_array($project->model, array('waterfall', 'waterfallplus', 'ipd'))) ? $this->lang->stage->common : $this->lang->project->reportSettings->execution;
        $executionName = sprintf($this->lang->project->reportSettings->name, $name);
        $progressName  = sprintf($this->lang->project->reportSettings->progress, $name);

        $tableData = new stdclass();
        $tableData->dataset = $this->loadModel('pivot')->getExecutionSummary($executions, $type);
        $tableData->rowspan = array();
        $tableData->headers = array(array(
            array('field' => 'execution',   'name' => 'execution',   'label' => $executionName),
            array('field' => 'stories',     'name' => 'stories',     'label' => $this->lang->project->reportSettings->storyNum),
            array('field' => 'undoneStory', 'name' => 'undoneStory', 'label' => $this->lang->project->reportSettings->undoneStory),
            array('field' => 'tasks',       'name' => 'tasks',       'label' => $this->lang->project->reportSettings->taskNum),
            array('field' => 'undoneTask',  'name' => 'undoneTask',  'label' => $this->lang->project->reportSettings->undoneTask),
            array('field' => 'left',        'name' => 'left',        'label' => $this->lang->project->reportSettings->left),
            array('field' => 'consumed',    'name' => 'consumed',    'label' => $this->lang->project->reportSettings->consumed),
            array('field' => 'progress',    'name' => 'progress',    'label' => $progressName),
        ));
        if($type == 'closedSummary')
        {
            $tableData->headers = array(array(
                array('field' => 'execution',     'name' => 'execution',     'label' => $executionName),
                array('field' => 'devRate',       'name' => 'devRate',       'label' => $this->lang->project->reportSettings->devRate),
                array('field' => 'passRate',      'name' => 'passRate',      'label' => $this->lang->project->reportSettings->passRate),
                array('field' => 'storyDoneRate', 'name' => 'storyDoneRate', 'label' => $this->lang->project->reportSettings->storyDoneRate),
                array('field' => 'devDoneRate',   'name' => 'devDoneRate',   'label' => $this->lang->project->reportSettings->devDoneRate),
                array('field' => 'testDoneRate',  'name' => 'testDoneRate',  'label' => $this->lang->project->reportSettings->testDoneRate),
                array('field' => 'testDensity',   'name' => 'testDensity',   'label' => $this->lang->project->reportSettings->testDensity),
            ));
        }

        return $tableData;
    }
}
