<?php include $app->getModuleRoot() . 'common/view/header.lite.html.php';?>

<div id='mainContent' class='main-content'>
  <div class='center-block'>
    <div class='main-header'>
      <h2>恢复数据库备份</h2>
      <p class='text-muted'>请确认要恢复的备份文件信息</p>
    </div>
    
    <div class='panel panel-warning'>
      <div class='panel-heading'>
        <div class='panel-title'>
          <i class='icon icon-warning'></i>
          重要警告
        </div>
      </div>
      <div class='panel-body'>
        <p><strong>恢复备份将覆盖当前数据库中的所有数据！</strong></p>
        <p>请确保：</p>
        <ul>
          <li>已经备份了当前的重要数据</li>
          <li>选择了正确的备份文件</li>
          <li>在维护时间窗口内进行操作</li>
          <li>通知了相关用户暂停使用系统</li>
        </ul>
      </div>
    </div>
    
    <div class='panel'>
      <div class='panel-heading'>
        <div class='panel-title'>备份文件信息</div>
      </div>
      <div class='panel-body'>
        <table class='table table-form'>
          <tr>
            <th style='width: 120px;'>文件名：</th>
            <td>
              <i class='icon icon-file-text text-primary'></i>
              <?php echo htmlspecialchars($filename); ?>
            </td>
          </tr>
          <tr>
            <th>文件路径：</th>
            <td><?php echo htmlspecialchars($backupFile); ?></td>
          </tr>
          <tr>
            <th>文件大小：</th>
            <td><?php echo $this->formatFileSize(filesize($backupFile)); ?></td>
          </tr>
          <tr>
            <th>修改时间：</th>
            <td><?php echo date('Y-m-d H:i:s', filemtime($backupFile)); ?></td>
          </tr>
        </table>
      </div>
    </div>
    
    <form method='post' class='form-ajax' id='restoreForm'>
      <div class='panel'>
        <div class='panel-heading'>
          <div class='panel-title'>恢复选项</div>
        </div>
        <div class='panel-body'>
          <table class='table table-form'>
            <tr>
              <th style='width: 120px;'>确认密码：</th>
              <td>
                <input type='password' name='confirmPassword' class='form-control' placeholder='请输入"CONFIRM"确认恢复操作' required />
                <div class='text-muted'>请输入 "CONFIRM" 来确认您了解恢复操作的风险</div>
              </td>
            </tr>
            <tr>
              <th>恢复备注：</th>
              <td>
                <textarea name='restoreComment' class='form-control' rows='3' placeholder='请记录恢复操作的原因和注意事项'></textarea>
              </td>
            </tr>
          </table>
        </div>
      </div>
      
      <div class='text-center form-actions'>
        <button type='submit' class='btn btn-danger btn-wide' onclick='return confirmRestore()'>
          <i class='icon icon-refresh'></i>
          确认恢复备份
        </button>
        <?php echo html::a($this->createLink('workflow', 'backup'), '取消', "class='btn btn-default btn-wide'"); ?>
      </div>
    </form>
  </div>
</div>

<script>
function confirmRestore() {
    var password = document.querySelector('input[name="confirmPassword"]').value;
    if(password !== 'CONFIRM') {
        alert('请输入正确的确认密码 "CONFIRM"');
        return false;
    }
    
    return confirm('确定要恢复这个备份吗？这将覆盖当前的数据！');
}

$(function() {
    // 表单验证
    $('#restoreForm').on('submit', function(e) {
        var password = $('input[name="confirmPassword"]').val();
        if(password !== 'CONFIRM') {
            e.preventDefault();
            alert('请输入正确的确认密码 "CONFIRM"');
            return false;
        }
    });
    
    // 实时验证密码
    $('input[name="confirmPassword"]').on('input', function() {
        var password = $(this).val();
        var submitBtn = $('button[type="submit"]');
        
        if(password === 'CONFIRM') {
            submitBtn.removeClass('btn-disabled').prop('disabled', false);
        } else {
            submitBtn.addClass('btn-disabled').prop('disabled', true);
        }
    });
});
</script>

<style>
.panel-warning {
    border-color: #faebcc;
}

.panel-warning .panel-heading {
    background-color: #fcf8e3;
    border-color: #faebcc;
    color: #8a6d3b;
}

.panel-warning .panel-heading .panel-title {
    color: #8a6d3b;
}

.btn-disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.form-actions {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #ddd;
}

.table-form th {
    background-color: #f9f9f9;
    font-weight: 600;
    vertical-align: top;
    padding-top: 12px;
}

.text-muted {
    color: #777;
    font-size: 12px;
    margin-top: 5px;
}
</style>

<?php include $app->getModuleRoot() . 'common/view/footer.lite.html.php';?>
