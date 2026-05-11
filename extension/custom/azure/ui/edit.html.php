<?php
declare(strict_types=1);
/**
 * The edit view file of azure module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Ke Zhao<zhaoke@easycorp.ltd>
 * @package     azure
 * @link        https://www.zentao.net
 */

namespace zin;

formPanel
(
    set::id('azureEditForm'),
    set::title($lang->azure->edit),
    set::submitBtnText($lang->save),
    set::actions(array('submit', array('text' => $lang->cancel, 'data-type' => 'submit', 'data-dismiss' => 'modal'))),
    formRow
    (
        formGroup
        (
            set::name('name'),
            set::label($lang->azure->name),
            set::value($azure->name),
        )
    ),
    formRow
    (
        formGroup
        (
            set::name('url'),
            set::label($lang->azure->url),
            set::value($azure->url),
        )
    ),
    formRow
    (
        formGroup
        (
            set::name('token'),
            set::label($lang->azure->token),
            set::value($azure->token),
        )
    ),
);
