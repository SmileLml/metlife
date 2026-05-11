<?php

$config->repo->notSyncSCM[]         = 'Azure';
$config->repo->gitTypeList[]        = 'Azure';
$config->repo->gitServiceList[]     = 'azure';
$config->repo->gitServiceTypeList[] = 'Azure';

$config->repo->azure = new stdclass;
$config->repo->azure->apiPath = "%s/%s/%s/_apis/git/repositories/%s";
