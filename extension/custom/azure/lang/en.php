<?php

$lang->azure->common        = 'Azure DevOps';
$lang->azure->browse        = 'Browse Azure DevOps';
$lang->azure->search        = 'Search';
$lang->azure->create        = 'Add Azure DevOps';
$lang->azure->edit          = 'Edit Azure DevOps';
$lang->azure->view          = 'Azure DevOps Details';
$lang->azure->delete        = 'Delete Azure DevOps';
$lang->azure->confirmDelete = 'Confirm Delete Azure DevOps?';
$lang->azure->bindUser      = 'Bind User';
$lang->azure->azureAvatar   = 'Avatar';
$lang->azure->azureAccount  = 'Azure DevOps Account';
$lang->azure->azureEmail    = 'Email';
$lang->azure->zentaoAccount = 'User';
$lang->azure->bindingStatus = 'Binding Status';
$lang->azure->all           = 'All';
$lang->azure->notBind       = 'Not Bound';
$lang->azure->binded        = 'Bound';
$lang->azure->bindDynamic   = '%s Bound to %s User';
$lang->azure->bindedError   = 'Bound User Deleted or Modified, Please Re-bind';
$lang->azure->zentaoEmail   = 'User Email';
$lang->azure->accountDesc   = '(System will match users with the same email address)';

$lang->azure->bindStatus['binded']      = $lang->azure->binded;
$lang->azure->bindStatus['notBind']     = "<span class='text-danger'>{$lang->azure->notBind}</span>";
$lang->azure->bindStatus['bindedError'] = "<span class='text-danger'>{$lang->azure->bindedError}</span>";

$lang->azure->browseAction = 'Azure DevOps List';
$lang->azure->deleteAction = 'Delete Azure DevOps';

$lang->azure->id    = 'ID';
$lang->azure->name  = "Application Name";
$lang->azure->url   = 'Server Address';
$lang->azure->token = 'Token';

$lang->azure->tokenLimit    = "Azure DevOps Token Permission Insufficient";
$lang->azure->hostError     = "Current Azure DevOps Server Address is Invalid, Please Confirm Current Server Can Be Accessed.";
$lang->azure->bindUserError = "Cannot Bind User: %s";

$lang->azure->server        = "Server List";
$lang->azure->lblCreate     = 'Add Azure DevOps Server';
$lang->azure->emptyError    = "Cannot Be Empty";
$lang->azure->createSuccess = "Success";

$lang->azure->nameRepeatError = "Application Name Already Exists";
$lang->azure->urlRepeatError  = "Server Address Already Exists";

$lang->azure->error = new stdClass();
$lang->azure->error->unknown                  = "Unknown Error";
$lang->azure->error->invalidResponse          = "Invalid HTTP Response (No Status Code)";
$lang->azure->error->missingAuthenticatedUser = "Response Missing \"authenticatedUser\" Field";
$lang->azure->error->noErrorDetails           = "No Error Details";

$lang->azure->placeholder = new stdclass;
$lang->azure->placeholder->name  = '';
$lang->azure->placeholder->url   = "Azure DevOps Server Address, e.g. https://azure.devops.com/";
$lang->azure->placeholder->token = "Azure DevOps Token";
