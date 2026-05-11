<?php
class myWeekly extends weekly
{
    /**
     * 设置文档内容。
     * Set doc content.
     *
     * @param  int    $reportID
     * @param  int    $version
     * @access public
     * @return void
     */
    public function ajaxSetContent($reportID = 0, $version = 0)
    {
        if($_POST)
        {
            $content = fixer::input('post')->stripTags('content')->get('content');
            $this->dao->update(TABLE_DOCCONTENT)->set('content')->eq($content)->where('doc')->eq($reportID)->andWhere('version')->eq($version)->exec();

            return $this->send(array('result' => 'success'));
        }
    }
}
