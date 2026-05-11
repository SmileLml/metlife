<?php include $app->getModuleRoot() . 'common/view/header.lite.html.php'; ?>
<?php js::set('nextStep', $lang->workflow->nextStep); ?>
<?php js::set('save', $lang->save); ?>

<div id="editorNav">
  <div id="editorNavLeft">
    <?php echo html::a(inlink('import'), "<i class='icon-angle-left'></i>", "class='btn btn-link'"); ?>
    <strong><?php echo $lang->workflow->importList; ?></strong>
  </div>
  <div id="editorNavCenter">
    <strong class="title"><?php echo $lang->workflow->import; ?></strong>
  </div>
  <div id="editorNavRight"></div>
</div>

<div id="editorMenu">
  <nav id="editorSteps" class="editor-steps-advanced">
    <ul class="nav nav-primary">
      <li class="stepBtn active"><a href="#" data-step="1"><?php echo $lang->workflow->importField; ?></a></li>
      <li class="stepBtn"><a href="#" data-step="2"><?php echo $lang->workflow->importAtion; ?></a></li>
    </ul>
  </nav>
  <div id="editorMenuLeft"></div>
  <div id="editorMenuRight">
    <button type="button" class="btn btn-primary" id="submitImportBtn"><?php echo $lang->workflow->nextStep; ?></button>
  </div>
</div>

<div class='panel-body main-table'>
  <form method='post' enctype='multipart/form-data' class="form-ajax" id="importForm">
    <div id="step1" class="content active">
      <table class="info-table">
        <thead>
          <tr>
            <th colspan="3"><?php echo $lang->workflow->info; ?></th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td style="width: 33%;">
              <div class="info-label">
                <i class="icon icon-text"></i>
                <span><?php echo $lang->workflow->exportName; ?></span>
              </div>
              <div class="info-value"><?php echo $exportInfo['name']; ?></div>
            </td>
            <td style="width: 33%;">
              <div class="info-label">
                <i class="icon icon-contacts"></i>
                <span><?php echo $lang->workflow->exportedBy; ?></span>
              </div>
              <div class="info-value"><?php echo $exportInfo['account']; ?></div>
            </td>
            <td style="width: 34%;">
              <div class="info-label">
                <i class="icon icon-calendar"></i>
                <span><?php echo $lang->workflow->exportedDate; ?></span>
              </div>
              <div class="info-value"><?php echo $exportInfo['date']; ?></div>
            </td>
          </tr>
          <tr>
            <td colspan="3">
              <div class="info-label">
                <i class="icon icon-format-list-bulleted"></i>
                <span><?php echo $lang->workflow->exportComment; ?></span>
              </div>
              <div class="info-value"><?php echo $exportInfo['comment']; ?></div>
            </td>
          </tr>
        </tbody>
      </table>
      <!-- 标签页 -->
      <div class="tab-container" style="margin-top: 20px;">
        <ul class="nav nav-tabs" role="tablist">
          <li role="presentation" class="active">
            <a href="#tab-all" aria-controls="tab-all" role="tab" data-toggle="tab">
              <i class="icon icon-list"></i><?php echo $lang->workflow->all; ?>
            </a>
          </li>
          <li role="presentation">
            <a href="#tab-different" aria-controls="tab-different" role="tab" data-toggle="tab">
              <i class="icon icon-diff"></i><?php echo $lang->workflow->different; ?>
            </a>
          </li>
        </ul>

        <div class="tab-content">
          <div role="tabpanel" class="tab-pane active" id="tab-all">
            <!-- 全部标签页：保持原来的逻辑 -->
            <?php foreach($needUserOperateList as $table => $operate): ?>
              <table class="table">
                <tr>
                  <th><?php echo $table; ?></th>
                </tr>
              </table>
              <?php $diffs    = $operate['newField']; ?>
              <?php $oldDiffs = array('' => $lang->workflow->addField) + $operate['mapping']; ?>
              <?php if(empty($diffs)): ?>
                <div class="alert alert-warning"><?php echo $lang->workflow->noDiffField; ?></div>
              <?php else: ?>
                <table class='table'>
                  <tr>
                    <th><?php echo $lang->workflow->importField; ?></th>
                    <th><?php echo $lang->workflow->replacement; ?></th>
                  </tr>
                  <?php foreach($diffs as $diff): ?>
                    <tr>
                      <td>
                        <div><?php echo $diff['name']; ?></div>
                        <div class='label fieldInfo'><?php echo $diff['field'] . ' ' . $diff['type']; ?></div>
                      </td>
                      <td>
                        <?php echo html::select("mapping[" . $table . "][" . $diff['field'] . "]", $oldDiffs, $diff['field'], "class='form-control chosen'"); ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </table>
              <?php endif; ?>
              <br>
            <?php endforeach; ?>
          </div>

          <div role="tabpanel" class="tab-pane" id="tab-different">
            <!-- 不同标签页：只显示修改的字段内容 -->
            <?php foreach($needUserOperateList as $table => $operate): ?>
              <table class="table">
                <tr>
                  <th><?php echo $table; ?></th>
                </tr>
              </table>
              <?php if(empty($operate['diffFields'])): ?>
                <div class="alert alert-warning"><?php echo $lang->workflow->noDiffField; ?></div>
              <?php else: ?>
                <table class='table'>
                  <tr>
                    <th><?php echo $lang->workflow->importField; ?></th>
                    <th><?php echo $lang->workflow->replacement; ?></th>
                  </tr>
                  <?php foreach($operate['diffFields'] as $diff): ?>
                    <?php $newField = isset($operate['newField'][$diff['field']]) ? $operate['newField'][$diff['field']] : array(); ?>
                    <?php if($newField): ?>
                      <tr>
                        <td>
                          <div><?php echo $newField['name']; ?></div>
                          <div class='label fieldInfo'><?php echo $newField['field'] . ' ' . $newField['type']; ?></div>
                        </td>
                        <td>
                          <?php
                          $oldDiffs = array('' => $lang->workflow->addField) + $operate['mapping'];
                          echo html::select("mapping[" . $table . "][" . $diff['field'] . "]", $oldDiffs, $diff['field'], "class='form-control chosen'");
                          ?>
                        </td>
                      </tr>
                    <?php else: ?>
                      <tr class='null-tr'>
                        <td class='null-field'>∅<?php echo $lang->null; ?></td>
                        <td><?php echo $oldDiffs[$diff['field']]; ?></td>
                      </tr>
                    <?php endif; ?>
                  <?php endforeach; ?>
                </table>
                <br>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <div id="step2" class="content">
      <div class="exportComment">
        <p><?php echo $lang->workflow->actionDesc; ?></p>
      </div>
      <table class="table">
        <?php foreach($actions as $action): ?>
          <tr>
            <td><?php echo $action['name']; ?></td>
            <td><?php echo $action['action']; ?></td>
            <td>
              <?php echo html::select("actionMapping[{$action['action']}]", $this->lang->workflow->actionMappingList, '1', "class='form-control chosen'"); ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  </form>
</div>
<?php include $app->getModuleRoot() . 'common/view/footer.html.php'; ?>