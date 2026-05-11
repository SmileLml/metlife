<?php
namespace zin;

hook('afterProfileTable2', function($user) use ($lang) {
    return h::table
    (
        h::tr
        (
            h::th($lang->user->supplierType),
            h::td(zget($lang->user->supplierTypeList, $user->supplierType, '')),
            h::th($lang->user->supplier),
            h::td($user->supplier)
        )
    );
});
