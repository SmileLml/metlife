<?php include $app->getModuleRoot() . 'common/view/header.lite.html.php';?>
<?php include $app->getModuleRoot() . 'common/view/datepicker.html.php';?>
<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2>
        <span class='label label-id'><?php echo $workflow->id;?></span>
        <span title="<?php echo $workflow->name?>"><?php echo $workflow->name;?></span>
        <span class='text-red'><?php echo $workflow->buildin ? "[{$lang->workflow->buildin}]" : '';?></span>
      </h2>
    </div>
    <form method='post' enctype='multipart/form-data' target='hiddenwin' id='exportForm'>
      <table class='table table-form'>
        <tr>
          <th class='thWidth'><?php echo $lang->workflow->exportName;?></th>
          <td class='w-p35-f'><?php echo html::input('name', $fileName, "class='form-control'");?></td>
          <td></td>
        </tr>
        <tr>
          <th class='thWidth'><?php echo $lang->workflow->exportedBy;?></th>
          <td class='w-p35-f'><?php echo html::input('account', $this->app->user->account, "class='form-control'");?></td>
          <td></td>
        </tr>
        <tr>
          <th><?php echo $lang->workflow->exportedDate;?></th>
          <td>
            <div class='datepicker-wrapper datepicker-date'>
              <?php echo html::input('date', helper::now(), "class='form-control form-datetime' data-picker-position='bottom-right'");?>
            </div>
          </td>
        </tr>
        <tr>
          <th><?php echo $lang->workflow->exportComment;?></th>
          <td colspan='3'><?php echo html::textarea('comment', '', "rows='6' class='form-control'");?></td>
        </tr>
        <tr>
          <td class='text-center form-actions' colspan='4'>
            <?php if($workflow->buildin == 0) echo html::commonButton($lang->workflow->exportPlugin, "id='exportPluginButton'", 'btn btn-secondary btn-wide');?>
            <?php echo html::commonButton($lang->save, "id='saveButton'", 'btn btn-primary btn-wide');?>
          </td>
        </tr>
      </table>
    </form>
  </div>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.lite.html.php';?>