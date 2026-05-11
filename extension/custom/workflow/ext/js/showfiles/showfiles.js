$(function()
{
    var $cardContainers = $('#cardMode > [class^="col-md-"], [class^="col-sm-"]');
    var $cardContainer  = $('#cardMode');

    $('.import-button').click(function(event)
    {
        let fileID = $(event.target).data('file');
        let importUrl = createLink('workflow', 'import', 'id=' + fileID);

        window.location.href = importUrl;
    })

    $('#sortField').on('change', function()
    {
        sortCards();
    });

    $('#sortDirection').on('click', function(e)
    {
        e.preventDefault();
        var currentDirection = $(this).data('direction');
        var newDirection     = currentDirection === 'asc' ? 'desc' : 'asc';

        $(this).data('direction', newDirection);
        $(this).attr('title', newDirection === 'asc' ? sortAsc : sortDesc);

        var $sortIcon = $(this).find('i');
        $sortIcon.removeClass('icon-chevron-double-up icon-chevron-double-down').addClass('icon-chevron-double-' + (newDirection === 'asc' ? 'up' : 'down'));

        sortCards();
    });

    $('#searchBtn').on('click', function()
    {
        filterCards();
    });

    $('#resetBtn').on('click', function()
    {
        $('#searchForm')[0].reset();
        filterCards();
    });

    // 排序
    function sortCards()
    {
        var sortField     = $('#sortField').val();
        var sortDirection = $('#sortDirection').data('direction');
        var $visibleCards = $cardContainers.filter(':visible').detach().toArray();

        // 对卡片进行排序
        $visibleCards.sort(function(a, b)
        {
            var $a = $(a);
            var $b = $(b);
            var valueA, valueB;

            valueA = String($a.data(sortField.toLowerCase())).toLowerCase();
            valueB = String($b.data(sortField.toLowerCase())).toLowerCase();

            if(valueA < valueB) return sortDirection === 'asc' ? -1 : 1;
            if(valueA > valueB) return sortDirection === 'asc' ? 1 : -1;

            return 0;
        });

        // 重新插入排序后的卡片
        $cardContainer.append($visibleCards);
    }

    // 搜索
    function filterCards()
    {
        var name          = $('input[name="name"]').val().toLowerCase();
        var exportedBy    = $('input[name="exportedBy"]').val().toLowerCase();
        var exportDate    = $('input[name="exportDate"]').val().toLowerCase();
        var exportComment = $('input[name="exportComment"]').val().toLowerCase();

        $cardContainers.show();

        $cardContainers.each(function()
        {
            var $card   = $(this);
            var matches = true;

            if(name          && String($card.data('name')).toLowerCase().indexOf(name) === -1) matches = false;
            if(exportedBy    && String($card.data('exportedby')).toLowerCase().indexOf(exportedBy) === -1) matches = false;
            if(exportDate    && String($card.data('exportdate')).toLowerCase().indexOf(exportDate) === -1) matches = false;
            if(exportComment && String($card.data('exportcomment')).toLowerCase().indexOf(exportComment) === -1) matches = false;

            $card.toggle(matches);
        });

        // 高亮搜索词
        removeHighlights();
        highlightSearchTerms(name, 'name');
        highlightSearchTerms(exportedBy, 'exportedby');
        highlightSearchTerms(exportDate, 'exportdate');
        highlightSearchTerms(exportComment, 'exportcomment');
    }

    // 移除高亮效果
    function removeHighlights()
    {
        $('.highlightText').each(function()
        {
            $(this).after($(this).text()).remove();
        });
    }

    // 高亮搜索词
    function highlightSearchTerms(term, field)
    {
        if(!term) return;

        $('.flow-block').each(function()
        {
            var $block = $(this);
            var content = '';

            switch(field)
            {
                case 'name':
                    content = $block.find('.title').text();
                    break;
                case 'exportedby':
                    content = $block.find('.info .text-primary:first').text();
                    break;
                case 'exportdate':
                    content = $block.find('.info .text-primary:last').text();
                    break;
                case 'exportcomment':
                    content = $block.find('.text-muted').text();
                    break;
            }

            if(content.toLowerCase().indexOf(term) !== -1)
            {
                var regex = new RegExp(term.replace(/[-[\]{}()*+?.,\\^$|#\s]/g, '\\$&'), 'gi');
                var highlighted = content.replace(regex, function(match)
                {
                    return '<span class="highlightText">' + match + '</span>';
                });

                // 更新内容
                switch(field)
                {
                    case 'name':
                        $block.find('.title').html(highlighted);
                        break;
                    case 'exportedby':
                        $block.find('.info .text-primary:first').html(highlighted);
                        break;
                    case 'exportdate':
                        $block.find('.info .text-primary:last').html(highlighted);
                        break;
                    case 'exportcomment':
                        $block.find('.text-muted').html(highlighted);
                        break;
                }
            }
        });
    }
});
