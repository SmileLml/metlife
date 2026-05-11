<?php
/**
 * The control file of weekly module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2025 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Shujie Tian <tianshujie@chandao.com>
 * @package     reporttemplate
 * @link        https://www.zentao.net
 */
class myWeekly extends weekly
{
    /**
     * 报告列表。
     * Report list.
     *
     * @param  int        $projectID
     * @param  string     $browseType
     * @param  int|string $param
     * @param  string     $orderBy
     * @param  int        $recTotal
     * @param  int        $recPerPage
     * @param  int        $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $browseType = '', $param = 0, $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->loadModel('reporttemplate');
        if(empty($this->config->reporttemplate->builtInScopeMaps)) $this->weekly->addBuiltinWeeklyTemplate();

        $projectID  = $this->loadModel('project')->setMenu($projectID);
        $moduleID   = $this->getModuleIDForBrowse($projectID, $browseType, $param);
        $browseType = $browseType ? strtolower($browseType) : 'all';

        if($browseType == 'bymodule' && $this->session->weeklyBrowseType == 'bysearch') $this->session->set('weeklyBrowseType', 'all');
        if($browseType != 'bymodule') $this->session->set('weeklyBrowseType', $browseType);

        /* Build the search form. */
        $actionURL = $this->createLink('weekly', 'browse', "projectID=$projectID&browseType=bysearch&queryID=myQueryID");
        $queryID   = ($browseType == 'bysearch') ? (int)$param : 0;
        $this->weekly->buildSearchForm($queryID, $actionURL);

        $moduleTree = $this->weekly->getModuleTree($projectID, $browseType);
        $reports    = $browseType == 'bysearch' ? $this->weekly->getBySearch($projectID, $queryID, $orderBy) : $this->weekly->getList($projectID, $browseType, $moduleID, $orderBy);
        $reports    = $this->loadModel('doc')->filterPrivDocs($reports, 'projectReport');

        $this->app->loadClass('pager', true);
        $pager   = pager::init(count($reports), $recPerPage, $pageID);
        $reports = array_chunk($reports, $pager->recPerPage);

        $this->view->title      = $this->lang->weekly->browse;
        $this->view->projectID  = $projectID;
        $this->view->project    = $this->project->fetchByID($projectID);
        $this->view->browseType = $browseType == 'bymodule' && empty($param) ? 'all' : $browseType;
        $this->view->param      = $param;
        $this->view->moduleID   = isset($moduleTree[$moduleID]) ? $moduleID : 0;
        $this->view->orderBy    = $orderBy;
        $this->view->pager      = $pager;
        $this->view->reports    = isset($reports[$pageID - 1]) ? $reports[$pageID - 1] : current($reports);
        $this->view->moduleTree = array_values($moduleTree);
        $this->display();
    }

    /**
     * 获取模块ID。
     * Get module ID.
     *
     * @param  int        $projectID
     * @param  string     $browseType
     * @param  int|string $param
     * @access public
     * @return int|string
     */
    public function getModuleIDForBrowse($projectID, $browseType, $param)
    {
        if($browseType == '') return 0;
        if($this->cookie->preProjectID != $projectID) helper::setcookie('weeklyModule', '0');
        helper::setcookie('preProjectID', (string)$projectID);
        if($browseType == 'bymodule') helper::setcookie('weeklyModule',  (string)$param);

        $moduleID = $browseType == 'bysearch' ? 0 : $param;
        if(!in_array($browseType, array('bymodule', 'bysearch'))) $moduleID = $this->cookie->weeklyModule ? $this->cookie->weeklyModule : 0;
        return $moduleID;
    }
}
