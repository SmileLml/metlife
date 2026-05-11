<?php
class zentaomaxWorkflowgroup extends workflowgroupModel
{
    /**
     * 获取流程概览数据。
     * Get workflow report.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getReport($groupID)
    {
        $processList = $this->dao->select('t1.name AS pname, t1.id AS pid, t1.module, t2.name AS aname, t2.id AS aid, t2.optional')->from(TABLE_PROCESS)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.id = t2.process')
            ->where('t1.deleted')->eq('0')
            ->beginIF($groupID)->andWhere('t1.workflowGroup')->eq($groupID)->fi()
            ->orderBy('t1.order_asc, t2.order_asc')
            ->fetchAll();

        $hasDeliverable   = $this->hasFeature($groupID, 'deliverable');
        $hasAuditplan     = $this->hasFeature($groupID, 'auditplan');
        $deliverableGroup = array();
        $reviewclCount    = array();
        $auditclCount     = array();
        if($hasDeliverable)
        {
            $deliverableGroup = $this->dao->select('t1.activity, t1.id, t1.name, t1.trimmable, t2.id AS aid, t3.name AS flowName')->from(TABLE_DELIVERABLE)->alias('t1')
                ->leftJoin(TABLE_APPROVALFLOWOBJECT)->alias('t2')->on('t1.id = t2.objectID and t2.objectType = "deliverable"')
                ->leftJoin(TABLE_APPROVALFLOW)->alias('t3')->on('t2.flow = t3.id')
                ->where('t1.workflowGroup')->eq($groupID)
                ->andWhere('t1.deleted')->eq('0')
                ->fetchGroup('activity', 'id');

            $reviewclCount = $this->dao->select('object, COUNT(id) AS count')->from(TABLE_REVIEWCL)
                ->where('workflowGroup')->eq($groupID)
                ->andWhere('deleted')->eq('0')
                ->groupBy('object')
                ->fetchPairs();
        }

        if($hasAuditplan)
        {
            $auditclCount = $this->dao->select('objectID, COUNT(id) AS count')->from(TABLE_AUDITCL)
                ->where('workflowGroup')->eq($groupID)
                ->andWhere('deleted')->eq('0')
                ->andWhere('objectType')->eq('activity')
                ->groupBy('objectID')
                ->fetchPairs();
        }

        $modulePairs = $this->dao->select('id, name')->from(TABLE_MODULE)
            ->where('deleted')->eq('0')
            ->andWhere('type')->eq('process')
            ->andWhere('root')->eq($groupID)
            ->fetchPairs();

        $report = array();
        foreach($processList as $process)
        {
            $module       = zget($modulePairs, $process->module, '');
            $auditcl      = zget($auditclCount, $process->aid, 0);
            $deliverables = zget($deliverableGroup, $process->aid, array());

            foreach($deliverables as $deliverable)
            {
                $deliverable->reviewclCount = zget($reviewclCount, $deliverable->aid, 0);
            }

            $process->moduleName   = $module;
            $process->auditclCount = $auditcl;
            $process->deliverables = $deliverables;
            $report[$process->module][$process->pid][$process->aid] = $process;
        }

        return $report;
    }
}