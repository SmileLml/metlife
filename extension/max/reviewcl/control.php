<?php
/**
 * The control file of reviewcl module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     reviewcl
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class reviewcl extends control
{
    public function __construct($module = '', $method = '')
    {
        parent::__construct($module, $method);
        $this->loadModel('baseline');
    }

    /**
     * 展示检查清单列表。
     * Browse reviewcls.
     *
     * @param  string $groupID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($groupID, $browseType = 'all', $param = 0, $orderBy = 'object_asc,category_asc,id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        /* Init pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = new pager(0, $recPerPage, $pageID);

        $this->view->title       = $this->lang->reviewcl->browse;
        $this->view->reviewcls   = $this->reviewcl->getList($groupID, $browseType, $param, $orderBy, $pager);
        $this->view->groupID     = $groupID;
        $this->view->browseType  = $browseType;
        $this->view->param       = $param;
        $this->view->orderBy     = $orderBy;
        $this->view->pager       = $pager;
        $this->view->reviewPairs = $this->loadModel('review')->getReviewFlowPairs($groupID);
        $this->view->users       = $this->loadModel('user')->getPairs('noclosedo|noletter');
        $this->view->moduleTree  = $this->reviewcl->getTree($groupID, $this->view->reviewPairs);
        $this->view->moduleID    = $browseType == 'byreview' ? $param : 0;
        $this->view->categories  = $this->reviewcl->getCategories($groupID);
        $this->display();
    }

    /**
     * 配置检查单分类。
     * Set the category items for the reviewcl.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function setCategory($groupID)
    {
        echo $this->fetch('custom', 'set', "module=reviewcl&field={$groupID}");
    }

    /**
     * 新建检查清单。
     * Create a reviewcl.
     *
     * @param  int    $groupID
     * @param  string $object
     * @access public
     * @return void
     */
    public function create($groupID, $object = '')
    {
        if($_POST)
        {
            $reviewclID = $this->reviewcl->create($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title       = $this->lang->reviewcl->create;
        $this->view->object      = $object;
        $this->view->groupID     = $groupID;
        $this->view->categories  = $this->reviewcl->getCategories($groupID);
        $this->view->reviewPairs = $this->loadModel('review')->getReviewFlowPairs($groupID);
        $this->display();
    }

    /**
     * 批量新建检查清单。
     * Batch create reviewcls.
     *
     * @param  int    $groupID
     * @param  string $object
     * @access public
     * @return void
     */
    public function batchCreate($groupID, $object = '')
    {
        if($_POST)
        {
            $this->reviewcl->batchCreate($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => helper::createLink('reviewcl', 'browse', "groupID={$groupID}")));
        }

        $this->view->title       = $this->lang->reviewcl->batchCreate;
        $this->view->object      = $object;
        $this->view->groupID     = $groupID;
        $this->view->categories  = $this->reviewcl->getCategories($groupID);
        $this->view->reviewPairs = $this->loadModel('review')->getReviewFlowPairs($groupID);
        $this->display();
    }

    /**
     * 编辑检查清单。
     * Edit a reviewcl.
     *
     * @param  int    $reviewclID
     * @access public
     * @return void
     */
    public function edit($reviewclID = 0)
    {
        if($_POST)
        {
            $this->reviewcl->update($reviewclID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $reviewcl = $this->reviewcl->getByID($reviewclID);

        $this->view->title       = $this->lang->reviewcl->edit;
        $this->view->categories  = $this->reviewcl->getCategories($reviewcl->workflowGroup);
        $this->view->reviewPairs = $this->loadModel('review')->getReviewFlowPairs($reviewcl->workflowGroup);
        $this->view->reviewcl    = $reviewcl;
        $this->display();
    }

    /**
     * Delete a reviewcl.
     *
     * @param  int    $reviewclID
     * @access public
     * @return void
     */
    public function delete($reviewclID = 0)
    {
        $this->reviewcl->delete(TABLE_REVIEWCL, $reviewclID);
        return $this->send(array('result' => 'success', 'load' => true));
    }

    /**
     * View a reviewcl.
     *
     * @param  int    $reviewclID
     * @access public
     * @return void
     */
    public function view($reviewclID = 0)
    {
        $reviewcl = $this->reviewcl->getByID($reviewclID);

        $this->view->title       = $this->lang->reviewcl->view;
        $this->view->reviewcl    = $reviewcl;
        $this->view->actions     = $this->loadModel('action')->getList('reviewcl', $reviewclID);
        $this->view->users       = $this->loadModel('user')->getPairs('noclosedo|noletter');
        $this->view->groupID     = $reviewcl->workflowGroup;
        $this->view->categories  = $this->reviewcl->getCategories($reviewcl->workflowGroup);
        $this->view->reviewPairs = $this->loadModel('review')->getReviewFlowPairs($reviewcl->workflowGroup);
        $this->display();
    }
}
