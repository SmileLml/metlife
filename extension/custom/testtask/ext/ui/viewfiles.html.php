<?php
/**
 * The testtask view file of testtask module of ZenTaoPMS.
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Tingting Dai <daitingting@easycorp.ltd>
 * @package     testtask
 * @link        https://www.zentao.net
 */
namespace zin;

$isInModal = isAjaxRequest('modal');

data('testtask', $task);
detailHeader
(
    to::title
    (
        entityLabel
        (
            set(array('entityID' => $task->id, 'level' => 1, 'text' => $task->name))
        ),
        $task->deleted ? span(setClass('label danger'), $lang->testtask->deleted) : null
    )
);

detailBody
(
    sectionList
    (
        fileList
        (
            set::files($task->files),
            set::padding(false),
            set::showEdit(true),
        )
    ),
);

render($isInModal ? 'modalDialog' : 'page');
