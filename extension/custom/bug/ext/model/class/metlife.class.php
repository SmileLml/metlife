<?php
/**
 * The model file of user module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     user
 * @version     $Id: model.php 5005 2013-07-03 08:39:11Z chencongzhi520@gmail.com $
 * @link        http://www.zentao.net
 */
?>
<?php
class metlifeBug extends bugModel
{
    /**
     * Resolve a bug.
     *
     * @param  object $bug
     * @param  array  $output
     * @access public
     * @return bool
     */
    public function resolve($bug, $output = array())
    {
        $oldBug = $this->getById($bug->id);

        /* Add custom fields: resolvedDuration and resolvedSupplier. */
        $resolvedDate = $bug->resolvedDate;
        $respondDate  = $oldBug->respondDate;
        if(empty($respondDate)) $respondDate = $resolvedDate;
        $bug->resolvedDuration = $this->loadModel('common')->calcWorkDuration($oldBug->openedDate, $resolvedDate);
        if(is_object($bug->resolvedDuration)) $bug->resolvedDuration = '';

        $user = $this->loadModel('user')->getById($this->app->user->account);
        $bug->resolvedSupplier = is_object($user->supplier) ? '' : (string)$user->supplier;
        if(empty($bug->resolvedSupplier)) $bug->resolvedSupplier = '';

        return parent::resolve($bug, $output);
    }


    /**
     * Build bug menu.
     *
     * @param  object $bug
     * @param  string $type
     * @access public
     * @return string
     */
    public function buildOperateMenu($bug, $type = 'view')
    {
        $menu          = '';
        $params        = "bugID=$bug->id";
        $extraParams   = "extras=bugID=$bug->id";
        $misc          = '';
        if($this->app->tab == 'project')   $extraParams .= ",projectID={$bug->project}";
        if($this->app->tab == 'execution') $extraParams .= ",executionID={$bug->execution}";
        $copyParams    = "productID=$bug->product&branch=$bug->branch&$extraParams";
        $convertParams = "productID=$bug->product&branch=$bug->branch&moduleID=0&from=bug&bugID=$bug->id";
        $toStoryParams = "product=$bug->product&branch=$bug->branch&module=0&story=0&execution=0&bugID=$bug->id";

        $menu .= $this->buildMenu('bug', 'confirmBug', $params, $bug, $type, 'ok', '', "iframe", true);
        if($type == 'view' and $bug->status != 'closed') $menu .= $this->buildMenu('bug', 'assignTo', $params, $bug, $type, '', '', "iframe", true);
        if($type == 'browse' and $bug->subStatus != 'New') $misc = 'disabled';
        if($type == 'browse') $menu .= $this->buildMenu('bug', 'respond', $params, $bug, $type, 'search', '', "showinonlybody reloadPage", true, $misc);

        $menu .= $this->buildMenu('bug', 'resolve', $params, $bug, $type, 'checked', '', "iframe showinonlybody", true);
        $menu .= $this->buildMenu('bug', 'close', $params, $bug, $type, '', '', "text-danger iframe showinonlybody", true);
        if($type == 'view') $menu .= $this->buildMenu('bug', 'activate', $params, $bug, $type, '', '', "text-success iframe showinonlybody", true);
        if($type == 'view' && $this->app->tab != 'product')
        {
            $tab   = $this->app->tab == 'qa' ? 'product' : $this->app->tab;
            if($tab == 'product')
            {
                $product = $this->loadModel('product')->getByID($bug->product);
                if(!empty($product->shadow)) $tab = 'project';
            }
            $menu .= $this->buildMenu('bug', 'toStory', $toStoryParams, $bug, $type, $this->lang->icons['story'], '', '', '', "data-app='$tab' id='tostory'", $this->lang->bug->toStory);
            if(common::hasPriv('task', 'create') and !isonlybody()) $menu .= html::a('#toTask', "<i class='icon icon-check'></i><span class='text'>{$this->lang->bug->toTask}</span>", '', "data-app='qa' data-toggle='modal' class='btn btn-link'");
            $menu .= $this->buildMenu('bug', 'createCase', $convertParams, $bug, $type, 'sitemap');
        }
        if($type == 'view')
        {
            $menu .= "<div class='divider'></div>";
            $menu .= $this->buildFlowMenu('bug', $bug, $type, 'direct');
            $menu .= "<div class='divider'></div>";
        }
        $menu .= $this->buildMenu('bug', 'edit', $params, $bug, $type);
        if($this->app->tab != 'product') $menu .= $this->buildMenu('bug', 'create', $copyParams, $bug, $type, 'copy');
        if($type == 'view') $menu .= $this->buildMenu('bug', 'delete', $params, $bug, $type, 'trash', 'hiddenwin', "showinonlybody");

        return $menu;
    }


    /**
     *
     * @param string $module
     * @param object $object
     * @param string $fieldCode
     * @access public
     * @return void
     */
    public function getFlowValue($module, $object, $fieldCode)
    {
        static $fields  = array();
        static $options = array();

        $fieldKey = $module . '_' . $fieldCode;

        if(isset($fields[$fieldKey]))
        {
            $field = $fields[$fieldKey];
        }
        else
        {
            $field = $this->loadModel('workflowfield')->getByField($module, $fieldCode);

            $fields[$fieldKey] = $field;
        }

        if(isset($field->buildin) && $field->buildin == 0)
        {
            if(strpos('select,radio,checkbox,multi-select', $field->control) === false)
            {
                if(isset($object->{$field->field}) && ($field->control == 'date' || $field->control == 'datetime') && helper::isZeroDate($object->{$field->field}))
                {
                    return '';
                }
                else
                {
                    return $object->{$field->field};
                }
            }
            else
            {
                if(isset($options[$fieldKey]))
                {
                    $field->options = $options[$fieldKey];
                }
                else
                {
                    $field->options = $this->loadModel('workflowfield')->getFieldOptions($field);

                    $options[$fieldKey] = $field->options;
                }

                if($field->control == 'multi-select' or $field->control == 'checkbox')
                {
                    $result = '';
                    foreach(explode(',', $object->{$field->field}) as $fieldKey) $result .= zget($field->options, $fieldKey) . ' ';
                    return $result;
                }
                else
                {
                    return zget($field->options, $object->{$field->field});
                }
            }
        }
    }

    /**
     * Generate rows displayed in datatable.
     *
     * @param  array  $bugs
     * @param  array  $branches
     * @param  array  $modulePairs
     * @param  array  $projectPairs
     * @param  array  $plans
     * @param  array  $executions
     * @param  array  $stories
     * @param  array  $tasks
     * @param  array  $users
     * @access public
     * @return array
     */
    public function generateRow($bugs, $branches, $modulePairs, $projectPairs, $plans, $executions, $stories, $tasks, $users)
    {
        $rows         = array();
        $userFields   = array('openedBy', 'assignedTo', 'resolvedBy', 'closedBy', 'lastEditedBy');
        $dateFields   = array('activatedDate', 'openedDate', 'assignedDate', 'deadline', 'resolvedDate', 'closedDate', 'lastEditedDate', 'respondDate', );
        $canViewBug   = common::hasPriv('bug',   'view');
        $canViewCase  = common::hasPriv('case',  'view');
        $canViewTask  = common::hasPriv('task',  'view');
        $canViewStory = common::hasPriv('story', 'view');

        $extendFields = ['respondDuration','resolvedDuration','respondBy','respondDate','respondSupplier','resolvedSupplier'];

        foreach($bugs as $bug)
        {
            $bug->actions = '<div class="c-actions">' . $this->buildOperateMenu($bug, 'browse') . '</div>';

            $severityValue = zget($this->lang->bug->severityList, $bug->severity);
            $severityClass = !is_numeric($severityValue) ? 'label-severity-custom' : 'label-severity';
            $bugSeverity   = !is_numeric($severityValue) ? $severityValue : '';
            $bug->severity = "<div class='c-severity'><span class='{$severityClass}' data-severity='{$bug->severity}' title='{$severityValue}'>{$bugSeverity}</span></div>";

            $bugPri   = zget($this->lang->bug->priList, $bug->pri);
            $bug->pri = $bug->pri ? "<span class='label-pri label-pri-{$bug->pri}' title='{$bugPri}'>{$bugPri}</span>" : '';

            $bugConfirmed   = zget($this->lang->bug->confirmedList, $bug->confirmed);
            $bug->confirmed = "<span class='confirm{$bug->confirmed}' title='{$bugConfirmed}'>{$bugConfirmed}</span>";

            $bugTitle   = '';
            $showBranch = isset($this->config->bug->browse->showBranch) ? $this->config->bug->browse->showBranch : 1;
            if($showBranch && !empty($branches[$bug->branch])) $bugTitle .= "<span class='label label-outline label-badge' title={$branches[$bug->branch]}>{$branches[$bug->branch]}</span> ";
            if($bug->module && !empty($modulePairs[$bug->module])) $bugTitle .= "<span class='label label-gray label-badge'>{$modulePairs[$bug->module]}</span> ";
            $bugTitle .= $canViewBug ? html::a(helper::createLink('bug', 'view', "bugID={$bug->id}"), $bug->title, null, "style='color: {$bug->color}' data-app={$this->app->tab}") : "<span style='color: {$bug->color}'>{$bug->title}</span>";
            if($bug->case)
            {
                $bugCase   = "[{$this->lang->testcase->common}#{$bug->case}]";
                $bugTitle .= $canViewCase ? html::a(helper::createLink('testcase', 'view', "caseID={$bug->case}&version={$bug->caseVersion}"), $bugCase, '', "class='bug' title='{$bug->case}'") : $bugCase;
            }
            $bug->title = $bugTitle;

            $bug->branch    = zget($branches, $bug->branch, '');
            $bug->project   = zget($projectPairs, $bug->project, '');
            $bug->plan      = zget($plans, $bug->plan, '');
            $bug->execution = zget($executions, $bug->execution, '');

            if($bug->story && !empty($stories[$bug->story]))
            {
                $story = $stories[$bug->story];
                $bug->story = $canViewStory ? html::a(helper::createLink('story', 'view', "storyID={$story->id}", 'html', true), $story->title, '', "class='iframe'") : $story->title;
            }

            if($bug->task && !empty($tasks[$bug->task]))
            {
                $task = $tasks[$bug->task];
                $bug->task = $canViewTask ? html::a(helper::createLink('task', 'view', "taskID={$task->id}", 'html', true), $task->name, '', "class='iframe'") : $task->name;
            }

            if($bug->toTask && !empty($tasks[$bug->toTask]))
            {
                $task = $tasks[$bug->toTask];
                $bug->toTask = $canViewTask ? html::a(helper::createLink('task', 'view', "taskID={$task->id}", 'html', true), $task->name, '', "class='iframe'") : $task->name;
            }

            $bug->type = zget($this->lang->bug->typeList, $bug->type, '');
            $bug->resolution = zget($this->lang->bug->resolutionList, $bug->resolution, '');

            $bugStatus   = $this->processStatus('bug', $bug);
            $bug->status = "<span class='status-bug status-{$bug->status}' title='{$bugStatus}'> {$bugStatus}</span>";

            $bugOS = array();
            if($bug->os)
            {
                foreach(explode(',', $bug->os) as $os)
                {
                    $os = trim($os);
                    if($os) $bugOS[] = zget($this->lang->bug->osList, $os, '');
                }
            }
            $bug->os = implode(',', $bugOS);

            $bugBrowser = array();
            if($bug->browser)
            {
                foreach(explode(',', $bug->browser) as $browser)
                {
                    $browser = trim($browser);
                    if($browser) $bugBrowser[] = zget($this->lang->bug->browserList, $browser, '');
                }
            }
            $bug->browser = implode(',', $bugBrowser);

            $bugMailto = array();
            if($bug->mailto)
            {
                foreach(explode(',', $bug->mailto) as $account)
                {
                    $account = trim($account);
                    if($account) $bugMailto[] = zget($users, $account);
                }
            }
            $bug->mailto = implode(' ', $bugMailto);

            $bug->assignedTo = $this->printAssignedHtml($bug, $users, false);

            foreach($userFields as $field) $bug->$field = zget($users, $bug->$field);
            foreach($dateFields as $field) $bug->$field = empty($bug->$field) || helper::isZeroDate($bug->$field) ? '' : $bug->$field;

            foreach ($extendFields as $field) $bug->$field = $this->getFlowValue('bug', $bug, $field);
            if(empty($bug->respondSupplier))  $bug->respondSupplier = '';
            if(empty($bug->resolvedSupplier)) $bug->resolvedSupplier = '';

            $bug->respondDuration  = ($bug->respondDuration == '0.00' && (empty($bug->respondBy))) ? '' : $bug->respondDuration;
            $bug->resolvedDuration = ($bug->resolvedDuration == '0.00' && (empty($bug->resolvedBy))) ? '' : $bug->resolvedDuration;

            $rows[] = $bug;
        }
        return $rows;
    }

    public function batchCreate($productID, $branch = 0, $extra = '')
    {
        $actions = parent::batchCreate($productID, $branch, $extra);

        $this->dao->update(TABLE_BUG)->set('subStatus')->eq('New')->where('id')->in(array_keys($actions))->exec();
        return $actions;
    }

    public function getById($bugID, $setImgSize = false)
    {
        $bug = parent::getById($bugID, $setImgSize);

        if(!empty($bug->feedback))
        {
            $feedback = $this->loadModel('feedback')->getById($bug->feedback);
            $bug->feedbackTitle = $feedback->title;
        }

        $bug->respondDuration  = ($bug->respondDuration == '0.00' && (empty($bug->respondBy))) ? '' : $bug->respondDuration;
        $bug->resolvedDuration = ($bug->resolvedDuration == '0.00' && (empty($bug->resolvedBy))) ? '' : $bug->resolvedDuration;

        return $bug;
    }
}
