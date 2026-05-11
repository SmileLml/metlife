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
     * 创建报告。
     * Create report.
     *
     * @param  int    $projectID
     * @param  string $module
     * @param  int    $templateID
     * @access public
     * @return void
     */
    public function create($projectID = 0, $module = '', $templateID = 0)
    {
        if($_POST)
        {
            $now  = helper::now();
            $data = form::data($this->config->weekly->form->create)
                ->setDefault('project', $projectID)
                ->setDefault('template', $templateID)
                ->setDefault('addedBy', $this->app->user->account)
                ->setDefault('addedDate', $now)
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', $now)
                ->setIF($this->post->acl == 'open', 'groups', '')
                ->setIF($this->post->acl == 'open', 'users', '')
                ->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $reportID = $this->weekly->create($data);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('weekly', $reportID, 'created');
            if($this->viewType == 'json') return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'id' => $reportID));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => $this->createLink('weekly', 'edit', "docID={$reportID}")));
        }

        $this->view->title   = $this->lang->weekly->create;
        $this->view->users   = $this->loadModel('user')->getPairs('nocode|noclosed');
        $this->view->groups  = $this->loadModel('group')->getPairs();
        $this->view->module  = $module;
        $this->view->modules = $this->weekly->getModulePairs($projectID);
        $this->display('weekly', 'ajaxSetBasic');
    }
}
