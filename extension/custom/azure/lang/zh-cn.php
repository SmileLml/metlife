<?php

$lang->azure->common        = 'Azure DevOps';
$lang->azure->browse        = '浏览Azure DevOps';
$lang->azure->search        = '搜索';
$lang->azure->create        = '添加Azure DevOps';
$lang->azure->edit          = '编辑Azure DevOps';
$lang->azure->view          = 'Azure DevOps详情';
$lang->azure->delete        = '删除Azure DevOps';
$lang->azure->confirmDelete = '确认删除该Azure DevOps吗？';
$lang->azure->bindUser      = '绑定用户';
$lang->azure->azureAvatar   = '头像';
$lang->azure->azureAccount  = 'Azure DevOps用户';
$lang->azure->azureEmail    = '邮箱';
$lang->azure->zentaoAccount = '禅道用户';
$lang->azure->bindingStatus = '绑定状态';
$lang->azure->all           = '全部';
$lang->azure->notBind       = '未绑定';
$lang->azure->binded        = '已绑定';
$lang->azure->bindDynamic   = '%s与禅道用户%s';
$lang->azure->bindedError   = '绑定的用户已删除或者已修改，请重新绑定';
$lang->azure->zentaoEmail   = '禅道用户邮箱';
$lang->azure->accountDesc   = '(系统会将相同邮箱地址的用户自动匹配)';

$lang->azure->bindStatus['binded']      = $lang->azure->binded;
$lang->azure->bindStatus['notBind']     = "<span class='text-danger'>{$lang->azure->notBind}</span>";
$lang->azure->bindStatus['bindedError'] = "<span class='text-danger'>{$lang->azure->bindedError}</span>";

$lang->azure->browseAction = 'Azure DevOps列表';
$lang->azure->deleteAction = '删除Azure DevOps';

$lang->azure->id    = 'ID';
$lang->azure->name  = "应用名称";
$lang->azure->url   = '服务器地址';
$lang->azure->token = 'Token';

$lang->azure->tokenLimit    = "Azure DevOps Token权限不足。";
$lang->azure->hostError     = "当前Azure DevOps服务器地址无效，请确认当前服务器可被访问";
$lang->azure->bindUserError = "不能重复绑定用户 %s";

$lang->azure->server        = "服务器列表";
$lang->azure->lblCreate     = '添加Azure DevOps服务器';
$lang->azure->emptyError    = "不能为空";
$lang->azure->createSuccess = "创建成功";

$lang->azure->nameRepeatError = "服务器名称已存在！";
$lang->azure->urlRepeatError  = "服务器地址已存在！";

$lang->azure->error = new stdClass();
$lang->azure->error->unknown                  = "未知错误";
$lang->azure->error->invalidResponse          = "无效的 HTTP 响应（无状态码）";
$lang->azure->error->missingAuthenticatedUser = "响应缺少 \"authenticatedUser\" 字段";
$lang->azure->error->noErrorDetails           = "无错误详情";

$lang->azure->placeholder = new stdclass;
$lang->azure->placeholder->name  = '';
$lang->azure->placeholder->url   = "请填写Azure DevOps Server的访问地址，如：https://azure.devops.com";
$lang->azure->placeholder->token = "请填写具有管理员权限账户的access token";
