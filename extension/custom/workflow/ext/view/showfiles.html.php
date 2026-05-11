<?php include $app->getModuleRoot() . 'common/view/header.html.php'; ?>
<?php $this->app->loadLang('search'); ?>
<?php js::set('sortAsc', $lang->workflow->sortAsc); ?>
<?php js::set('sortDesc', $lang->workflow->sortDesc); ?>

<div class='row'>
  <div class='col-md-12'>
    <div class='panel panel-default search-panel'>
      <div class='panel-body'>
        <form method='post' action='' class='form-horizontal' id='searchForm'>
          <div class='searchBox'>
            <div class='col-md-3 searchInput'>
              <div class='form-group'>
                <label class='control-label'><?php echo $lang->workflow->name; ?></label>
                <?php echo html::input('name', '', "class='form-control' placeholder='{$lang->searchAB}{$lang->workflow->name}'"); ?>
              </div>
            </div>
            <div class='col-md-3 searchInput'>
              <div class='form-group'>
                <label class='control-label'><?php echo $lang->workflow->exportedBy; ?></label>
                <?php echo html::input('exportedBy', '', "class='form-control' placeholder='{$lang->searchAB}{$lang->workflow->exportedBy}'"); ?>
              </div>
            </div>
            <div class='col-md-3 searchInput'>
              <div class='form-group'>
                <label class='control-label'><?php echo $lang->workflow->exportedDate; ?></label>
                <?php echo html::input('exportDate', '', "class='form-control form-date' placeholder='{$lang->searchAB}{$lang->workflow->exportedDate}'"); ?>
              </div>
            </div>
            <div class='col-md-3 searchInput'>
              <div class='form-group'>
                <label class='control-label'><?php echo $lang->workflow->exportComment; ?></label>
                <?php echo html::input('exportComment', '', "class='form-control' placeholder='{$lang->searchAB}{$lang->workflow->exportComment}'"); ?>
              </div>
            </div>
          </div>
          <div class='row'>
            <div class='col-md-12'>
              <div class='form-group text-center'>
                <button type='button' class='btn btn-primary' id='searchBtn'><?php echo $lang->searchAB; ?></button>
                <button type='button' class='btn btn-reset-form'
                  id='resetBtn'><?php echo $lang->search->reset; ?></button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="sort-container">
  <div class="row">
    <div class="col-md-12">
      <div class="form-inline">
        <strong><?php echo $lang->workflow->sortType; ?></strong>
        <div class="form-group" style="margin-left:10px;width: 110px;">
          <?php echo html::select('sortField', $lang->workflow->sortFieldList, $sortField, "class='form-control chosen'"); ?>
        </div>
        <div class="form-group" style="margin-left:10px;">
          <a id="sortDirection" data-direction="<?php echo $sortDirection; ?>"
            title="<?php echo $lang->workflow->sortDirectionList[$sortDirection]; ?>">
            <i class="icon icon-chevron-double-<?php echo $sortDirection === 'asc' ? 'up' : 'down'; ?>"></i>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<div class='row' id='cardMode'>
  <?php if(empty($infoList)): ?>
    <div class='alert alert-warning'><?php echo $lang->workflow->tipsNoExportedFile; ?></div>
  <?php else: ?>
    <?php foreach($infoList as $id => $info): ?>
      <div class='col-md-3 col-sm-4' data-name="<?php echo $info['name']; ?>"
        data-exportedby="<?php echo $info['account']; ?>" data-exportdate="<?php echo $info['date']; ?>"
        data-exportcomment="<?php echo $info['comment']; ?>">
        <div class='panel panel-block flow-block' id='flowBlock'>
          <div class='panel-heading'>
            <strong class='title' title="<?php echo $info['name']; ?>"><?php echo $info['name']; ?></strong>
          </div>
          <div class='panel-body'>
            <div class='info'>
              <div>
                <div><?php echo $lang->workflow->exportedBy; ?>&nbsp;&nbsp;<span
                    class='text-primary'><?php echo $info['account']; ?></span></div>
                <div><?php echo $lang->workflow->exportedDate; ?>&nbsp;&nbsp;<span
                    class='text-primary'><?php echo $info['date']; ?></span></div>
              </div>
            </div>

            <div class='text-muted'><?php echo $info['comment']; ?></div>
            <div class='footerbar pull-left'>
            </div>
            <div class='footerbar pull-right hide importBtn'>
              <button type='button' class='import-button btn btn-primary'
                data-file="<?php echo $id; ?>"><?php echo $lang->import; ?></button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php'; ?>