<?php

/**
 * The model file of pivot module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     pivot
 * @link        https://www.zentao.net
 */
class metlifePivot extends pivotModel
{
    private $pager = null;

    private $res = [];

    private $accountList = [];
    private $taskList    = [];
    private $effortList  = [];

    /**
     * 计算员工费用
     * @param $begin    // 开始时间 年-月-日
     * @param $end      //结束时间 年-月-日
     * @param $account  //账号
     * @param $product  //产品ID
     * @param $project  //项目ID
     * @param $dept     //单位ID
     * @param $cr       //CR号
     * @param $group    //组别
     * @param $state    //任务状态
     * @return array
     */
    public function countCostProduced($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $dept = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '', &$pager = null)
    {
        $this->makeAccountList($begin, $end, $account, $product, $project, $dept, $cr, $group, $status, $subStatus, $taskName, $pager);
        $this->makeAttendData($begin, $end, $account);
        $this->makeTaskData($begin, $end, $account, $product, $project, $cr, $group, $status, $subStatus, $taskName);
        $this->makeTaskConsumed($begin, $end, $account, $product, $project, $cr, $group, $status, $subStatus, $taskName);
        $this->makeCaseCreateData($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);
        $this->makeCaseRunData($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);
        $this->makeBugData($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);
        $this->makeCaseConsumed($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);
        $this->makeBugConsumed($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);
        $this->makeOtherConsumed($begin, $end, $account, $product, $project, $cr, $status, $subStatus, $taskName);

        $this->formatCostProducedResult();

        return array_values($this->res);
    }

    /**
     * 账号列表
     * @param $account
     * @param $dept
     * @return array|void
     */
    private function makeAccountList($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $dept = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '', &$pager = null)
    {
        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $accountList = $this->dao->select('account, dept, realname, unitPrice')
            ->from(TABLE_USER)
            ->Where('deleted')->eq(0)
            ->beginIF($account)->andWhere('account')->eq($account)->fi()
            ->beginIF($dept)->andWhere('dept')->eq($dept)->fi()
            ->fetchAll();

        $accountList = array_column($accountList, null, 'account');

        $sday = date('Y-m-d', $stm);
        $eday = date('Y-m-d', $etm - 1);

        $sdate = date('Y-m-d H:i:s', $stm);
        $edate = date('Y-m-d H:i:s', $etm - 1);

        $taskList = $this->dao->select('t1.id, t1.parent, t1.assignedTo, t0.account')
            ->from(TABLE_TASK)->alias('t1')
            ->leftJoin(TABLE_EFFORT)->alias('t0')->on("t0.objectID = t1.id")
            ->where("((t0.objectType = 'task' and t0.date between '{$sday}' and '{$eday}') or (t1.status in ('wait', 'cancel') and t1.estStarted <= '{$eday}' and t1.deadline >= '{$sday}') or (t1.status in ('doing', 'pause') and t1.realStarted <= '{$edate}' and t1.deadline >= '{$sday}') or (t1.status = 'done' and t1.realStarted <= '{$edate}' and t1.finishedDate >= '{$sdate}'))")
            ->beginIF($cr)->andWhere('t1.CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('t1.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t1.Application')->eq($product)->fi()
            ->beginIF($group)->andWhere('t1.Group')->eq($group)->fi()
            ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            ->beginIF($subStatus)->andWhere('t1.subStatus')->in(explode(',', $subStatus))->fi()
            ->beginIF($taskName)->andWhere('t1.name')->like("%{$taskName}%")->fi()
            ->beginIF($account)->andWhere("(t1.assignedTo = '{$account}' or t0.account = '{$account}')")->fi()
            ->andWhere('t1.deleted')->eq(0)
            ->fetchAll();

        if ($taskList)
        {
            $parent = array_unique(array_column($taskList, 'parent'));
            $tmp    = [];
            foreach ($taskList as $item)
            {
                if(in_array($item->id, $parent))
                {
                    continue;
                }

                if (empty($item->account))
                {
                    $item->account = $item->assignedTo;
                }

                if (!empty($item->account))
                {
                    $tmp[] = $item->account;
                }
            }

            $taskList = array_unique($tmp);
            unset($tmp);
        }

        if($cr || $project || $product || $group || $status || $subStatus || $taskName)
        {
            $intersect = array_intersect(array_keys($accountList), $taskList);
        }
        else
        {
            $intersect = array_keys($accountList);
        }

        $limit     = $pager->recPerPage ?? 10;
        $start     = ($pager->pageID - 1) * $limit;
        $pager->setRecTotal(count($intersect));

        $intersect = array_slice($intersect, $start, $limit);

        $userList = [];
        if ($intersect)
        {
            foreach ($intersect as $item)
            {
                if (isset($accountList[$item]))
                {
                    $userList[$item] = $accountList[$item];
                }
            }
        }

        if (!$userList)
        {
            return $this->res;
        }

        foreach ($userList as $task)
        {
            $this->res[$task->account] = [
                'account'   => $task->account,
                'realname'  => $task->realname,
                'dept'      => $task->dept,
                'unitPrice' => $task->unitPrice,
                'workDay'   => 0,
                'cr'        => [],
                'other'     => [],
            ];

            $this->accountList[$task->account] = $task->account;
        }
    }

    /**
     * 考勤数据
     * @param $begin
     * @param $end
     * @param $account
     * @return void
     */
    private function makeAttendData($begin = 0, $end = 0, $account = '')
    {
        if (!$this->res)
        {
            return;
        }

        $this->loadModel('attend');
        $data       = [];
        $attendList = $this->dao->select('date, account, signIn, signOut')->from(TABLE_ATTEND)
            ->where('account')->in($this->accountList)
            ->andWhere('date')->between($begin, $end)
            ->beginIF($account)->andWhere('account')->eq($account)->fi()
            ->fetchAll();
        if ($attendList)
        {
            foreach ($attendList as $item)
            {
                $key = "{$item->account}-{$item->date}";

                $item->over_hours   = null;
                $item->over_status  = null;
                $item->leave_hours  = null;
                $item->leave_status = null;

                $data[$key] = $item;
            }
        }

        $overList = $this->dao->select('createdBy account, begin date, hours over_hours, status over_status')->from(TABLE_OVERTIME)
            ->where('createdBy')->in($this->accountList)
            ->andWhere('begin')->between($begin, $end)
            ->beginIF($account)->andWhere('createdBy')->eq($account)->fi()
            ->fetchAll();
        if ($overList)
        {
            foreach ($overList as $item)
            {
                $key = "{$item->account}-{$item->date}";
                if (isset($data[$key]))
                {
                    $data[$key]->over_hours  = $item->over_hours;
                    $data[$key]->over_status = $item->over_status;
                }
            }
        }

        // $leaveList = $this->dao->select('createdBy account, begin date, hours leave_hours, status leave_status')->from(TABLE_LEAVE)
        //     ->where('createdBy')->in($this->accountList)
        //     ->andWhere('begin')->between($begin, $end)
        //     ->beginIF($account)->andWhere('createdBy')->eq($account)->fi()
        //     ->fetchAll();
        // if($leaveList)
        // {
        //     foreach ($leaveList as $item)
        //     {
        //         $key = "{$item->account}-{$item->date}";
        //         if(isset($data[$key]))
        //         {
        //             $data[$key]->leave_hours = $item->leave_hours;
        //             $data[$key]->leave_status = $item->leave_status;
        //         }
        //     }
        // }

        if ($data)
        {
            foreach ($data as $attend)
            {
                if (isset($this->res[$attend->account]))
                {
                    $signInLimit  = strtotime($attend->date . ' ' . $this->config->attend->signInLimit);
                    $signOutLimit = strtotime($attend->date . ' ' . $this->config->attend->signOutLimit);
                    $worktime     = 0;

                    //上下班打卡时间点不能为空，并且打卡时间要在工作时间范围内
                    if (!empty($attend->signIn) && !empty($attend->signOut) && $attend->signIn < $signOutLimit && $attend->signOut > $signInLimit)
                    {
                        $shour = strtotime($attend->date . ' ' . $attend->signIn);
                        $ehour = strtotime($attend->date . ' ' . $attend->signOut);

                        $shour = max($signInLimit, $shour);
                        $ehour = min($signOutLimit, $ehour);

                        $worktime += ($ehour - $shour);
                    }

                    //加班时间
                    $overtime = 0;
                    if ($attend->over_status == 'pass')
                    {
                        $overtime = $attend->over_hours * 3600;
                    }

                    //请假时间
                    $leavetime = 0;
                    // if ($attend->leave_status == 'pass')
                    // {
                    //     $leavetime = $attend->leave_hours * 3600;
                    // }

                    $worktime += $overtime;
                    $worktime -= $leavetime;

                    $this->res[$attend->account]['workDay'] += $this->formatNumber($worktime / ($signOutLimit - $signInLimit), 2);
                }
            }
        }
    }

    /**
     * 任务数据
     * @param $begin
     * @param $end
     * @param $account
     * @param $product
     * @param $project
     * @param $dept
     * @param $cr
     * @param $status
     * @return void
     */
    private function makeTaskData($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '')
    {
        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $accountList = implode(',', array_map(static function ($val)
        {
            return "'{$val}'";
        }, $this->accountList));

        $sday = date('Y-m-d', $stm);
        $eday = date('Y-m-d', $etm - 1);

        $sdate = date('Y-m-d H:i:s', $stm);
        $edate = date('Y-m-d H:i:s', $etm - 1);

        /**
         * estStarted 计划开始时间
         * deadline 计划结束时间
         * realStarted 实际开始时间
         * finishedDate 实际完成时间
         */

        $taskList = $this->dao->select('t1.id, t1.parent, t1.name, t1.mode, t1.assignedTo, t0.account, t1.CRIAP cr, t1.Application product, t1.`Group`, t1.status, t1.subStatus, t0.consumed')
            ->from(TABLE_TASK)->alias('t1')
            ->leftJoin(TABLE_EFFORT)->alias('t0')->on("t0.objectID = t1.id")
            //->leftJoin(TABLE_TASKTEAM)->alias('t3')->on("t3.task = t1.id and t1.mode = 'multi'")
            ->where("((t0.objectType = 'task' and t0.date between '{$sday}' and '{$eday}') or (t1.status in ('wait', 'cancel') and t1.estStarted <= '{$eday}' and t1.deadline >= '{$sday}') or (t1.status in ('doing', 'pause') and t1.realStarted <= '{$edate}' and t1.deadline >= '{$sday}') or (t1.status = 'done' and t1.realStarted <= '{$edate}' and t1.finishedDate >= '{$sdate}'))")
            ->beginIF($accountList)->andWhere("(t1.assignedTo in({$accountList}) or (t0.`account` in ({$accountList})))")->fi()
            ->andWhere('t1.CRIAP')->ne('')
            ->beginIF($cr)->andWhere('t1.CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('t1.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t1.Application')->eq($product)->fi()
            ->beginIF($group)->andWhere('t1.Group')->eq($group)->fi()
            ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            ->beginIF($subStatus)->andWhere('t1.subStatus')->in(explode(',', $subStatus))->fi()
            ->beginIF($taskName)->andWhere('t1.name')->like("%{$taskName}%")->fi()
            ->andWhere('t1.deleted')->eq(0)
            ->fetchAll();

        $parent = array_unique(array_column($taskList, 'parent'));

        if ($taskList)
        {
            foreach ($taskList as $task)
            {
                if (empty($task->account))
                {
                    $task->account = $task->assignedTo;
                }

                //父任务不显示
                if (in_array($task->id, $parent))
                {
                    continue;
                }

                //多人任务完成后，要特殊处理
                // if ($task->mode == 'multi' && $task->status == 'done' && !empty($task->assignedTo))
                // {
                //     $task->account = $task->assignedTo;
                // }

                if (!isset($this->res[$task->account]))
                {
                    continue;
                }

                if (!isset($this->res[$task->account]['cr'][$task->cr]))
                {
                    $this->res[$task->account]['cr'][$task->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                if (!isset($this->res[$task->account]['cr'][$task->cr]['task'][$task->product]))
                {
                    $this->res[$task->account]['cr'][$task->cr]['task'][$task->product] = [];
                }

                if(! isset($this->res[$task->account]['cr'][$task->cr]['task'][$task->product][$task->id]))
                {
                    $this->res[$task->account]['cr'][$task->cr]['task'][$task->product][$task->id] = [
                        'name'      => $task->name,
                        'group'     => $task->Group,
                        'status'    => $task->status,
                        'subStatus' => $task->subStatus,
                        'consumed'  => 0,
                    ];

                    $this->taskList[$task->id] = $task->id;
                }
                // else
                // {
                //     $this->res[$task->account]['cr'][$task->cr]['task'][$task->product][$task->id]['consumed'] += (int) $task->consumed;
                // }
            }
        }
    }

    /**
     * 任务数据
     * @param $begin
     * @param $end
     * @param $account
     * @param $product
     * @param $project
     * @param $dept
     * @param $cr
     * @param $status
     * @return void
     */
    private function makeTaskConsumed($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '')
    {
        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $accountList = implode(',', array_map(static function ($val)
        {
            return "'{$val}'";
        }, $this->accountList));

        $sday = date('Y-m-d', $stm);
        $eday = date('Y-m-d', $etm - 1);

        $sdate = date('Y-m-d H:i:s', $stm);
        $edate = date('Y-m-d H:i:s', $etm - 1);

        /**
         * estStarted 计划开始时间
         * deadline 计划结束时间
         * realStarted 实际开始时间
         * finishedDate 实际完成时间
         */

        $taskList = $this->dao->select('t1.id, t1.parent, t1.name, t1.mode, t1.assignedTo, t0.account, t1.CRIAP cr, t1.Application product, t1.`Group`, t1.status, t1.subStatus, t0.consumed, t0.id effid')
            ->from(TABLE_TASK)->alias('t1')
            ->leftJoin(TABLE_EFFORT)->alias('t0')->on("t0.objectID = t1.id")
            //->leftJoin(TABLE_TASKTEAM)->alias('t3')->on("t3.task = t1.id and t1.mode = 'multi'")
            ->where("(t0.objectType = 'task' and t0.date between '{$sday}' and '{$eday}')")
            ->beginIF($this->taskList)->andWhere('t1.id')->in($this->taskList)->fi()
            // ->beginIF($accountList)->andWhere("(t1.assignedTo in({$accountList}) or (t0.`account` in ({$accountList})))")->fi()
            // ->andWhere('t1.CRIAP')->ne('')
            // ->beginIF($cr)->andWhere('t1.CRIAP')->like("%{$cr}%")->fi()
            // ->beginIF($project)->andWhere('t1.project')->eq($project)->fi()
            // ->beginIF($product)->andWhere('t1.Application')->eq($product)->fi()
            // ->beginIF($group)->andWhere('t1.Group')->eq($group)->fi()
            // ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            // ->beginIF($subStatus)->andWhere('t1.subStatus')->in(explode(',', $subStatus))->fi()
            // ->beginIF($taskName)->andWhere('t1.name')->like("%{$taskName}%")->fi()
            ->andWhere('t0.deleted')->eq(0)
            ->fetchAll();

        $parent = array_unique(array_column($taskList, 'parent'));

        if ($taskList)
        {
            foreach ($taskList as $task)
            {
                if (empty($task->account))
                {
                    $task->account = $task->assignedTo;
                }

                //父任务不显示
                if (in_array($task->id, $parent))
                {
                    continue;
                }

                if (!isset($this->res[$task->account]))
                {
                    continue;
                }

                if (!isset($this->res[$task->account]['cr'][$task->cr]))
                {
                    continue;
                }

                if (!isset($this->res[$task->account]['cr'][$task->cr]['task'][$task->product]))
                {
                    continue;
                }

                if(!isset($this->res[$task->account]['cr'][$task->cr]['task'][$task->product][$task->id]))
                {
                    continue;
                }

                $this->res[$task->account]['cr'][$task->cr]['task'][$task->product][$task->id]['consumed'] += (float) $task->consumed;

                $this->effortList[$task->effid] = $task->effid;
            }
        }
    }

    /**
     * 用例创建
     * @param $begin
     * @param $end
     * @param $account
     * @param $product
     * @param $project
     * @param $cr
     * @param $state
     * @return void
     */
    private function makeCaseCreateData($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        if (!$this->res)
        {
            return;
        }

        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $caseCreateList = $this->dao->select('openedBy account, CRIAP cr, product')->from(TABLE_CASE)
            ->where('openedBy')->in($this->accountList)
            ->andWhere('openedDate')->between(date('Y-m-d H:i:s', $stm), date('Y-m-d H:i:s', $etm - 1))
            ->andWhere('CRIAP')->ne('')
            ->beginIF($cr)->andWhere('CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('project')->eq($project)->fi()
            ->beginIF($product)->andWhere('product')->eq($product)->fi()
            ->beginIF($account)->andWhere('openedBy')->eq($account)->fi()
            ->fetchAll();

        if ($caseCreateList)
        {
            foreach ($caseCreateList as $case)
            {
                if (!isset($this->res[$case->account]))
                {
                    continue;
                }

                if (!isset($this->res[$case->account]['cr'][$case->cr]))
                {
                    if ($taskName || $status || $subStatus)
                    {
                        continue;
                    }

                    $this->res[$case->account]['cr'][$case->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                $this->res[$case->account]['cr'][$case->cr]['testCaseCreate'] += 1;
            }
        }
    }

    /**
     * 用例执行
     * @param $begin
     * @param $end
     * @param $account
     * @param $product
     * @param $project
     * @param $cr
     * @return void
     */
    private function makeCaseRunData($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        if (!$this->res)
        {
            return;
        }

        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $caseRunList = $this->dao->select('t1.`case`, t1.lastRunner account, t2.product, t2.CRIAP cr')->from(TABLE_TESTRESULT)->alias('t1')
            ->leftJoin(TABLE_CASE)->alias('t2')->on('t1.`case` = t2.id')
            ->where('t1.lastRunner')->in($this->accountList)
            ->andWhere('t1.date')->between(date('Y-m-d H:i:s', $stm), date('Y-m-d H:i:s', $etm - 1))
            ->andWhere('t2.CRIAP')->ne('')
            ->beginIF($cr)->andWhere('t2.CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('t2.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t2.product')->eq($product)->fi()
            ->beginIF($account)->andWhere('t1.lastRunner')->eq($account)->fi()
            ->groupBy('t1.`case`, t1.lastRunner')
            ->fetchAll();

        if ($caseRunList)
        {
            foreach ($caseRunList as $case)
            {
                if (!isset($this->res[$case->account]))
                {
                    continue;
                }

                if (!isset($this->res[$case->account]['cr'][$case->cr]))
                {
                    if ($taskName || $status || $subStatus)
                    {
                        continue;
                    }

                    $this->res[$case->account]['cr'][$case->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                $this->res[$case->account]['cr'][$case->cr]['testCaseExec'] += 1;
            }
        }
    }

    /**
     * 缺陷数据
     * @param $begin
     * @param $end
     * @param $account
     * @param $product
     * @param $project
     * @param $cr
     * @return void
     */
    private function makeBugData($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        if (!$this->res)
        {
            return;
        }

        $stm = strtotime($begin);
        $etm = strtotime($end) + 86400;

        $bugCreateList = $this->dao->select('openedBy account, CRIAP cr, product')->from(TABLE_BUG)
            ->where('openedBy')->in($this->accountList)
            ->andWhere('openedDate')->between(date('Y-m-d H:i:s', $stm), date('Y-m-d H:i:s', $etm - 1))
            ->andWhere('CRIAP')->ne('')
            ->beginIF($cr)->andWhere('CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('project')->eq($project)->fi()
            ->beginIF($product)->andWhere('product')->eq($product)->fi()
            ->beginIF($account)->andWhere('openedBy')->eq($account)->fi()
            ->fetchAll();

        if ($bugCreateList)
        {
            foreach ($bugCreateList as $bug)
            {
                if (!isset($this->res[$bug->account]))
                {
                    continue;
                }

                if (!isset($this->res[$bug->account]['cr'][$bug->cr]))
                {
                    if ($taskName || $status || $subStatus)
                    {
                        continue;
                    }

                    $this->res[$bug->account]['cr'][$bug->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                $this->res[$bug->account]['cr'][$bug->cr]['bug'] += 1;
            }
        }
    }

    private function makeCaseConsumed($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        if (!$this->res)
        {
            return;
        }

        $caseConsumedList = $this->dao->select('t1.id, t1.account, t2.CRIAP cr, t2.product, t1.consumed')->from(TABLE_EFFORT)->alias('t1')
            ->leftJoin(TABLE_CASE)->alias('t2')->on('t1.objectID = t2.id')
            ->where('t1.account')->in($this->accountList)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.date')->between($begin, $end)
            ->andWhere('t1.objectType = "testcase"')
            ->andWhere('t2.CRIAP')->ne('')
            ->beginIF($cr)->andWhere('t2.CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('t2.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t2.product')->eq($product)->fi()
            ->beginIF($account)->andWhere('t1.account')->eq($account)->fi()
            ->fetchAll();

        if ($caseConsumedList)
        {
            foreach ($caseConsumedList as $effort)
            {
                if (!isset($this->res[$effort->account]))
                {
                    continue;
                }

                if (!isset($this->res[$effort->account]['cr'][$effort->cr]))
                {
                    if ($taskName || $status || $subStatus)
                    {
                        continue;
                    }

                    $this->res[$effort->account]['cr'][$effort->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                $this->res[$effort->account]['cr'][$effort->cr]['effort'][$effort->id] = [
                    'consumed' => $effort->consumed,
                ];

                $this->effortList[$effort->id] = $effort->id;
            }
        }
    }

    private function makeBugConsumed($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        if (!$this->res)
        {
            return;
        }

        $bugConsumedList = $this->dao->select('t1.id, t1.account, t2.CRIAP cr, t2.product, t1.consumed')->from(TABLE_EFFORT)->alias('t1')
            ->leftJoin(TABLE_BUG)->alias('t2')->on('t1.objectID = t2.id')
            ->where('t1.account')->in($this->accountList)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.date')->between($begin, $end)
            ->andWhere('t1.objectType = "bug"')
            ->andWhere('t2.CRIAP')->ne('')
            ->beginIF($cr)->andWhere('t2.CRIAP')->like("%{$cr}%")->fi()
            ->beginIF($project)->andWhere('t2.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t2.product')->eq($product)->fi()
            ->beginIF($account)->andWhere('t1.account')->eq($account)->fi()
            ->fetchAll();

        if ($bugConsumedList)
        {
            foreach ($bugConsumedList as $effort)
            {
                if (!isset($this->res[$effort->account]))
                {
                    continue;
                }

                if (!isset($this->res[$effort->account]['cr'][$effort->cr]))
                {
                    if ($taskName || $status || $subStatus)
                    {
                        continue;
                    }

                    $this->res[$effort->account]['cr'][$effort->cr] = [
                        'task'           => [],
                        'effort'         => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ];
                }

                $this->res[$effort->account]['cr'][$effort->cr]['effort'][$effort->id] = [
                    'consumed' => $effort->consumed,
                ];

                $this->effortList[$effort->id] = $effort->id;
            }
        }
    }

    private function makeOtherConsumed($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $cr = '', $status = '', $subStatus = '', $taskName = '')
    {
        $otherConsumedList = $this->dao->select('t1.id, t1.account, t1.consumed, t2.realname, t2.dept, t2.unitPrice')->from(TABLE_EFFORT)->alias('t1')
            ->leftJoin(TABLE_USER)->alias('t2')->on('t1.account = t2.account')
            ->where('t1.account')->in($this->accountList)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.date')->between($begin, $end)
            ->beginIF($project)->andWhere('t1.project')->eq($project)->fi()
            ->beginIF($product)->andWhere('t1.product')->eq($product)->fi()
            ->beginIF($account)->andWhere('t1.account')->eq($account)->fi()
            ->fetchAll();

        if ($otherConsumedList)
        {
            foreach ($otherConsumedList as $effort)
            {
                if(isset($this->effortList[$effort->id]))
                {
                    continue;
                }

                if (!isset($this->res[$effort->account]))
                {
                    $this->res[$effort->account] = [
                        'account'   => $effort->account,
                        'realname'  => $effort->realname,
                        'dept'      => $effort->dept,
                        'unitPrice' => $effort->unitPrice,
                        'workDay'   => 0,
                        'cr'        => [],
                        'other'     => [],
                    ];
                }


                $this->res[$effort->account]['other'][$effort->id] = [
                    'consumed' => $effort->consumed,
                ];

                $this->effortList[$effort->id] = $effort->id;
            }
        }
    }

    private function formatCostProducedResult()
    {
        global $app;
        $app->loadConfig('execution');

        foreach ($this->res as $account => &$accountInfo)
        {
            if (!$accountInfo['cr'])
            {
                $accountInfo['cr'] = [
                    0 => [
                        'task'           => [],
                        'effort'         => [],
                        'other'          => [],
                        'testCaseCreate' => 0,
                        'testCaseExec'   => 0,
                        'bug'            => 0,
                    ],
                ];
            }

            $accountInfo['otherInputHour'] = array_sum(array_column($accountInfo['other'], 'consumed'));
            $accountInfo['otherInputDay'] = $this->formatNumber($accountInfo['otherInputHour'] / ($this->config->execution->defaultWorkhours ?? 8), 2);

            foreach ($accountInfo['cr'] as $cr => &$crinfo)
            {
                if (!$crinfo['task'])
                {
                    $crinfo['task'] = [
                        0 => [
                            0 => [
                                'name'      => '',
                                'group'     => '',
                                'status'    => '',
                                'subStatus' => '',
                                'consumed'  => 0,
                            ],
                        ],
                    ];
                }

                $taskConsumed = 0;
                foreach ($crinfo['task'] as $pr => $taskList)
                {
                    $taskConsumed += array_sum(array_column($taskList, 'consumed'));
                }

                $consumed = 0;
                $consumed += $taskConsumed;
                $consumed += array_sum(array_column($crinfo['effort'], 'consumed'));

                $this->res[$account]['cr'][$cr]['inputHour'] = $consumed;
                $this->res[$account]['cr'][$cr]['inputDay']  = $this->formatNumber($consumed / ($this->config->execution->defaultWorkhours ?? 8), 2);
            }
        }
    }

    private function formatNumber($number, $precision = 0)
    {
        return round($number, $precision);

        // $pow = 1;
        // if($precision)
        // {
        //     $pow = pow(10, $precision);
        // }
        //
        // return floor($number * $pow) / $pow;
    }
}
