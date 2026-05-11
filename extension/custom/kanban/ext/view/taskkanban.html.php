<?php
/**
 * The taskkanban view of kanban module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv12.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     kanban
 * @version     $Id: taskkkanban.html.php 4728 2013-05-03 06:14:34Z chencongzhi520@gmail.com $
 * @link        http://www.zentao.net
 */
?>
<?php include $app->getModuleRoot() . 'common/view/header.html.php';?>
<?php include $app->getModuleRoot() . 'common/view/kanban.html.php';?>
<?php js::import($jsRoot . 'misc/base64.js');?>
<?php
js::set('type', $type);
js::set('begin', $begin);
js::set('end', $end);
js::set('defaultMinColWidth', $this->config->minColWidth);
js::set('defaultMaxColWidth', $this->config->maxColWidth);
js::set('minColWidth', $this->config->kanban->minColWidth);
js::set('data', $kanbanData);
js::set('canView', common::hasPriv('task', 'view'));
js::set('kanbancardLang', $lang->kanbancard);
?>
<style type="text/css">
.picker .picker-selections
{
  max-height: 100px!important;
  overflow-y: auto!important;
}
</style>
<div id='kanbanBox'>
  <div id='reginHeaderBox'>
    <div id='regionNavTabs'>
      <ul class="nav nav-tabs">
        <?php foreach($lang->taskkanban->tabList as $tabKey => $tabName):?>
        <li class="<?php echo $tabKey == $type ? 'active' : '';?>" title="<?php echo $tabName;?>">
          <?php $active = $tabKey == $type ? 'btn-active-text' : '';?>
          <?php echo html::a(helper::createLink('kanban', 'taskKanban', "type={$tabKey}&objectID=&subStatus=&begin=" . str_replace('-', '', $begin) . '&end=' . str_replace('-', '', $end)), "<span class='text'>$tabName</span>", '', "class='$active'");?>
        </li>
        <?php endforeach;?>
      </ul>
    </div>
    <div id='conditionBox'>
      <div class='query-condition-box'>
        <div class="input-control w-300px">
        <?php echo html::select('objectID', $objects, $objectID, "class='form-control picker-select' multiple"); ?>
        </div>
        <div class='input-group w-300px'>
          <span class='input-group-addon'><?php echo $lang->taskkanban->subStatus;?></span>
          <div class='default-block'><?php echo html::select('subStatus', $subStatusList, $chosenSubStatus, "class='form-control picker-select' multiple"); ?></div>
        </div>
        <div class='input-group'>
          <span class='input-group-addon'><?php echo $lang->taskkanban->begin;?></span>
          <div class='default-block'><?php echo html::input('begin', $begin, "class='form-control form-date'");?></div>
        </div>
        <div class='input-group'>
          <span class='input-group-addon'><?php echo $lang->taskkanban->end;?></span>
          <div class='default-block'><?php echo html::input('end', $end, "class='form-control form-date'");?></div>
        </div>
        <div class='input-group'>
          <span class='input-group-addon'><?php echo $lang->taskkanban->taskName;?></span>
          <div class='default-block'><?php echo html::input('taskName', $taskName, "class='form-control'");?></div>
        </div>
        <div class='input-group'>
          <?php echo html::a('###', $lang->searchAB, '', "class='btn btn-primary' id='searchBtn'");?>
        </div>
      </div>
      <div class='pull-right btn-toolbar'>
        <?php if(common::hasPriv('kanban', 'exportTaskKanban')) echo html::a($this->createLink('kanban', 'exportTaskKanban', "type={$type}&objectID={$objectID}&begin=" . str_replace('-', '', $begin) . '&end=' . str_replace('-', '', $end)) . "&taskName=$taskName", $lang->export, '', "class='btn btn-primary iframe' data-width='600px'");?>
      </div>
    </div>
  </div>

  <div class='panel' id='kanbanContainer' style='overflow-x: auto'>
    <div class='panel-body'>
      <div id='kanbans'>
      </div>
    </div>
    <div class='table-empty-tip hidden' id='emptyBox'>
      <p><span class="text-muted"><?php echo $lang->taskkanban->emptyLane;?></span></p>
    </div>
  </div>
</div>
<?php include $app->getModuleRoot() .'common/view/footer.html.php';?>
