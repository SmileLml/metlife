<?php
class zentaomaxBlockZen extends blockZen
{
    /**
     * 打印测试单区块。
     * Print testtask block.
     *
     * @params object $block
     * @access public
     * @return void
     */
    public function printTesttaskBlock($block)
    {
        parent::printTesttaskBlock($block);


        $this->app->loadClass('pager', $static = true);
        $count = isset($block->params->count) ? (int)$block->params->count : 0;
        $pager = pager::init(0, $count , 1);
        $type = 'all,' . ($block->params->type == 'all' ? 'totalstatus' : $block->params->type);
        $this->view->testtasks = $this->loadModel('testtask')->getProductTasks(0, 'all', $type, '', '', 'id_desc', $pager);
    }

    /**
     * 打印敏捷项目的测试统计区块。
     * Print srcum test block.
     *
     * @param  object $block
     * @access public
     * @return void
     */
    public function printScrumTestBlock($block)
    {
        parent::printTesttaskBlock($block);

        $count  = zget($block->params, 'count', 10);
        $status = isset($block->params->type)  ? $block->params->type : 'wait';

        $this->app->loadClass('pager', $static = true);
        $count = isset($block->params->count) ? (int)$block->params->count : 0;
        $pager = pager::init(0, $count , 1);
        $this->view->testtasks = $this->loadModel('testtask')->getProjectTasks($this->session->project, 0, 'id_desc', $pager, $status);
    }
}
