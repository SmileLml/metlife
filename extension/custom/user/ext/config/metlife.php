<?php
$config->user->availableBatchCreateFields = 'dept,email,unitPrice,gender,commiter,join,syncedRealname,syncedEmail,skype,qq,dingding,weixin,mobile,slack,whatsapp,phone,address,zipcode,supplierType,supplier,';
$config->user->availableBatchEditFields   = 'dept,email,unitPrice,syncedRealname,syncedEmail,commiter,skype,qq,dingding,weixin,mobile,slack,whatsapp,phone,address,zipcode,supplierType,supplier,';

$config->user->custom->batchCreateFields = 'dept,join,email,unitPrice,gender,syncedRealname,syncedEmail';
$config->user->custom->batchEditFields   = 'dept,join,email,unitPrice,commiter,syncedRealname,syncedEmail';

$config->user->create->requiredFields .= ',supplier,supplierType';
$config->user->edit->requiredFields   .= ',supplier,supplierType';

$config->user->export->listFields[] = 'supplierType';
$config->user->export->listFields[] = 'supplier';

$config->user->export->templateFields[] = 'supplierType';
$config->user->export->templateFields[] ='supplier';

$config->user->list->exportFields  .= ',supplierType,supplier,';
$config->user->list->defaultFields .= ',supplierType,supplier,';
$config->user->list->importFields  .= 'supplierType,supplier';

$config->user->form->create['unitPrice']      = array('required' => true, 'type' => 'string', 'default' => '');
$config->user->form->batchCreate['unitPrice'] = array('required' => true, 'type' => 'string', 'default' => '');
$config->user->form->edit['unitPrice']        = array('required' => true, 'type' => 'string', 'default' => '');
$config->user->form->batchEdit['unitPrice']   = array('required' => true, 'type' => 'string', 'width' => '100px', 'name' => 'unitPrice',   'label' => $lang->user->unitPrice,   'control' => array('control' => 'number'), 'default' => '');

$config->user->form->create['supplierType']      = array('required' => true, 'type' => 'string', 'control' => array('control' => 'picker'), 'default' => '');
$config->user->form->batchCreate['supplierType'] = array('required' => true, 'type' => 'string', 'control' => array('control' => 'picker'), 'default' => '');   
$config->user->form->edit['supplierType']        = array('required' => true, 'type' => 'string', 'control' => array('control' => 'picker'), 'default' => '');
$config->user->form->batchEdit['supplierType']   = array('required' => true, 'type' => 'string', 'control' => array('control' => 'picker'), 'default' => '');

$config->user->form->create['supplier']      = array('required' => false, 'type' => 'string', 'default' => '');
$config->user->form->batchCreate['supplier'] = array('required' => false, 'type' => 'string', 'default' => '');
$config->user->form->edit['supplier']        = array('required' => false, 'type' => 'string', 'default' => '');
$config->user->form->batchEdit['supplier']   = array('required' => false, 'type' => 'string', 'default' => '');

