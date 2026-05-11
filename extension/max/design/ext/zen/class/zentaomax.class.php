<?php
class zentaomaxDesignZen extends designZen
{
    /**
     * 设置设计导航。
     * Set design menu.
     *
     * @param  int    $projectID
     * @param  int    $productID
     * @param  string $type
     * @access public
     * @return void
     */
    public function setMenu($projectID, $productID = 0, $type = '')
    {
        $project = $this->loadModel('project')->getByID($projectID);
        if(empty($project)) return;

        if(in_array($project->model,  array('waterfall', 'ipd'))) $typeList = 'typeList';
        if($project->model == 'waterfallplus') $typeList = 'plusTypeList';
        if(!isset($typeList)) return;

        $designDeliverables = $this->dao->select('t1.*')->from(TABLE_DELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_MODULE)->alias('t2')->on('t1.module=t2.id')
            ->where('t2.root')->eq($project->workflowGroup)
            ->andWhere('t2.extra')->eq('design')
            ->orderBy('t1.id_asc')
            ->fetchAll();

        $this->lang->design->{$typeList} = array();
        foreach($designDeliverables as $deliverable) $this->lang->design->{$typeList}[$deliverable->id] = $deliverable->name;

        parent::setMenu($projectID, $productID, $type);
    }
}
