<?php
/**
 * The set js view file of workflow module of ZDOO.
 *
 * @copyright   Copyright 2009-2020 青岛易软天创网络科技有限公司(QingDao Nature Easy Soft Network Technology Co,LTD, www.cnezsoft.com)
 * @license     商业软件，非开源软件
 * @package     workflow
 * @version     $Id$
 * @link        http://www.zdoo.com
 */
?>
<?php include '../../../workflow/view/header.html.php';?>
<div class='space space-sm'></div>
<div class='main-row'>
  <div class='side-col'>
    <?php include '../../../workflow/view/side.html.php';?>
  </div>
  <div class='main-col'>
    <div class='panel'>
      <div class='panel-heading'>
        <strong><?php echo $lang->workflow->setIcon->common;?></strong>
      </div>
      <div class='panel-body'>
        <form id='ajaxForm' method='post'>
          <table class="table table-form">
            <tr>
              <th><?php echo $lang->workflow->setIcon->choose;?></th>
              <td><?php echo html::select('icon', $icons, $flow->icon, "class='form-control picker-select'");?></td>
              <td></td>
            </tr>
            <tr>
              <th></th>
              <td class='form-actions' colspan='2'>
                <?php echo baseHTML::submitButton();?>
              </td>
            </tr>
          </table>
        </form>
      </div>
    </div>
  </div>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php';?>
