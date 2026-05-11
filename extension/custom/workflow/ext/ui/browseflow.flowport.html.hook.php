<?php
namespace zin;
global $lang;

$html = hasPriv('workflow', 'import') ? btn
(
    set(array(
        'className' => 'primary',
        'icon'      => 'import',
        'text'      => $lang->import,
        'url'       => createLink('workflow', 'import'),
    ))
) : null;

query('#actionBar')->append($html);
