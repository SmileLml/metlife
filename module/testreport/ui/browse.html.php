<?php
/**
 * The browse view file of testreport module of ZenTaoPMS.
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Mengyi Liu <liumengyi@easycorp.ltd>
 * @package     testreport
 * @link        https://www.zentao.net
 */
namespace zin;

include($this->app->getModuleRoot() . 'ai/ui/inputinject.html.php');
$viewName = $lang->testreport->allProduct;
if($currentObjectID && $currentObjectType) $viewName = \zget($products, $currentObjectID);
if($objectType == 'product' && !$currentObjectID) $viewName = \zget($products, $objectID);

foreach($reports as $report)
{
    $taskName = '';
    foreach(explode(',', $report->tasks) as $taskID) $taskName .= '#' . $taskID . ' ' . $tasks[$taskID] . ' ';
    $report->taskName = $taskName;
}

$config->testreport->dtable->fieldList['execution']['map'] = $executions;

$tableData = initTableData($reports, $config->testreport->dtable->fieldList, $this->testreport);

$cols = array_values($config->testreport->dtable->fieldList);
$data = array_values($tableData);

$productItems = array();
$productItems[] = array('text' => $lang->testreport->allProduct, 'url' => createLink($this->app->rawModule, $this->app->rawMethod, "objectID={$objectID}&objectType={$objectType}&extra={$extra}&orderBy={$orderBy}&recTotal={$pager->recTotal}&recPerPage={$pager->recPerPage}&pageID={$pager->pageID}&currentObjectID=0&currentObjectType={$objectType}"));
if($objectType == 'product')
{
    $productItems[] = array('text' => \zget($products, $objectID), 'url' => createLink($this->app->rawModule, $this->app->rawMethod, "objectID={$objectID}&objectType={$objectType}&extra={$extra}&orderBy={$orderBy}&recTotal={$pager->recTotal}&recPerPage={$pager->recPerPage}&pageID={$pager->pageID}&currentObjectID={$objectID}&currentObjectType=product"));
}
else
{
    foreach($currentProducts as $currentProductID => $currentProduct)
    {
        $productItems[] = array('text' => $currentProduct, 'url' => createLink($this->app->rawModule, $this->app->rawMethod, "objectID={$objectID}&objectType={$objectType}&extra={$extra}&orderBy={$orderBy}&recTotal={$pager->recTotal}&recPerPage={$pager->recPerPage}&pageID={$pager->pageID}&currentObjectID={$currentProductID}&currentObjectType=product"));
    }
}

$productDropdown = dropdown
(
    to('trigger', btn($viewName, setClass('ghost'))),
    set::items($productItems)
);

featureBar
(
    set::module('testreport'),
    set::method('browse'),
    set::current('all'),
    set::linkParams("objectID={$objectID}&objectType={$objectType}&extra={$extra}&orderBy={$orderBy}&recTotal={$pager->recTotal}&recPerPage={$pager->recPerPage}&pageID={$pager->pageID}"),
    to::before($productDropdown)
);
$canExport = common::hasPriv('testreport', 'export');
toolbar
(
    $canExport ? btn
    (
        setClass('ghost'),
        set::icon('export'),
        set::url(createLink('testreport', 'export', "objectID={$objectID}&objectType={$objectType}&extra={$extra}&orderBy={$orderBy}&currentObjectID={$currentObjectID}&currentObjectType={$currentObjectType}")),
        setData(array('toggle' => 'modal')),
        set::text($lang->testreport->import)
    ) : null,
    $objectType != 'project' && $objectType != 'execution' && hasPriv('testreport', 'create') ? btngroup
    (
        btn
        (
            setClass('btn primary'),
            set::icon('plus'),
            set('data-app', $app->tab),
            set::url(helper::createLink('testreport', 'create', "objectID=0&objectType=testtask&productID={$objectID}")),
            $lang->testreport->create
        )
    ) : null
);

$linkParams = '';
foreach($app->rawParams as $key => $value) $linkParams = $key != 'orderBy' ? "{$linkParams}&{$key}={$value}" : "{$linkParams}&orderBy={name}_{sortType}";

dtable
(
    set::cols($cols),
    set::data($data),
    set::checkable(true),
    set::userMap($users),
    set::orderBy($orderBy),
    set::sortLink(createLink($app->rawModule, $app->rawMethod, $linkParams)),
    set::fixedLeftWidth('0.33'),
    set::onRenderCell(jsRaw('window.onRenderCell')),
    set::footPager(usePager()),
    set::emptyTip($lang->testreport->noReport),
    set::onCheckChange(jsRaw('window.checkedChange')),
);

render();
