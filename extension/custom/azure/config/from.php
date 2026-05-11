<?php
$config->azure->form = new stdclass();
$config->azure->form->create = array();
$config->azure->form->create['appType']     = array('type' => 'string', 'required' => true,  'default' => 'azure');
$config->azure->form->create['type']        = array('type' => 'string', 'required' => true,  'default' => 'external');
$config->azure->form->create['name']        = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->create['url']         = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->create['token']       = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->create['createdDate'] = array('type' => 'string', 'required' => false, 'default' => helper::now());
$config->azure->form->create['private']     = array('type' => 'string', 'required' => false, 'default' => uniqid());

$config->azure->form->edit = array();
$config->azure->form->edit['name']       = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->edit['url']        = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->edit['token']      = array('type' => 'string', 'required' => true,  'default' => '', 'filter' => 'trim');
$config->azure->form->edit['editedDate'] = array('type' => 'string', 'required' => false, 'default' => helper::now());
