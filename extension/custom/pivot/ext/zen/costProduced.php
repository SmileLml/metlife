 <?php
    public function costProduced($begin = 0, $end = 0, $user = 0, $product = 0, $project = 0, $dept = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '')
    {
        $this->app->loadLang('task');

        $begin = $begin ? date('Y-m-d', strtotime($begin)) : date('Y-m-d', strtotime('this month', strtotime(date('Y-m', time()) . '-01 00:00:01')));
        $end   = $end ? date('Y-m-d', strtotime($end)) : date('Y-m-d', strtotime('now'));
        /* Load pager. */
        $this->app->loadClass('pager', $static = true);

        //@todo 如果module/pivot/control.php preview 不添加$recTotal, $recPerPage, $pageID参数，则$this->app->rawParams没有对应的值
        $recPerPage = 20;
        if(isset($this->app->rawParams['recPerPage']) && $this->app->rawParams['recPerPage'] !== null)
        {
            $recPerPage = $this->app->rawParams['recPerPage'];

            $_SESSION['pivot-preview-costProduced'] = $this->app->rawParams['recPerPage'];
        }
        elseif(isset($_SESSION['pivot-preview-costProduced']))
        {
            $recPerPage = $_SESSION['pivot-preview-costProduced'];
        }

        $pageID = isset($this->app->rawParams['pageID']) ? $this->app->rawParams['pageID'] : 1;
        $pager = new pager(0, $recPerPage, $pageID);

        $this->view->title      = $this->lang->pivot->costProduced;
        $this->view->position[] = $this->lang->pivot->costProduced;

        $this->view->users         = $this->loadModel('user')->getPairs('noletter|noclosed');
        $this->view->products      = $this->loadModel('product')->getPairs();
        $this->view->depts         = $this->loadModel('dept')->getOptionMenu();
        $this->view->projects      = $this->loadModel('project')->getPairsByProgram();
        // $groupField = $this->dao->select('*')->from(TABLE_WORKFLOWFIELD)
        //     ->where('module')->eq('task')
        //     ->andWhere('field')->eq('Group')
        //     ->fetch();
        // $this->view->groups        = $groupField ? json_decode($groupField->options, true) : array();
        $this->view->statusList    = $this->lang->task->statusList;
        $this->view->subStatusList = $this->lang->pivot->subStatusList;
        $this->view->begin         = $begin;
        $this->view->end           = $end;
        $this->view->users    = array('' => '') + ($this->view->users ?: []);
        $this->view->products = array('' => '') + ($this->view->products ?: []);
        $this->view->projects = array('' => '') + ($this->view->projects ?: []);

        $this->view->begin = $begin;
        $this->view->end   = $end;

        $this->view->user      = $user;
        $this->view->product   = $product;
        $this->view->project   = $project;
        $this->view->dept      = $dept;
        $this->view->cr        = $cr;
        $this->view->group     = $group;
        $this->view->status    = $status;
        $this->view->subStatus = $subStatus;
        $this->view->taskName  = $taskName;
        $this->view->userTasks = $this->pivot->countCostProduced($begin, $end, $user, $product, $project, $dept, $cr, $group, $status, $subStatus, $taskName, $pager);
        $this->view->pager     = $pager;
        $this->view->submenu   = 'staff';

        $customFields = $this->lang->pivot->customFields;

        $this->view->customFields = $customFields;
        $visibleFields            = [];

        $costProducedFields = !empty($this->config->pivot->preview->costProducedFields) ? $this->config->pivot->preview->costProducedFields : '';
        if (!empty($costProducedFields))
        {
            $fields = explode(',', $costProducedFields);

            foreach ($customFields as $k => $v)
            {
                if (in_array($k, $fields))
                {
                    $visibleFields[$k] = $v;
                }
            }
        }
        else
        {
            $visibleFields = $customFields;
        }

        $this->view->visibleFields = $visibleFields;
        $this->view->showFields    = implode(',', array_keys($visibleFields));
    }