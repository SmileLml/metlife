var kanbanHeaderLeftOffset          = 0;
var kanbanHeaderLeftOffsetNoAffixed = 0;
var kanbanHeaderBeforeLeftOffset    = 0;
var kanbanHeaderBeforeWidth         = 0;
var originalHeaderColLeft           = 0;
$(function()
{
    $("#begin").datetimepicker('setEndDate', end);
    $("#end").datetimepicker('setStartDate', begin);
    var commonOptions =
    {
        maxColHeight:         600,
        minColWidth:          typeof window.minColWidth === 'number' ? window.minColWidth : defaultMinColWidth,
        maxColWidth:          typeof window.maxColWidth === 'number' ? window.maxColWidth : defaultMaxColWidth,
        cardHeight:           87,
        displayCards:         2,
        showCount:            true,
        showZeroCount:        false,
        cardsPerRow:          window.kanbanScaleSize,
        itemRender:           renderKanbanItem,
        virtualize:           true,
        virtualRenderOptions: {container: '#kanbanContainer>.panel-body,#kanbanContainer'},
        virtualCardList:      true,
    };

    if(data['id'] != undefined)
    {
        var $kanban = $('#kanban-' + type);
        if($kanban.length) return updateKanban(type, data);
        $kanban = $('<div id="kanban-' + type + '" data-id="' + type + '"></div>').appendTo('#kanbans');
        $kanban.kanban($.extend({data: data}, commonOptions));
    }
    else
    {
        $('#emptyBox').removeClass('hidden');
    }

    kanbanHeaderLeftOffset  = $('.kanban-header.kanban-header-has-parent').offset().left;
    kanbanHeaderBeforeWidth = $('.kanban-cols.kanban-header-cols').width();
    originalHeaderColLeft   = $('.kanban-cols.kanban-header-cols').css('left');

    $kanban.find('.kanban-lane-col:not([data-type="EMPTY"])').each(function()
    {
        var $col = $(this);
        var items = $col.children('.kanban-lane-items')[0];
        $col.toggleClass('has-scrollbar', items.scrollHeight > items.clientHeight);
    });
    $(".kanban-item").on("dblclick", function (event) {
        if (!event.target.closest(".icon-message") && !event.target.closest(".title")) {
            var dataId = event.currentTarget.getAttribute("data-id");
            url  = createLink('task','edit','taskID=' + dataId ,'',true);
            var anchorElement = $(".title2.iframe[data-toggle='modal'][data-width='80%']");
            anchorElement.attr("href", url);
            anchorElement.get(0).click();
        }
    });

    $('#kanbanContainer').scroll(function() {
        var scrollDistance = $(this).scrollLeft() - 20;
        var kanbanHeader   = $('.kanban-header.kanban-header-has-parent');

        kanbanHeaderBeforeLeftOffset = scrollDistance;
        if(kanbanHeader.parent().hasClass('kanban-affixed'))
        {
            $('.kanban-cols.kanban-header-cols').css('left', -scrollDistance + 'px');
        }
        else
        {
            kanbanHeaderLeftOffsetNoAffixed = scrollDistance;
            kanbanHeader.css('left', -kanbanHeaderLeftOffsetNoAffixed + 'px');
        }
    });

    var kanbanHeader = $('.kanban-header.kanban-header-has-parent');
    var kanbanCols   = $('.kanban-cols.kanban-header-cols');

    var observerCallback = function(mutationsList, observer)
    {
        for(var mutation of mutationsList)
        {
            if(mutation.type === 'attributes' && mutation.attributeName === 'style')
            {
                var target = $(mutation.target);
                if(target.hasClass('kanban-header-has-parent'))
                {
                    if(target.parent().hasClass('kanban-affixed'))
                    {
                        target.css('left', kanbanHeaderLeftOffset);
                    }
                    else
                    {
                        target.css('left', 0);
                    }
                }
                else if(target.hasClass('kanban-header-cols'))
                {
                    if(target.parent().parent().hasClass('kanban-affixed'))
                    {
                        target.css('width', kanbanHeaderBeforeWidth);
                        target.css('left', -kanbanHeaderBeforeLeftOffset);
                    }
                    else
                    {
                        target.css('left', 0 + originalHeaderColLeft);
                    }
                }
            }
        }
    };

    var observer = new MutationObserver(observerCallback);
    var config   = { attributes: true, attributeFilter: ['style'] };

    observer.observe(kanbanHeader[0], config);
    observer.observe(kanbanCols[0], config);
});

$('#searchBtn').click(function()
{
    var objectID     = Base64.encode(encodeURIComponent($('#objectID').val()));
    var begin        = $('#begin').val().replace(/\-/g, '');
    var end          = $('#end').val().replace(/\-/g, '');
    var taskName     = Base64.encode(encodeURIComponent($('#taskName').val()));
    var subStatusVal = $('#subStatus').val();
    var subStatus    = subStatusVal ? Base64.encode(encodeURIComponent(subStatusVal)) : '';

    var cp_url = createLink('kanban', 'ajaxObjectIDParams');
    $.post(cp_url, {objectID: objectID}, function(res)
    {
        location.href = createLink('kanban', 'taskKanban', 'type=' + type + '&objectID=objectIDParams' + '&subStatus=' + subStatus + '&begin=' + begin + '&end=' + end + '&taskName=' + taskName);
    });
});

$('#begin, #end').change(function()
{
    $("#begin").datetimepicker('setEndDate', $('#end').val());
    $("#end").datetimepicker('setStartDate', $('#begin').val());
});

/** Get card height */
function getCardHeight()
{
    return [59, 59, 62, 62, 47][window.kanbanScaleSize];
}
/**
 * Updata kanban data
 * @param {string} kanbanID Kanban id
 * @param {Object} data     Kanban data
 */
function updateKanban(kanbanID, data)
{
    var $kanban = $('#kanban-' + kanbanID);
    if(!$kanban.length) return;

    if(data == null)
    {
        $kanban.hide();
        return false;
    }
    $kanban.show();

    $kanban.data('zui.kanban').render(data);
    resetKanbanHeight();
    return true;
}

/* Hide contextmenu when page scroll */
$(window).on('scroll', function()
{
    updateRegionTabAffixState();
    $('.datetimepicker').css('display', 'none');
    $('#begin,#end').blur();
    $('#objectID_chosen').removeClass('chosen-container-active').removeClass('chosen-with-drop');
});


/**
 * Update kanban affix state for all boards in page.
 *
 * @access public
 * @return void
 */
function updateRegionTabAffixState()
{
    var $kanbanContainer = $('#kanbanContainer');
    var kanbanContainer  = $kanbanContainer[0].getBoundingClientRect();
    var $regionTabs      = $('#reginHeaderBox');
    var regionTabs       = $regionTabs[0].getBoundingClientRect();
    var kanbanHeader     = $('.kanban-header.kanban-header-has-parent');

    if(!kanbanHeader.parent().hasClass('kanban-affixed'))
    {
        kanbanHeader.css('left', -kanbanHeaderLeftOffsetNoAffixed + 'px');
    }

    if(type == 'user')
    {
        $('#reginHeaderBox + #kanbanContainer .kanban-board > .kanban-header').css('margin-top', 0);
        $('#reginHeaderBox.affixed + #kanbanContainer .kanban-board.kanban-affixed > .kanban-header').css('margin-top', 80 + $('#conditionBox').height());
    }

    if(regionTabs.top <= 0 && !$regionTabs.hasClass('affixed'))
    {
        $regionTabs.addClass('affixed');
        $regionTabs.css('width', $regionTabs.parent().width());
    }
    else if($regionTabs.hasClass('affixed') && kanbanContainer.top > 44)
    {
        $regionTabs.removeClass('affixed');
    }
}

/**
 * The function for rendering kanban item
 */
function renderKanbanItem(item, $item)
{
    if(canView)  $title = '<a class="title iframe" data-toggle="modal" data-width="80%"></a>';
    if(!canView) $title = '<span class="title"></span>';
    if(canView) $title2 =  '<a class="title2 iframe" data-toggle="modal" data-width="80%"></a>'
    var $data = $item.children('.neddDiscuss');
    if(!$data.length) $data = $(
      [
          '<div class="neddDiscuss">',
          '<span class="icon icon-message" ondblclick="changeColorClick('+item.id+')"></span>',
          $title,
          $title2,
          '</div>'
      ].join('')).appendTo($item);

    var $neddDiscuss = $data.children('.icon-message');
    if(item.neddDiscuss == '1' )
    {
        $neddDiscuss.css('color', 'red');
    }
    else if(item.neddDiscuss == '2')
    {
        $neddDiscuss.css('color', '#33cc33');
    }
    else
    {
        $neddDiscuss.css('display', 'none');
    }

    /* Set task title. */
    var $title = $data.children('.title');
    if(canView) $title = $title.attr('href', createLink('task', 'view', 'cardID=' + item.id, '', true));
    $title.text(item.name).attr('title', item.name);
    var $info = $item.children('.info');
    if(!$info.length) $info = $(
        [
            '<div class="info">',
            '<span class="pri"></span>',
            '<span class="estimate label label-light"></span>',
            '<span class="time label label-light"></span>',
            '<div class="user"></div>',
            '</div>'
        ].join('')).appendTo($item);

    $item.data('card', item);

    /* Set hours. */
    var hoursTitle = item.status == 'wait' ? kanbancardLang.estimate : kanbancardLang.left;
    $info.children('.estimate').text(hoursTitle + item.hours + kanbancardLang.lblHour).attr('title', hoursTitle + item.hours + kanbancardLang.lblHour);
    $info.children('.pri')
        .attr('class', 'pri' + (item.pri ? ' label-pri label-pri-' + item.pri : ''))
        .text(item.pri);

    /* Set date. */
    var $time = $info.children('.time');
    $time.text($.zui.formatDate(item.date, 'yyyy-MM-dd')).attr('title', $.zui.formatDate(item.date, 'yyyy/MM/dd')).show();
    if(item.delay) $time.parent().parent().addClass('card-delay');

    /* Set Assign to. */
    var $user = $info.children('.user');
    $user.html(renderUsersAvatar(item.assignedTo, item.assignedToName)).attr('title', item.assignedToName);

    /* Set progress. */
    var $progress = $item.children('.progress-box');
    if(!$progress.length) $progress = $('<div class="progress-box"><div class="progress"><div class="progress-bar" aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width: ' + item.progress + '%;"></div></div><div class="progress-number">' + item.progress + '%</div></div>').appendTo($item);
    $progress.find('.progress-bar').css('width', item.progress + '%');
    $progress.find('.progress-number').html(item.progress + '%');
}
function changeColorClick(id,neddDiscuss)
{
    url = createLink('kanban', 'changeTaskKanban', 'taskID=' + id,'', true);
    fetch(url)
      .then(response => response.json())
      .then(data => {
          if(data['changeNeddDiscuss']==1) var changeColor = 'red';
          if(data['changeNeddDiscuss']==2) var changeColor = '#33cc33';
          var targetElement = $('.kanban-item[data-id="'+id+'"]');
          targetElement.find('.icon-message').css('color', changeColor);
    })
    .catch(error => {
      console.error('Error:', error);
    });
}


/**
 * Render avatars of user.
 * @param {String|{account: string, avatar: string}} user User account or user object
 * @returns {string}
 */
function renderUsersAvatar(account, realname)
{
    return $('<div class="avatar has-text avatar-md avatar-circle iframe" title="' + realname + '" style="background: #ccc"><i class="icon icon-person"></i></div>').avatar({user: account});
}
