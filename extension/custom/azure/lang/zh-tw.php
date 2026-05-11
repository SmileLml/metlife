<?php

$lang->azure->common        = 'Azure DevOps';
$lang->azure->browse        = '瀏覽Azure DevOps';
$lang->azure->search        = '搜尋';
$lang->azure->create        = '添加Azure DevOps';
$lang->azure->edit          = '編輯Azure DevOps';
$lang->azure->view          = 'Azure DevOps詳情';
$lang->azure->delete        = '刪除Azure DevOps';
$lang->azure->confirmDelete = '確認刪除該Azure DevOps嗎？';
$lang->azure->bindUser      = '綁定用戶';
$lang->azure->azureAvatar   = '頭像';
$lang->azure->azureAccount  = 'Azure DevOps用戶';
$lang->azure->azureEmail    = '郵箱';
$lang->azure->zentaoAccount = '禪道用戶';
$lang->azure->bindingStatus = '綁定狀態';
$lang->azure->all           = '全部';
$lang->azure->notBind       = '未綁定';
$lang->azure->binded        = '已綁定';
$lang->azure->bindDynamic   = '%s與禪道用戶%s';
$lang->azure->bindedError   = '綁定的用戶已刪除或已修改，請重新綁定';
$lang->azure->zentaoEmail   = '禪道用戶郵箱';
$lang->azure->accountDesc   = '(系統會將相同郵箱地址的用戶自動匹配)';

$lang->azure->bindStatus['binded']      = $lang->azure->binded;
$lang->azure->bindStatus['notBind']     = "<span class='text-danger'>{$lang->azure->notBind}</span>";
$lang->azure->bindStatus['bindedError'] = "<span class='text-danger'>{$lang->azure->bindedError}</span>";

$lang->azure->browseAction = 'Azure DevOps列表';
$lang->azure->deleteAction = '刪除Azure DevOps';

$lang->azure->id    = 'ID';
$lang->azure->name  = "應用名稱";
$lang->azure->url   = '伺服器地址';
$lang->azure->token = 'Token';

$lang->azure->tokenLimit    = "Azure DevOps Token權限不足。";
$lang->azure->hostError     = "當前Azure DevOps伺服器地址無效，請確認當前伺服器可被訪問";
$lang->azure->bindUserError = "不能重複綁定用戶 %s";

$lang->azure->server        = "伺服器列表";
$lang->azure->lblCreate     = '添加Azure DevOps伺服器';
$lang->azure->emptyError    = "不能為空";
$lang->azure->createSuccess = "創建成功";

$lang->azure->nameRepeatError = "伺服器名稱已存在！";
$lang->azure->urlRepeatError  = "伺服器地址已存在！";

$lang->azure->error = new stdClass();
$lang->azure->error->unknown                  = "未知錯誤";
$lang->azure->error->invalidResponse          = "無效的 HTTP 回應（無狀態碼）";
$lang->azure->error->missingAuthenticatedUser = "回應缺少 \"authenticatedUser\" 欄位";
$lang->azure->error->noErrorDetails           = "無錯誤詳情";

$lang->azure->placeholder = new stdclass;
$lang->azure->placeholder->name  = '';
$lang->azure->placeholder->url   = "請填寫Azure DevOps Server 伺服器地址，如：https://azure.devops.com";
$lang->azure->placeholder->token = "請填寫具有管理權限用戶的access token";
