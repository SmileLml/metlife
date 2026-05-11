<?php
/**
 * The model file of reviewcl module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     reviewcl
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class reviewclModel extends model
{
    /**
     * 创建一条检查清单。
     * Create a reviewcl.
     *
     * @param  string   $groupID
     * @access public
     * @return bool|int
     */
    public function create($groupID)
    {
        $now = helper::now();
        $reviewcl = fixer::input('post')
            ->setDefault('createdBy', $this->app->user->account)
            ->setDefault('createdDate', $now)
            ->setDefault('workflowGroup', $groupID)
            ->get();

        $this->dao->insert(TABLE_REVIEWCL)->data($reviewcl)->autoCheck()->batchCheck($this->config->reviewcl->create->requiredFields, 'notempty')->exec();
        if(dao::isError()) return false;

        $reviewclID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('reviewcl', $reviewclID, 'Opened');
        return $reviewclID;
    }

    /**
     * 批量新建检查清单。
     * Batch create reviewcls.
     *
     * @param  int    $groupID
     * @access public
     * @return bool
     */
    public function batchCreate($groupID)
    {
        $data = fixer::input('post')->get();

        foreach($data->titles as $index => $title)
        {
            if(empty($title)) continue;
            if(empty($data->objects[$index])) dao::$errors['message'] = sprintf($this->lang->error->notempty, $this->lang->reviewcl->object);
        }

        if(dao::isError()) return false;

        $reviewcl = new stdclass();
        $reviewcl->workflowGroup = $groupID;
        $reviewcl->createdBy   = $this->app->user->account;
        $reviewcl->createdDate = helper::now();

        $this->loadModel('action');
        foreach($data->titles as $i => $title)
        {
            if(!trim($title)) continue;

            $reviewcl->object   = $data->objects[$i];
            $reviewcl->category = $data->categories[$i];
            $reviewcl->title    = $title;
            $this->dao->insert(TABLE_REVIEWCL)->data($reviewcl)->autoCheck()->batchCheck($this->config->reviewcl->create->requiredFields, 'notempty')->exec();

            $reviewclID = $this->dao->lastInsertID();
            $this->action->create('reviewcl', $reviewclID, 'Opened');
        }

        return true;
    }

    /**
     * Update a reviewcl.
     *
     * @param  int    $reviewclID
     * @access public
     * @return bool
     */
    public function update($reviewclID = 0)
    {
        $oldReviewcl = $this->getByID($reviewclID);
        $reviewcl = fixer::input('post')
            ->add('editedBy', $this->app->user->account)
            ->add('editedDate', helper::now())
            ->get();

        $this->dao->update(TABLE_REVIEWCL)->data($reviewcl)->autoCheck()->batchCheck($this->config->reviewcl->edit->requiredFields, 'notempty')->where('id')->eq($reviewclID)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldReviewcl, $reviewcl);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('reviewcl', $reviewclID, 'Edited');
            $this->action->logHistory($actionID, $changes);
        }

        return true;
    }

    /**
     * 获取检查清单列表。
     * Get reviewcl list.
     *
     * @param  int     $groupID
     * @param  string  $browseType
     * @param  int     $param
     * @param  string  $orderBy
     * @param  ?object $pager
     * @access public
     * @return array
     */
    public function getList($groupID, $browseType = 'all', $param = 0, $orderBy = 'id_desc', $pager = null)
    {
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature($groupID, 'deliverable');
        $hasBaseline    = $this->workflowgroup->hasFeature($groupID, 'cm');
        return $this->dao->select('t1.*')->from(TABLE_REVIEWCL)->alias('t1')
            ->leftJoin(TABLE_APPROVALFLOWOBJECT)->alias('t2')->on('t1.object = t2.id')
            ->where('t1.deleted')->eq(0)
            ->andWhere('t1.workflowGroup')->eq($groupID)
            ->andWhere('t1.category')->ne('OUTPUT')
            ->beginIF(!$hasDeliverable)->andWhere('t2.objectType')->ne('deliverable')->fi()
            ->beginIF(!$hasBaseline)->andWhere('t2.extra')->ne('baseline')->fi()
            ->beginIF($browseType == 'byreview')->andWhere('t1.object')->eq($param)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');
    }

    /**
     * 根据ID列表获取检查清单。
     * Get reviewcl by list.
     *
     * @param  string|array $idList
     * @access public
     * @return array
     */
    public function getByList($idList)
    {
        return $this->dao->select('id, title')->from(TABLE_REVIEWCL)
            ->where('deleted')->eq(0)
            ->andWhere('id')->in($idList)
            ->fetchPairs();
    }

    /**
     * 根据ID获取检查清单信息。
     * Get a reviewcl by id.
     *
     * @param  int          $reviewclID
     * @access public
     * @return object|false
     */
    public function getByID($reviewclID)
    {
        return $this->dao->select('*')->from(TABLE_REVIEWCL)->Where('id')->eq($reviewclID)->fetch();
    }

    /**
     * 获取评审过程的树状结构。
     * Get process category and process tree.
     *
     * @param  int    $groupID
     * @param  array    $reviewPairs
     * @access public
     * @return array
     */
    public function getTree($groupID, $reviewPairs)
    {
        $items = array();
        foreach($reviewPairs as $id => $reviewName)
        {
            $item = new stdclass();

            $item->id     = $id;
            $item->parent = 0;
            $item->name   = $reviewName;
            $item->url    = helper::createLink('reviewcl', 'browse', "groupID={$groupID}&browseType=byreview&param={$id}");
            $items[$id]   = $item;
        }

        return $items;
    }

    /**
     * 获取流程下的检查单分类。
     * Get categories.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getCategories($groupID)
    {
        $type = $groupID . 'CategoryList';
        if(!empty($this->lang->reviewcl->$type))
        {
            $categories = $this->lang->reviewcl->$type;
        }
        else
        {
            $group        = $this->fetchByID($groupID, 'workflowgroup');
            $categoryType = !empty($group->projectModel) && $group->projectModel == 'waterfallplus' ? 'waterfallplusCategoryList' : 'waterfallCategoryList';
            $categories   = $this->lang->reviewcl->{$categoryType};
        }
        return $categories;
    }

    /**
     * 检查按钮操作权限。
     * Judge button if can clickable.
     *
     * @param  object $review
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($reviewcl, $action)
    {
        $action = strtolower($action);

        if(!empty($reviewcl->deleted)) return false;
        if($action == 'browse')  return !empty($reviewcl->flow);
        return true;
    }

    /**
     * 获取具体评审的检查清单列表。
     * Get reviewcl list.
     *
     * @param  object  $review
     * @param  int     $groupID
     * @access public
     * @return array
     */
    public function getListByReview($review, $groupID)
    {
        $objectID = $this->dao->select('id')->from(TABLE_APPROVALFLOWOBJECT)
            ->where('root')->eq($groupID)
            ->beginIF($review->type != 'projectchange')->andWhere('objectType')->eq($review->type)->fi()
            ->beginIF($review->type == 'projectchange')->andWhere('objectType')->eq('change')->fi()
            ->beginIF(in_array($review->type, array('deliverable', 'decision')))->andWhere('objectID')->eq($review->category)->fi()
            ->fetch('id');

        if(!$objectID) return array();

        return $this->dao->select('*')->from(TABLE_REVIEWCL)
            ->where('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($groupID)
            ->andWhere('object')->eq($objectID)
            ->fetchAll('id');
    }
}
