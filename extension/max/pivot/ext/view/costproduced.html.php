<style>
#formSetting {
    min-width: 300px;
    width: 300px;
    max-height: 360px;
    border: none;
    border-radius: 8px;
    box-shadow: 0 6px 24px rgba(0, 0, 0, 0.12);
    padding: 0;
    overflow: hidden;
}

#formSettingForm {
    padding: 0;
    display: flex;
    flex-direction: column;
    height: 100%;
    max-height: 360px;
}

#formSettingForm > div:first-child {
    font-size: 14px;
    font-weight: 600;
    color: #1a1a1a;
    padding: 12px 16px 8px;
    border-bottom: 1px solid #f0f0f0;
    flex-shrink: 0;
}

#formSettingForm .checkboxes {
    padding: 10px 12px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}

#formSettingForm .checkbox-primary {
    width: 50%;
    float: left;
    margin: 3px 0;
}

#formSettingForm > div:last-child {
    padding: 10px 16px;
    border-top: 1px solid #f0f0f0;
    background-color: #fafbfc;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-shrink: 0;
}

#formSetting .btn {
    margin-right: 0;
    border-radius: 4px;
    padding: 5px 14px;
    font-size: 13px;
}

[lang^='de'] #formSetting {
    min-width: 360px;
}

[lang^='fr'] #formSetting {
    min-width: 320px;
}

.text-muted{max-width: 75vw;font-size: 12px;}
.custom-tip{position:relative;display:inline-block;cursor:pointer;}
.custom-tip .custom-tip-content{display:none;position:fixed;z-index:9999;background:#fff;border:1px solid #ddd;border-radius:6px;box-shadow:0 4px 16px rgba(0,0,0,0.12);padding:12px 16px;width:max-content;min-width:240px;max-width:min(600px,75vw);font-size:13px;line-height:2;color:#333;white-space:normal;}
.custom-tip .custom-tip-content::before{content:'';position:absolute;left:-6px;top:14px;transform:rotate(45deg);width:10px;height:10px;background:#fff;border-left:1px solid #ddd;border-bottom:1px solid #ddd;}
.custom-tip .custom-tip-content.tip-left::before{left:auto;right:-6px;transform:rotate(-135deg);}
.custom-tip .custom-tip-content.tip-bottom::before{top:auto;bottom:14px;}
.custom-tip .custom-tip-content p{margin:0;padding:0;white-space:nowrap;}
.custom-tip .custom-tip-content.show{display:block;}
@media(max-width:768px){
.custom-tip .custom-tip-content{min-width:200px;max-width:min(90vw,400px);font-size:12px;line-height:1.8;}
.custom-tip .custom-tip-content p{white-space:normal;}
}
#conditions .btn-quick-date{text-decoration: none; cursor: pointer; padding: 4px 12px; border-radius: 4px; border: 1px solid #ddd; background: #fff; color: #333; font-size: 13px; transition: all .2s;}
#conditions .btn-quick-date:hover{background: #f0f0f0;}
#conditions .btn-quick-date.active{background: #0c64eb; color: #fff; border-color: #0c64eb;}
#costproduced th, #costproduced td {min-width: 80px; text-align: center; vertical-align: middle;}
#costproduced th:nth-child(n+1), #costproduced td:nth-child(n+1) {min-width: 100px;}
.table-responsive {overflow-x: auto !important; overflow-y: hidden !important; scrollbar-width: none;}
.table-responsive::-webkit-scrollbar {display: none;}
</style>
<div class='flex bg-canvas p-2 gap-3 flex-wrap' id='conditions'>
  <div class='input-group'>
    <?php foreach ($lang->pivot->daylist as $key => $day): ?>
    <a class='btn-quick-date' data-period='<?php echo $key; ?>' onclick="quickSelectDate('<?php echo $key; ?>', this)"><?php echo $day; ?></a>
    <?php endforeach; ?>
  </div>
  <div class='input-group' style='flex-basis: 380px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['beginTime']; ?></span>
    <div id='beginPicker' zui-create zui-create-datepicker="{defaultValue: '<?php echo $begin;?>'}"></div>
    <span class='input-group-addon'><?php echo $lang->pivot->search['endTime']; ?></span>
    <div id='endPicker' zui-create zui-create-datepicker="{defaultValue: '<?php echo $end;?>'}"></div>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['status']; ?></span>
    <?php echo html::select('status', $statusList, $status, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['subStatus']; ?></span>
    <?php echo html::select('subStatus', $subStatusList, $subStatus, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['account']; ?></span>
    <?php echo html::select('user', $users, $user, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['crSystem']; ?></span>
    <?php echo html::select('product', $products, $product, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['project']; ?></span>
    <?php echo html::select('project', $projects, $project, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['product']; ?></span>
    <?php echo html::select('dept', $depts, $dept, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['cr']; ?></span>
    <?php echo html::input('cr', $cr, "class='form-control'"); ?>
  </div>
  <?php
    $groups = array('' => '') + $groups;
  ?>
  <div class='input-group' style='flex-basis: 240px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['group']; ?></span>
    <?php echo html::select('group', $groups, $group, "class='form-control chosen'"); ?>
  </div>
  <div class='input-group' style='flex-basis: 448px'>
    <span class='input-group-addon'><?php echo $lang->pivot->search['taskName']; ?></span>
    <?php echo html::input('taskName', $taskName, "class='form-control'"); ?>
  </div>
  <div class='input-group'>
    <button type="button" onclick="changeParams()" class="btn btn-primary" style="margin-right: 10px;">查询</button>
    <button type="button" onclick="resetParams()" class="btn btn-primary">重置</button>
  </div>
</div>
<?php if (empty($userTasks)): ?>
<div class="cell bg-canvas">
  <div class="dtable-empty-tip">
    <p><span class="text-muted"><?php echo $lang->error->noData; ?></span></p>
  </div>
</div>
<?php else: ?>
<div class='cell'>
  <div class='panel rounded ring-0 bg-canvas'>
    <div class="panel-heading">
      <div class="panel-title">
        <?php echo $title;?>
        <span class='custom-tip'>
          <i class='icon icon-help denominator-tip' data-toggle='custom-tip' data-trigger='focus hover' data-placement='right' data-tip-class='text-muted popover-sm' data-delay='100'></i>
          <span class='custom-tip-content'><?php echo $lang->pivot->tips->costProduced;?></span>
        </span>
      </div>
      <div class="pull-right btn-toolbar">
    <?php $customLink = helper::createLink('custom', 'ajaxSaveCustomFields', 'module=pivot&section=preview&key=costProducedFields')?>
        <div class="dropdown">
          <button type="button" title="<?php echo $lang->customField; ?>" class="btn btn-link" id="customField" data-toggle="dropdown"><i class="icon icon-cog"></i></button>
          <div class="dropdown-menu pull-right" id="formSetting">
            <form class='with-padding load-indicator not-watch form-ajax' id='formSettingForm' method='post'  action='<?php echo $customLink ?>'>
              <div><?php echo $lang->customField; ?></div>
              <div class="clearfix checkboxes">
                <?php echo html::checkbox('fields', $customFields, $showFields); ?>
              </div>
              <div>
                <button type="submit" class="btn btn-primary" data-loading="<?php echo $lang->submitting; ?>"><?php echo $lang->save; ?></button>
                <?php echo html::commonButton($lang->cancel, '', "btn close-dropdown btn-default"); ?>
                <?php echo html::a($customLink, $lang->restore, 'hiddenwin', "class='btn btn-default'"); ?>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div class='panel-body pt-0'>
      <div class='table-responsive' data-ride='table'>
        <table class='table table-condensed table-striped table-bordered' id="costproduced" style="min-width:1800px;white-space:nowrap;">
          <thead>
            <tr class='colhead text-center bg-canvas'>
              <?php if(isset($visibleFields['username'])): ?><th class="border"><?php echo $lang->pivot->customFields['username']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['dept'])): ?><th class="border"><?php echo $lang->pivot->customFields['dept']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['unitPrice'])): ?><th class="border"><?php echo $lang->pivot->customFields['unitPrice']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['workDay'])): ?><th class="border"><?php echo $lang->pivot->customFields['workDay']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['workFees'])): ?><th class="border"><?php echo $lang->pivot->customFields['workFees']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['cr'])): ?><th class="border"><?php echo $lang->pivot->customFields['cr']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['system'])): ?><th class="border"><?php echo $lang->pivot->customFields['system']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['group'])): ?><th class="border"><?php echo $lang->pivot->customFields['group']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['task'])): ?><th class="border"><?php echo $lang->pivot->customFields['task']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['status'])): ?><th class="border"><?php echo $lang->pivot->customFields['status']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['subStatus'])): ?><th class="border"><?php echo $lang->pivot->customFields['subStatus']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['testCaseCreate'])): ?><th class="border"><?php echo $lang->pivot->customFields['testCaseCreate']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['testCaseExec'])): ?><th class="border"><?php echo $lang->pivot->customFields['testCaseExec']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['bug'])): ?><th class="border"><?php echo $lang->pivot->customFields['bug']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['inputDay'])): ?><th class="border"><?php echo $lang->pivot->customFields['inputDay']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['inputHour'])): ?><th class="border"><?php echo $lang->pivot->customFields['inputHour']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['inputFees'])): ?><th class="border"><?php echo $lang->pivot->customFields['inputFees']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['otherInputDay'])): ?><th class="border"><?php echo $lang->pivot->customFields['otherInputDay']; ?></th><?php endif; ?>
              <?php if(isset($visibleFields['otherInputHour'])): ?><th class="border"><?php echo $lang->pivot->customFields['otherInputHour']; ?></th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php
            $summary = array(
                'user'           => 0,
                'workDay'        => 0,
                'workFees'       => 0,
                'cr'             => [],
                'system'         => [],
                'task'           => [],
                'testCaseCreate' => 0,
                'testCaseExec'   => 0,
                'bug'            => 0,
                'inputDay'       => 0,
                'inputHour'      => 0,
                'inputFees'      => 0,
                'otherInputDay'  => 0,
                'otherInputHour' => 0,
            );

            foreach ($userTasks as $item)
            {
                $firstAccount = 1;

                $accountRows = 0;
                foreach ($item['cr'] as $cr => $productlist)
                {
                    foreach ($productlist['task'] as $pr => $productInfo)
                    {
                        $accountRows += count($productInfo);
                    }
                }

                foreach ($item['cr'] as $cr => $productlist)
                {
                    $firstCR = 1;

                    $crRows = 0;
                    foreach ($productlist['task'] as $pr => $productInfo)
                    {
                        $crRows += count($productInfo);
                    }

                    foreach ($productlist['task'] as $pr => $productInfo)
                    {
                        $firstPR = 1;
                        $prRows  = count($productInfo);

                        foreach ($productInfo as $tid => $task)
                        {
                            echo '<tr class="text-center">';

                            if ($firstAccount == 1)
                            {
                                if(isset($visibleFields['username'])) echo '<td class="border" rowspan="' . $accountRows . '" title="' . $item['realname'] . '(' . $item['account'] . ')">' . $item['realname'] . '(' . $item['account'] . ')</td>';
                                if(isset($visibleFields['dept'])) echo '<td class="border" rowspan="' . $accountRows . '" title="' . ($depts[$item['dept']] ?? '') . '">' . ($depts[$item['dept']] ?? '') . '</td>';
                                if(isset($visibleFields['unitPrice'])) echo '<td class="border" rowspan="' . $accountRows . '">' . $item['unitPrice'] . '</td>';
                                if(isset($visibleFields['workDay'])) echo '<td class="border" rowspan="' . $accountRows . '">' . $item['workDay'] . '</td>';
                                if(isset($visibleFields['workFees'])) echo '<td class="border" rowspan="' . $accountRows . '">' . round($item['workDay'] * $item['unitPrice'], 2) . '</td>';

                                $summary['user']     += 1;
                                $summary['workDay']  += $item['workDay'];
                                $summary['workFees'] += round($item['workDay'] * $item['unitPrice'], 2);
                            }

                            if ($firstCR == 1)
                            {
                                if(isset($visibleFields['cr'])) echo '<td class="border" rowspan="' . $crRows . '" title="' . ($cr ?: '') . '">' . ($cr ?: '') . '</td>';

                                if($cr)
                                {
                                    $summary['cr'][$cr] = 1;
                                }
                            }

                            if(isset($visibleFields['system'])) echo '<td class="border" title="' . ($products[$pr] ?? '') . '">' . ($products[$pr] ?? '') . '</td>';

                            if($pr && isset($products[$pr]))
                            {
                                $summary['system'][$pr] = 1;
                            }

                            if(isset($visibleFields['group'])) echo '<td class="border">' . ($groups[$task['group']] ?? '') . '</td>';
                            if(isset($visibleFields['task'])) echo '<td class="border" title="' . $task['name'] . '">' . $task['name'] . '</td>';
                            if(isset($visibleFields['status'])) echo '<td class="border">' . ($statusList[$task['status']] ?? '') . '</td>';
                            if(isset($visibleFields['subStatus'])) echo '<td class="border">' . ($subStatusList[$task['subStatus']] ?? '') . '</td>';

                            if($task['name'])
                            {
                                $summary['task'][$task['name']] = 1;
                            }

                            if ($firstCR == 1)
                            {
                                if(isset($visibleFields['testCaseCreate'])) echo '<td class="border" rowspan="' . $crRows . '">' . $productlist['testCaseCreate'] . '</td>';
                                if(isset($visibleFields['testCaseExec'])) echo '<td class="border" rowspan="' . $crRows . '">' . $productlist['testCaseExec'] . '</td>';
                                if(isset($visibleFields['bug'])) echo '<td class="border" rowspan="' . $crRows . '">' . $productlist['bug'] . '</td>';
                                if(isset($visibleFields['inputDay'])) echo '<td class="border" rowspan="' . $crRows . '">' . $productlist['inputDay'] . '</td>';
                                if(isset($visibleFields['inputHour'])) echo '<td class="border" rowspan="' . $crRows . '">' . $productlist['inputHour'] . '</td>';
                                if(isset($visibleFields['inputFees'])) echo '<td class="border" rowspan="' . $crRows . '">' . round($productlist['inputDay'] * $item['unitPrice'], 2) . '</td>';

                                $summary['testCaseCreate'] += $productlist['testCaseCreate'];
                                $summary['testCaseExec']   += $productlist['testCaseExec'];
                                $summary['bug']            += $productlist['bug'];
                                $summary['inputDay']       += $productlist['inputDay'];
                                $summary['inputHour']      += $productlist['inputHour'];
                                $summary['inputFees']      += round($productlist['inputDay'] * $item['unitPrice'], 2);
                            }

                            if ($firstAccount == 1)
                            {
                                if(isset($visibleFields['otherInputDay'])) echo '<td class="border" rowspan="' . $accountRows . '">' . $item['otherInputDay'] . '</td>';
                                if(isset($visibleFields['otherInputHour'])) echo '<td class="border" rowspan="' . $accountRows . '">' . $item['otherInputHour'] . '</td>';

                                $summary['otherInputDay']  += $item['otherInputDay'];
                                $summary['otherInputHour'] += $item['otherInputHour'];
                            }

                            echo '</tr>';

                            $firstAccount++;
                            $firstCR++;
                            $firstPR++;
                        }
                    }
                }
            }
            ?>
            <?php
            echo '<tr class="text-center" style="font-weight:bold;background-color:#f5f5f5">';
            if(isset($visibleFields['username'])) echo '<td class="border">' . $summary['user'] . '</td>';
            if(isset($visibleFields['dept'])) echo '<td class="border"></td>';
            if(isset($visibleFields['unitPrice'])) echo '<td class="border"></td>';
            if(isset($visibleFields['workDay'])) echo '<td class="border">' . $summary['workDay'] . '</td>';
            if(isset($visibleFields['workFees'])) echo '<td class="border">' . $summary['workFees'] . '</td>';
            if(isset($visibleFields['cr'])) echo '<td class="border">' . count($summary['cr']) . '</td>';
            if(isset($visibleFields['system'])) echo '<td class="border">' . count($summary['system']) . '</td>';
            if(isset($visibleFields['group'])) echo '<td class="border"></td>';
            if(isset($visibleFields['task'])) echo '<td class="border">' . count($summary['task']) . '</td>';
            if(isset($visibleFields['status'])) echo '<td class="border"></td>';
            if(isset($visibleFields['subStatus'])) echo '<td class="border"></td>';
            if(isset($visibleFields['testCaseCreate'])) echo '<td class="border">' . $summary['testCaseCreate'] . '</td>';
            if(isset($visibleFields['testCaseExec'])) echo '<td class="border">' . $summary['testCaseExec'] . '</td>';
            if(isset($visibleFields['bug'])) echo '<td class="border">' . $summary['bug'] . '</td>';
            if(isset($visibleFields['inputDay'])) echo '<td class="border">' . $summary['inputDay'] . '</td>';
            if(isset($visibleFields['inputHour'])) echo '<td class="border">' . $summary['inputHour'] . '</td>';
            if(isset($visibleFields['inputFees'])) echo '<td class="border">' . $summary['inputFees'] . '</td>';
            if(isset($visibleFields['otherInputDay'])) echo '<td class="border">' . $summary['otherInputDay'] . '</td>';
            if(isset($visibleFields['otherInputHour'])) echo '<td class="border">' . $summary['otherInputHour'] . '</td>';
            echo '</tr>';
            ?>
          </tbody>
        </table>
      </div>
      <div id="scrollbarSync" style="overflow-x:auto;overflow-y:hidden;height:18px;border-top:1px solid #ddd;">
        <div id="scrollbarSyncInner" style="height:1px;min-width:1800px;"></div>
      </div>
    </div>
    <div class='pull-right p-2 no-morph' id='pagerCostProduced' zui-create zui-create-pager="window.pagerCostProducedOptions"></div>
  </div>
</div>
<?php endif; ?>
<script>
var formSetting = $('#formSetting');
formSetting.on('click', '.close-dropdown', function () {
    if (typeof showFields != 'undefined') {
        var fieldList = ',' + showFields + ',';
        $('#formSettingForm > .checkboxes > .checkbox-primary > input:visible').each(function () {
            var field = ',' + $(this).val() + ',';
            $(this).prop('checked', fieldList.indexOf(field) >= 0);
        });
    }

    formSetting.closest('.dropdown').removeClass('open');
    $('#customField').dropdown('toggle');
    formSetting.hide();
    setTimeout(function(){ formSetting.css('display', ''); }, 200);
}).on('click', function (e) {
    e.stopPropagation()
});

function getStartAndEndDates(period) {
    const today = new Date();
    let startDate, endDate;

    switch (period) {
        case 'lastMonth':
            startDate = new Date(today.getFullYear(), today.getMonth() - 1, 1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today.getFullYear(), today.getMonth(), 0);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'thisMonth':
            startDate = new Date(today.getFullYear(), today.getMonth(), 1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'lastYear':
            startDate = new Date(today.getFullYear() - 1, 0, 1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today.getFullYear() - 1, 11, 31);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'thisYear':
            startDate = new Date(today.getFullYear(), 0, 1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today.getFullYear(), 11, 31);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'lastQuarter':
            startDate = new Date(today);
            startDate.setMonth(today.getMonth() - (today.getMonth() % 3) - 3);
            startDate.setDate(1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today);
            endDate.setMonth(today.getMonth() - (today.getMonth() % 3));
            endDate.setDate(0);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'thisQuarter':
            startDate = new Date(today);
            startDate.setMonth(today.getMonth() - (today.getMonth() % 3));
            startDate.setDate(1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today);
            endDate.setMonth(startDate.getMonth() + 3);
            endDate.setDate(0);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'lastHalfYear':
            startDate = new Date(today);
            startDate.setMonth(0);
            startDate.setDate(1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today);
            endDate.setMonth(6);
            endDate.setDate(0);
            endDate.setHours(23, 59, 59, 999);
            break;

        case 'thisHalfYear':
            startDate = new Date(today);
            startDate.setMonth(6);
            startDate.setDate(1);
            startDate.setHours(0, 0, 0, 0);

            endDate = new Date(today);
            endDate.setMonth(12);
            endDate.setDate(0);
            endDate.setHours(23, 59, 59, 999);
            break;

        default:
            throw new Error('Invalid period provided');
    }

    return {startDate: formatDate(startDate), endDate: formatDate(endDate)};
}

function formatDate(date) {
    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const day = date.getDate().toString().padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function quickSelectDate(period, el) {
    // 更新选中态
    $('#conditions .btn-quick-date').removeClass('active');
    if(el) $(el).addClass('active');

    var res = getStartAndEndDates(period);

    // 直接操作 datepicker 内部的 input 元素设值
    var $beginInput = $('#beginPicker').find('input.form-control');
    var $endInput   = $('#endPicker').find('input.form-control');

    $beginInput.val(res.startDate).trigger('input').trigger('change');
    $endInput.val(res.endDate).trigger('input').trigger('change');
}

function changeParams() {
    var beginPicker = $('#beginPicker').zui();
    var endPicker   = $('#endPicker').zui();

    var begin    = beginPicker ? beginPicker.$.value : '';
    var end      = endPicker ? endPicker.$.value : '';
    var user     = $('#conditions').find('#user').val();
    var product  = $('#conditions').find('#product').val();
    var project  = $('#conditions').find('#project').val();
    var dept     = $('#conditions').find('#dept').val();
    var cr       = encodeURIComponent($('#conditions').find('#cr').val());
    var group    = $('#conditions').find('#group').val();
    var status   = $('#conditions').find('#status').val();
    var subStatusVal = $('#conditions').find('#subStatus').val();
    var subStatus = (subStatusVal && Array.isArray(subStatusVal)) ? subStatusVal.join(',') : (subStatusVal || '');
    var taskName = encodeURIComponent($('#conditions').find('#taskName').val());

    if (begin.indexOf('-') != -1) {
        var beginarray = begin.split("-");
        var begin = '';
        for (i = 0; i < beginarray.length; i++) {
            begin = begin + beginarray[i];
        }
    }
    if (end.indexOf('-') != -1) {
        var endarray = end.split("-");
        var end = '';
        for (i = 0; i < endarray.length; i++) {
            end = end + endarray[i];
        }
    }

    var params = window.btoa('begin=' + begin + '&end=' + end + '&user=' + user + '&product=' + product + '&project=' + project + '&dept=' + dept + '&cr=' + cr + '&group=' + group + '&status=' + status + '&subStatus=' + subStatus + '&taskName=' + taskName);
    var link = $.createLink('pivot', 'preview', 'dimension=<?php echo $dimensionID;?>&group=<?php echo $groupID;?>&method=costproduced&params='+ params+'&zin=1');
    location.href = link;
}

function resetParams() {
    var link = $.createLink('pivot', 'preview', 'dimension=<?php echo $dimensionID;?>&group=<?php echo $groupID;?>&method=costproduced&params='+'&zin=1');
    location.href = link;
}

function getLink(info)
{
    var beginPicker = $('#beginPicker').zui();
    var endPicker   = $('#endPicker').zui();

    var begin    = beginPicker ? beginPicker.$.value : '';
    var end      = endPicker ? endPicker.$.value : '';
    var user     = $('#conditions').find('#user').val();
    var product  = $('#conditions').find('#product').val();
    var project  = $('#conditions').find('#project').val();
    var dept     = $('#conditions').find('#dept').val();
    var cr       = encodeURIComponent($('#conditions').find('#cr').val());
    var group    = $('#conditions').find('#group').val();
    var status   = $('#conditions').find('#status').val();
    var subStatusVal = $('#conditions').find('#subStatus').val();
    var subStatus = (subStatusVal && Array.isArray(subStatusVal)) ? subStatusVal.join(',') : (subStatusVal || '');
    var taskName = encodeURIComponent($('#conditions').find('#taskName').val());

    if (begin.indexOf('-') != -1) {
        var beginarray = begin.split("-");
        var begin = '';
        for (i = 0; i < beginarray.length; i++) {
            begin = begin + beginarray[i];
        }
    }
    if (end.indexOf('-') != -1) {
        var endarray = end.split("-");
        var end = '';
        for (i = 0; i < endarray.length; i++) {
            end = end + endarray[i];
        }
    }

    var params = window.btoa('begin=' + begin + '&end=' + end + '&user=' + user + '&product=' + product + '&project=' + project + '&dept=' + dept + '&cr=' + cr + '&group=' + group + '&status=' + status + '&subStatus=' + subStatus + '&taskName=' + taskName + '&recTotal=' + info.recTotal + '&recPerPage=' + info.recPerPage + '&pageID=' + info.page);
    return $.createLink('pivot', 'preview', 'dimension=<?php echo $dimensionID;?>&group=<?php echo $groupID;?>&module=pivot&method=costproduced&params=' + params);
}

window.pagerCostProducedOptions = {
    items: [
        {type: 'info', text: '<?php echo str_replace('<strong>{recTotal}</strong>', $pager->recTotal, $lang->pager->totalCount);?>'},
        {type: 'size-menu', text: '<?php echo str_replace('<strong>{recPerPage}</strong>', $pager->recPerPage , $lang->pager->pageSize);?>', dropdown: {placement: 'top'}},
        {type: 'link', page: 'first', icon: 'icon-first-page', hint: '<?php echo $lang->pager->firstPage;?>'},
        {type: 'link', page: 'prev', icon: 'icon-angle-left', hint: '<?php echo $lang->pager->previousPage;?>'},
        {type: 'info', text: '<?php echo $pager->pageID;?>/<?php echo $pager->pageTotal;?>'},
        {type: 'link', page: 'next', icon: 'icon-angle-right', hint: '<?php echo $lang->pager->nextPage;?>'},
        {type: 'link', page: 'last', icon: 'icon-last-page', hint: '<?php echo $lang->pager->lastPage;?>'},
    ],
    page: <?php echo $pager->pageID;?>,
    recTotal: <?php echo $pager->recTotal;?>,
    recPerPage: <?php echo $pager->recPerPage;?>,
    linkCreator: (info) => {return getLink(info);}
};


$(function(){
    var $tip = $('.custom-tip');
    var $content = $tip.find('.custom-tip-content');
    var GAP = 12;
    var MARGIN = 10;

    $tip.on('mouseenter', function(){
        var rect = this.getBoundingClientRect();
        var vw = window.innerWidth;
        var vh = window.innerHeight;

        /* 先显示以获取尺寸 */
        $content.removeClass('tip-left tip-bottom').css({left:-9999,top:-9999}).addClass('show');
        var tipW = $content.outerWidth();
        var tipH = $content.outerHeight();

        /* 水平定位：优先右侧，不足则左侧，都不足则贴边 */
        var left, isLeft = false;
        if(rect.right + GAP + tipW <= vw - MARGIN){
            left = rect.right + GAP;
        } else if(rect.left - GAP - tipW >= MARGIN){
            left = rect.left - tipW - GAP;
            isLeft = true;
        } else {
            left = MARGIN;
            tipW = vw - MARGIN * 2;
            $content.css('maxWidth', tipW + 'px');
            tipW = $content.outerWidth();
            tipH = $content.outerHeight();
            /* 重新判断左右 */
            if(rect.right + GAP + tipW <= vw - MARGIN){
                left = rect.right + GAP;
            } else {
                left = rect.left + rect.width / 2 - tipW / 2;
                left = Math.max(MARGIN, Math.min(left, vw - tipW - MARGIN));
            }
        }
        if(isLeft) $content.addClass('tip-left');

        /* 垂直定位：优先与图标顶部对齐，底部超出则上移，顶部超出则下移 */
        var top = rect.top;
        if(top + tipH > vh - MARGIN){
            top = vh - tipH - MARGIN;
            $content.addClass('tip-bottom');
        }
        if(top < MARGIN) top = MARGIN;

        $content.css({left: left, top: top});
    }).on('mouseleave', function(){
        $content.removeClass('show tip-left tip-bottom').css('maxWidth', '');
    });
});


/* 双向同步滚动条 */
(function() {
    
    var scrollbar = document.getElementById('scrollbarSync');
    var scrollInner = document.getElementById('scrollbarSyncInner');
    if(!scrollbar) return;

    var syncing = false;

    function getScrollWrap() {
        var tableEl = document.getElementById('costproduced');
        if(!tableEl) return null;
        var el = tableEl.parentElement;
        while(el && el !== document.body) {
            var st = window.getComputedStyle(el);
            if((st.overflowX === 'auto' || st.overflowX === 'scroll') && el.scrollWidth > el.clientWidth) {
                return el;
            }
            el = el.parentElement;
        }
        return document.querySelector('.table-responsive');
    }

    function syncWidth() {
        var tableEl = document.getElementById('costproduced');
        if(tableEl && scrollInner) {
            scrollInner.style.minWidth = Math.max(tableEl.scrollWidth, 1800) + 'px';
        }
    }

    function bindScroll() {
        var wrap = getScrollWrap();
        if(!wrap) return;
        wrap.style.scrollbarWidth = 'none';
        wrap.addEventListener('scroll', function() {
            if(syncing) return;
            syncing = true;
            scrollbar.scrollLeft = wrap.scrollLeft;
            syncing = false;
        });
    }

    scrollbar.addEventListener('scroll', function() {
        if(syncing) return;
        var wrap = getScrollWrap();
        if(!wrap) return;
        syncing = true;
        wrap.scrollLeft = scrollbar.scrollLeft;
        syncing = false;
    });

    window.addEventListener('resize', syncWidth);
    syncWidth();
    bindScroll();
    setTimeout(bindScroll, 500);
})();
</script>
