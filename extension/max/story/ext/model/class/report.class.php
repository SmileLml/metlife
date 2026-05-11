<?php
class reportStory extends storyModel
{
    /**
     * 获取变更过的需求。
     * Get the changed story.
     *
     * @param  int  $storyID
     * @param  string $begin
     * @param  string $end
     * @access public
     * @return int
     */
    public function getChangedStory($storyID, $begin, $end)
    {
        $changedNum = $this->dao->select('COUNT(1) AS count')->from(TABLE_ACTION)
            ->where('objectType')->eq('story')
            ->andWhere('objectID')->eq($storyID)
            ->andWhere('action')->eq('changed')
            ->andWhere('date')->ge($begin)
            ->andWhere('date')->lt($end)
            ->fetch('count');

        $recallNum = $this->dao->select('COUNT(1) AS count')->from(TABLE_ACTION)
            ->where('objectType')->eq('story')
            ->andWhere('objectID')->eq($storyID)
            ->andWhere('action')->in('recalledchange,reviewreverted')
            ->andWhere('date')->ge($begin)
            ->andWhere('date')->lt($end)
            ->fetch('count');

        return $changedNum - $recallNum;
    }

    /**
     * 根据传入的统计项，获取统计数。
     * Get the metrics count by items.
     *
     * @param  array   $storyList
     * @param  object  $data
     * @param  array   $items
     * @access public
     * @return object
     */
    public function getMetricsCount($storyList, $data = null, $items = array())
    {
        $changedNum   = 0;
        $changedScale = 0;
        if(in_array('changedNum', $items) || in_array('changedScale', $items))
        {
            $products   = $this->loadModel('product')->getProducts($data->id);
            $startDate  = helper::isZeroDate($data->realBegan) ? $data->begin  : $data->realBegan;
            $endDate    = helper::isZeroDate($data->realEnd)   ? date('Y-m-d') : $data->realEnd;
            $end        = date('Y-m-d 00:00:00', strtotime("$endDate +1 day"));
            $realBegan  = !helper::isZeroDate($data->realBegan);

            foreach($storyList as $story)
            {
                $story->executionStartDate = $startDate;
                $story->executionEndDate   = $endDate;
                if(isset($products[$story->product])) $story->product = $products[$story->product]->name;

                if($realBegan && !in_array($story->status, array('reviewing', 'changing')))
                {
                    $changeNum = $this->getChangedStory($story->id, $data->realBegan . ' 00:00:00', $end);
                    if($changeNum > 0)
                    {
                        $changedNum++;
                        if($story->isParent != '1') $changedScale += $story->estimate;
                    }
                }
            }
        }

        $metrics = array();
        $metrics['storyNum']    = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'count_of_story');
        $metrics['storyScale']  = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'scale_of_story');
        $metrics['devNum']      = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_developed_story_in_product');
        $metrics['devScale']    = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'scale_of_developed_story_in_product');
        $metrics['testNum']     = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'count_of_tested_story');
        $metrics['testScale']   = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'scale_of_tested_story');
        $metrics['doneNum']     = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'count_of_finished_story');
        $metrics['doneScale']   = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'scale_of_finished_story');
        $metrics['closedNum']   = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'count_of_closed_story');
        $metrics['closedScale'] = array('scope' => 'system',  'purpose' => 'scale', 'code' => 'scale_of_closed_story');

        /* 追加用户计算指标要用到的统计。*/
        foreach($items as $type)
        {
            if(strpos($type, 'Rate') === false) continue;

            $metricKey = substr($type, 0, -4);
            if(strpos($metricKey, 'Scale') === false) $metricKey .= 'Num';
            if(!in_array($metricKey, $items)) $items[] = $metricKey;
            if(!in_array(strpos($metricKey, 'Scale') === false ? 'storyNum' : 'storyScale', $items)) $items[] = strpos($metricKey, 'Scale') === false ? 'storyNum' : 'storyScale';
        }

        $useMetrics = array();
        foreach($metrics as $type => $metric)
        {
            if(in_array($type, $items)) $useMetrics[] = (object)$metric;
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $storyList);

        $statistics = new stdclass();
        foreach($items as $type)
        {
            $statistics->{$type} = 0;
            $code = zget(zget($metrics, $type, array()), 'code', '');
            if($code)
            {
                if(isset($results[$code][0])) $statistics->{$type} = $results[$code][0]['value'];
                if(in_array($type, array('devNum', 'devScale'))) $statistics->{$type} = array_sum(array_column($results[$code], 'value'));
                if(stripos($type, 'scale') !== false) $statistics->{$type} = round($statistics->{$type}, 2);
            }
            if($type == 'changedNum')   $statistics->{$type} = $changedNum;
            if($type == 'changedScale') $statistics->{$type} = round($changedScale, 2);
        }

        /* 按条目/规模统计的需求研发完毕率、需求测试完毕率、需求完成率 */
        /* Requirements development completion rate, requirements testing completion rate, requirements completion rate by entry or size. */
        if(in_array('devRate',       $items)) $statistics->devRate       = (empty($statistics->devNum)    || empty($statistics->storyNum))   ? 0 : round($statistics->devNum    / $statistics->storyNum,   4);
        if(in_array('devScaleRate',  $items)) $statistics->devScaleRate  = (empty($statistics->devScale)  || empty($statistics->storyScale)) ? 0 : round($statistics->devScale  / $statistics->storyScale, 4);
        if(in_array('testRate',      $items)) $statistics->testRate      = (empty($statistics->testNum)   || empty($statistics->storyNum))   ? 0 : round($statistics->testNum   / $statistics->storyNum,   4);
        if(in_array('testScaleRate', $items)) $statistics->testScaleRate = (empty($statistics->testScale) || empty($statistics->storyScale)) ? 0 : round($statistics->testScale / $statistics->storyScale, 4);
        if(in_array('doneRate',      $items)) $statistics->doneRate      = (empty($statistics->doneNum)   || empty($statistics->storyNum))   ? 0 : round($statistics->doneNum   / $statistics->storyNum,   4);
        if(in_array('doneScaleRate', $items)) $statistics->doneScaleRate = (empty($statistics->doneScale) || empty($statistics->storyScale)) ? 0 : round($statistics->doneScale / $statistics->storyScale, 4);

        return $statistics;
    }

    /**
     * 根据传入的统计项，获取统计图表数据。
     * Get the metrics chart data by items.
     *
     * @param  array   $storyList
     * @param  array   $items
     * @access public
     * @return object
     */
    public function getMetricsChart($storyList, $items = array())
    {
        $users = in_array('userMap', $items) ? $this->loadModel('user')->getPairs('noletter') : array();
        if(in_array('productMap', $items))
        {
            $moduleList = $this->loadModel('tree')->getAllModulePairs('story');
            foreach($storyList as $story)
            {
                $story->secondModule = '';
                if(empty($story->module)) continue;

                $moduleName    = zget($moduleList, $story->module, '/');
                $modules       = explode('/', trim($moduleName, '/'));
                $story->module = $modules[0];
                if(isset($modules[1])) $story->secondModule = $modules[1];
            }
        }

        $metrics = array();
        $metrics['productMap']  = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_product_and_module');
        $metrics['statusMap']   = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_status_in_product');
        $metrics['categoryMap'] = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_category_in_product');
        $metrics['priMap']      = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_pri_in_product');
        $metrics['stageMap']    = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_stage_in_product');
        $metrics['sourceMap']   = array('scope' => 'product', 'purpose' => 'scale', 'code' => 'count_of_story_in_source_in_product');
        $metrics['userMap']     = array('scope' => 'user',    'purpose' => 'scale', 'code' => 'count_of_story_in_user');

        $useMetrics = array();
        foreach($metrics as $type => $metric)
        {
            if(in_array($type, $items)) $useMetrics[] = (object)$metric;
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $storyList);

        $chars = array('"', "'", '\\');
        $statistics = new stdclass();
        foreach($items as $type)
        {
            $code = zget(zget($metrics, $type, array()), 'code', '');
            if(empty($code)) continue;

            $field = str_replace('Map', '', $type);
            if($field == 'product')
            {
                $statistics->{$type} = $results[$code];
                continue;
            }

            $listName = $field . 'List';
            $chart    = array();

            $fieldList    = $field == 'user' ? $users : $this->lang->story->$listName;
            $fieldMetrics = zget($results, $code, array());
            foreach($fieldList as $key => $value) $chart[$key] = array('count' => 0, 'name' => str_replace($chars, '', $value));
            foreach($fieldMetrics as $metric)
            {
                $key = $metric[$field];
                if(isset($chart[$key])) $chart[$key]['count'] = $metric['value'];
            }

            if($field == 'user') $chart = array_filter($chart, function($item) {return $item['count'] > 0;});
            if($field == 'status' && empty($chart['changed'])) unset($chart['changed']);
            $statistics->{$type} = $chart;
        }

        return $statistics;
    }

    /**
     * 获取基本统计数据。
     * Get basic metrics.
     *
     * @param  array  $storyList
     * @param  object $data      项目|执行
     * @param  string $type
     * @access public
     * @return object
     */
    public function getBasicMetrics($storyList, $data)
    {
        $countItems = array();
        foreach($this->config->story->report->basicData['basic'] as $field)
        {
            $countItems[] = $field . 'Num';
            $countItems[] = $field . 'Scale';
        }
        $chartItems = array('productMap', 'statusMap', 'categoryMap', 'priMap', 'stageMap', 'sourceMap', 'userMap');
        $metricsCount = $this->getMetricsCount($storyList, $data, $countItems);
        $metricsChart = $this->getMetricsChart($storyList, $chartItems);

        $statistics = new stdclass();
        foreach($countItems as $item) $statistics->{$item} = $metricsCount->{$item};
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};
        return $statistics;
    }

    /**
     * 构建图表配置。
     * Build chart config.
     *
     * @param  array  $storyList
     * @param  object $data      项目|执行
     * @param  string $type
     * @access public
     * @return array
     */
    public function buildBasicChartConfig($storyList, $data, $type = 'execution')
    {
        $this->loadModel('report');
        $metrics = $this->getBasicMetrics($storyList, $data, $type);

        $settings = array();
        $xAxis    = $this->config->report->reportChart->xAxis;
        $yAxis    = 80;
        foreach($this->config->story->report->basicData['basic'] as $index => $field)
        {
            $numField   = $field . 'Num';
            $scaleField = $field . 'Scale';
            if(!isset($metrics->$numField))   $metrics->$numField   = 0;
            if(!isset($metrics->$scaleField)) $metrics->$scaleField = 0;

            $lineData = array();
            foreach(array($numField, $scaleField) as $fieldName)
            {
                $metric = new stdclass();
                $metric->title = $metrics->$fieldName;
                $metric->desc  = $this->lang->story->report->$fieldName;
                if(isset($this->lang->story->report->tips->$fieldName)) $metric->help = $this->lang->story->report->tips->$fieldName;
                if($fieldName == 'changedNum')
                {
                    $name = $this->app->tab == 'execution' ? $this->lang->execution->common : $this->lang->project->common;
                    $metric->help = str_replace('%s', $name, $metric->help);
                }
                $lineData[] = $metric;
            }

            if($index == 3)
            {
                $xAxis  = $this->config->report->reportChart->xAxis;
                $yAxis += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 6;
            }
            else
            {
                if($index > 2) $index -= 2;
                if($index) $xAxis += $this->config->report->reportChart->oneThird + $this->config->report->reportChart->padding;
            }

            $settings = array_merge($settings, $this->report->buildTextGroupChartConfig($lineData, $xAxis, $yAxis, $this->config->report->reportChart->oneThird + $this->config->report->reportChart->padding));
        }

        $xAxis     = $this->config->report->reportChart->xAxis;
        $yAxis    += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 7;
        $barHeight = $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 10;
        $settings  = array_merge($settings, $this->report->buildBarChartConfig($this->lang->story->report->statusMap, $metrics->statusMap, $yAxis, 'cluBarX', 0, 1, $barHeight));

        $yAxis   += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 9.8;
        $settings = array_merge($settings, $this->report->buildBarChartConfig($this->lang->story->report->stageMap, $metrics->stageMap, $yAxis, 'cluBarX', 0, 1, $barHeight));

        $yAxis   += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 9.8;
        $settings = array_merge($settings, $this->report->buildSunburstChartConfig($this->lang->story->report->productMap, $metrics->productMap, $xAxis, $yAxis, $this->lang->story->report->tips->productMap));

        $yAxis += $this->config->report->reportChart->oneHalf + $this->config->report->reportChart->padding * 4.5;
        foreach(array('source', 'pri', 'category', 'user') as $index => $field) $settings = array_merge($settings, $this->report->buildPieChartConfig($this->lang->story->report->{$field . 'Map'}, $metrics->{$field . 'Map'}, $xAxis, $yAxis, $index, 2, $this->lang->story->report->storyNum));
        return $settings;
    }

    /**
     * 获取进度分析数据。
     * Get progress metrics.
     *
     * @param  array  $storyList
     * @access public
     * @return object
     */
    public function getProgressMetrics($storyList)
    {
        $countItems = array('devRate', 'devScaleRate', 'testRate', 'testScaleRate', 'doneRate', 'doneScaleRate');
        foreach($this->config->story->report->progressData['progress'] as $field)
        {
            $countItems[] = $field . 'Num';
            $countItems[] = $field . 'Scale';
        }
        $chartItems = array('stageMap');
        $metricsCount = $this->getMetricsCount($storyList, null, $countItems);
        $metricsChart = $this->getMetricsChart($storyList, $chartItems);

        $statistics = new stdclass();
        foreach($countItems as $item) $statistics->{$item} = $metricsCount->{$item};
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};
        unset($statistics->stageMap['wait'], $statistics->stageMap['planned']);

        return $statistics;
    }

    /**
     * 构建进度分析配置。
     * Build chart config.
     *
     * @param  array  $storyList
     * @access public
     * @return array
     */
    public function buildProgressChartConfig($storyList)
    {
        $this->loadModel('report');
        $settings = array();
        $metrics  = $this->getProgressMetrics($storyList);
        $xAxis    = $this->config->report->reportChart->xAxis;
        $yAxis    = 80;
        foreach($this->config->story->report->progressData['progress'] as $index => $field)
        {
            $numField   = $field . 'Num';
            $scaleField = $field . 'Scale';
            if(!isset($metrics->$numField))   $metrics->$numField   = 0;
            if(!isset($metrics->$scaleField)) $metrics->$scaleField = 0;

            $lineData = array();
            foreach(array($numField, $scaleField) as $fieldName)
            {
                $metric = new stdclass();
                $metric->title = $metrics->$fieldName;
                $metric->desc  = $this->lang->story->report->$fieldName;
                $lineData[] = $metric;
            }

            if($index == 2)
            {
                $xAxis  = $this->config->report->reportChart->xAxis;
                $yAxis += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 6;
            }
            else
            {
                if($index) $xAxis += $this->config->report->reportChart->oneHalf + $this->config->report->reportChart->padding;
            }

            $settings = array_merge($settings, $this->report->buildTextGroupChartConfig($lineData, $xAxis, $yAxis, $this->config->report->reportChart->oneHalf + $this->config->report->reportChart->padding));
        }

        $yAxis += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 5.3;
        $xAxis  = $this->config->report->reportChart->xAxis - 20;
        foreach(array('devRate', 'testRate', 'doneRate') as $index => $field) $settings = array_merge($settings, $this->report->buildWaterChartConfig($this->lang->story->report->$field, $metrics->$field, $xAxis, $yAxis, $index, $this->lang->story->report->tips->$field, 3));
        $yAxis += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 11.5;
        $xAxis  = $this->config->report->reportChart->xAxis - 20;
        foreach(array('devScaleRate', 'testScaleRate', 'doneScaleRate') as $index => $field) $settings = array_merge($settings, $this->report->buildWaterChartConfig($this->lang->story->report->$field, $metrics->$field, $xAxis, $yAxis, $index, $this->lang->story->report->tips->$field, 3));

        $xAxis     = $this->config->report->reportChart->xAxis;
        $yAxis    += $this->config->report->reportChart->waterHeight + $this->config->report->reportChart->padding * 8.5;
        $barHeight = $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 10;
        $settings  = array_merge($settings, $this->report->buildBarChartConfig($this->lang->story->report->stageMap, $metrics->stageMap, $yAxis, 'cluBarX', 0, 1, $barHeight));
        $yAxis    += $barHeight + $this->config->report->reportChart->padding * 20;

        return $settings;
    }
}
