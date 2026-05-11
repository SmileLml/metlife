<?php
namespace zin;
global $lang;

$user = data('user');
$suppliers = data('suppliers');

$supplierType = formRow
(
    formGroup
    (
        set::width('1/2'),
        set::label($lang->user->supplierType),
        set::name('supplierType'),
        set::control('picker'),
        set::items($lang->user->supplierTypeList),
        set::required(true),
        set::value($user->supplierType),
        on::change('onSupplierTypeChange')
    )
);

$supplier = formRow
(
    formGroup
    (
        set::width('1/2'),
        set::label($lang->user->supplier),
        set::name('supplier'),
        set::control('picker'),
        set::items($suppliers),
        set::searchable(true),
        set::value($user->supplier)
    )
);

query('#genderm')->closest('.form-row')->after($supplierType);
query('#genderm')->closest('.form-row')->after($supplier);

if(common::hasPriv('user', 'unitPrice'))
{
    $unitPrice = formRow
    (
        formGroup
        (
            set::width('1/2'),
            set::label($lang->user->unitPrice),
            set::name('unitPrice'),
            set::control('number'),
            set::value($user->unitPrice)
        )
    );
    query('#genderm')->closest('.form-row')->after($unitPrice);
}
