<?php
class reportTestcase extends testcaseModel
{
    /**
     * 根据传入的统计项，获取统计数。
     * Get the metrics count by items.
     *
     * @param  array  $cases
     * @param  object $data
     * @param  array  $stories
     * @access public
     * @return object
     */
    public function getMetricsCount($cases, $data = null, $stories = array())
    {
        if(empty($stories) && $data)
        {
            $stories = $this->dao->select('t2.*')->from(TABLE_PROJECTSTORY)->alias('t1')
                ->leftJoin(TABLE_STORY)->alias('t2')->on('t1.story = t2.id')
                ->leftJoin(TABLE_PRODUCT)->alias('t3')->on('t2.product = t3.id')
                ->where('t1.project')->eq($data->id)
                ->andWhere('t2.type')->eq('story')
                ->andWhere('t2.isParent')->eq(0)
                ->andWhere('t2.deleted')->eq(0)
                ->andWhere('t3.deleted')->eq(0)
                ->fetchAll('id', false);
        }

        $rateStories = array();
        foreach($stories as $story)
        {
            if($story->type != 'story') continue;
            if($story->isParent == '0' && ($story->status != 'closed' || in_array($story->closedReason, array('done', 'postponed')))) $rateStories[$story->id] = $story;
        }

        $hasCaseStories = array();
        foreach($cases as $case)
        {
            if($case->story != 0 && isset($rateStories[$case->story])) $hasCaseStories[$case->story] = $case;
        }

        $statistics = new stdclass();
        $statistics->storyNum        = count($rateStories);
        $statistics->caseNum         = count($cases);
        $statistics->hasCaseStoryNum = count($hasCaseStories);
        $statistics->caseCoverage    = (empty($statistics->storyNum) || empty($statistics->hasCaseStoryNum)) ? 0 : round(($statistics->hasCaseStoryNum / $statistics->storyNum) * 100, 2);
        $statistics->caseCoverage    = $statistics->caseCoverage . '%';
        $statistics->caseDensity     = (empty($statistics->storyNum) || empty($statistics->caseNum)) ? 0 : round($statistics->caseNum / $statistics->storyNum, 2);

        return $statistics;
    }

    /**
     * 根据传入的统计项，获取统计图表数据。
     * Get the metrics chart data by items.
     *
     * @param  array  $cases
     * @param  object $data
     * @param  array  $items
     * @access public
     * @return object
     */
    public function getMetricsChart($cases, $data = null, $items = array())
    {
        /* 根据传入的图表类型获取对应的度量数据。*/
        $metrics = array();
        $metrics['productMap']       = array('scope' => 'product',   'purpose' => 'scale', 'code' => 'count_of_story_in_product_and_module');
        $metrics['userCreatedCases'] = array('scope' => 'user',      'purpose' => 'scale', 'code' => 'count_of_created_case_in_user');
        $metrics['statusMap']        = array('scope' => 'execution', 'purpose' => 'scale', 'code' => 'count_of_case_in_status_in_execution');
        $metrics['priMap']           = array('scope' => 'execution', 'purpose' => 'scale', 'code' => 'count_of_case_in_pri_in_execution');
        $metrics['resultMap']        = array('scope' => 'execution', 'purpose' => 'scale', 'code' => 'count_of_case_in_result_in_execution');
        $metrics['typeMap']          = array('scope' => 'execution', 'purpose' => 'scale', 'code' => 'count_of_case_in_type_in_execution');

        $useMetrics = array();
        foreach($metrics as $type => $metric)
        {
            if(in_array($type, $items)) $useMetrics[] = (object)$metric;
        }

        if(in_array('productMap', $items))
        {
            $products   = $this->loadModel('product')->getProducts($data->id);
            $moduleList = $this->loadModel('tree')->getAllModulePairs('testcase');
            foreach($cases as $case)
            {
                $case->secondModule = '';
                if(isset($products[$case->product])) $case->product = $products[$case->product]->name;
                if($case->module)
                {
                    $moduleName = zget($moduleList, $case->module, '/');
                    $modules    = explode('/', trim($moduleName, '/'));
                    $case->module = $modules[0];
                    if(isset($modules[1])) $case->secondModule = $modules[1];
                }
            }
        }
        $results = $this->loadModel('metric')->getResultByCodeFromData($useMetrics, $cases);

        /* 构造图表数据。*/
        $chars      = array('"', "'", '\\');
        $statistics = new stdclass();
        foreach($items as $type)
        {
            $code = zget(zget($metrics, $type, array()), 'code', '');
            if(empty($code) || strpos($type, 'Map') === false) continue;
            if($type == 'productMap')
            {
                $statistics->{$type} = $results[$code];
                continue;
            }

            $field     = str_replace('Map', '', $type);
            $listName  = $field . 'List';
            $chart     = array();
            $fieldList = $this->lang->testcase->$listName;

            unset($fieldList['']);
            if($field == 'result') unset($fieldList['n/a']);

            $fieldMetrics = zget($results, $code, array());
            foreach($fieldList as $key => $value) $chart[$key] = array('count' => 0, 'name' => str_replace($chars, '', $value));
            foreach($fieldMetrics as $metric)
            {
                $key = $metric[$field];
                if(isset($chart[$key])) $chart[$key]['count'] = $metric['value'];
            }
            $statistics->{$type} = $chart;
        }

        /* 获取按团队成员统计的创建用例数、执行用例次数。 */
        $hasUserCreatedCases  = in_array('userCreatedCases', $items);
        $hasUserExecutedCases = in_array('userExecutedCases', $items);
        if($hasUserCreatedCases || $hasUserExecutedCases)
        {
            $this->loadModel('execution');

            $userPairs = array();
            $members   = $this->loadModel($this->app->tab)->getTeamMembers($data->id);
            foreach($members as $member) $userPairs[$member->account] = $member->realname;

            if($hasUserCreatedCases)
            {
                $userCreatedCases = isset($results['count_of_created_case_in_user']) ? $results['count_of_created_case_in_user'] : array();
                $statistics->userCreatedCases = $this->execution->processUserStats($userPairs, $userCreatedCases);
            }
            if($hasUserExecutedCases)
            {
                $userExecutedCases = array();
                $executedCases     = $this->getExecutedCaseActions($cases, $data);
                $actorCount        = array();
                foreach($executedCases as $item)
                {
                    $actor = $item->actor;
                    if(!isset($actorCount[$actor])) $actorCount[$actor] = 0;
                    $actorCount[$actor]++;
                }
                foreach($actorCount as $user => $value) $userExecutedCases[] = array('user' => $user, 'value' => $value);
                $statistics->userExecutedCases = $this->execution->processUserStats($userPairs, $userExecutedCases);
            }
        }

        return $statistics;
    }

    /**
     * 获取用例的基本统计数据。
     * Get basic metrics of case.
     *
     * @param  array  $cases
     * @param  object $data  项目|执行
     * @access public
     * @return object
     */
    public function getBasicMetrics($cases, $data)
    {
        $statistics = $this->getMetricsCount($cases, $data);

        $chartItems   = array('productMap', 'userCreatedCases', 'userExecutedCases', 'statusMap', 'priMap', 'resultMap', 'typeMap');
        $metricsChart = $this->getMetricsChart($cases, $data, $chartItems);
        foreach($chartItems as $item) $statistics->{$item} = $metricsChart->{$item};

        return $statistics;
    }

    /**
     * 获取执行用例的记录。
     * Get the executed case actions.
     *
     * @param  array  $cases
     * @param  object $data  项目|执行
     * @access public
     * @return array
     */
    public function getExecutedCaseActions($cases, $data)
    {
        if(empty($cases)) return array();

        $caseIdList = array_keys($cases);
        return $this->dao->select('actor')->from(TABLE_ACTION)
            ->where('objectType')->eq('case')
            ->andWhere('objectID')->in($caseIdList)
            ->andWhere('action')->eq('run')
            ->fetchAll();
    }

    /**
     * 构建用例基本统计配置。
     * Build basic config of case.
     *
     * @param  array  $cases
     * @param  object $data  项目|执行
     * @access public
     * @return array
     */
    public function buildBasicConfig($cases, $data)
    {
        $this->loadModel('report');
        $settings = array();
        $metrics  = $this->getBasicMetrics($cases, $data);
        $xAxis    = $this->config->report->reportChart->xAxis;
        $yAxis    = 80;

        $firstContents = array(
            (object)array('title' => $metrics->storyNum,        'desc' => $this->lang->testcase->report->storyNum),
            (object)array('title' => $metrics->caseNum,         'desc' => $this->lang->testcase->report->caseNum),
            (object)array('title' => $metrics->hasCaseStoryNum, 'desc' => $this->lang->testcase->report->hasCaseStoryNum),
            (object)array('title' => $metrics->caseCoverage,    'desc' => $this->lang->testcase->report->caseCoverage, 'help' => $this->lang->testcase->report->tips->caseCoverage),
            (object)array('title' => $metrics->caseDensity,     'desc' => $this->lang->testcase->report->caseDensity,  'help' => $this->lang->testcase->report->tips->caseDensity),
        );
        $settings = array_merge($settings, $this->report->buildTextGroupChartConfig($firstContents, $xAxis, $yAxis));
        $yAxis   += $this->config->report->reportChart->textHeight + $this->config->report->reportChart->padding * 7.2;
        foreach(array('userCreatedCases', 'userExecutedCases') as $index => $field) $settings = array_merge($settings, $this->report->buildBarChartConfig($this->lang->testcase->report->$field, $metrics->$field, $yAxis, 'cluBarY', $index, 2));

        $yAxis   += $this->config->report->reportChart->barHeight + $this->config->report->reportChart->padding * 6;
        $settings = array_merge($settings, $this->report->buildSunburstChartConfig($this->lang->testcase->report->productMap, $metrics->productMap, $xAxis, $yAxis, $this->lang->testcase->report->tips->productMap));

        $yAxis += $this->config->report->reportChart->oneHalf + $this->config->report->reportChart->padding * 4.5;
        foreach(array('statusMap', 'priMap', 'resultMap', 'typeMap') as $index => $field) $settings = array_merge($settings, $this->report->buildPieChartConfig($this->lang->testcase->report->$field, $metrics->$field, $xAxis, $yAxis, $index, 2, $this->lang->testcase->report->caseNum));

        return $settings;
    }
}
