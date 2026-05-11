<?php
namespace zin;
global $lang;

$suppliers = data('suppliers');

$supplierType = formBatchItem
(
    set::name('supplierType'),
    set::label($lang->user->supplierType),
    set::control('picker'),
    set::items($lang->user->supplierTypeList),
    set::required(true),
    set::width('200px')
);
$supplier = formBatchItem
(
    set::name('supplier'),
    set::label($lang->user->supplier),
    set::control('picker'),
    set::items($suppliers),
    set::searchable(true),
    set::width('200px')
);

query('formBatchPanel')->append($supplierType);
query('formBatchPanel')->append($supplier);

if(common::hasPriv('user', 'unitPrice'))
{
    $unitPrice = formBatchItem
    (
        set::name('unitPrice'),
        set::label($lang->user->unitPrice),
        set::control('number'),
        set::value('0'),
        set::width('100px')
    );
    query('formBatchPanel')->append($unitPrice);
}