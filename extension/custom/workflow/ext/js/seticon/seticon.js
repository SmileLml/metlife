$('#icon').picker({
    optionRender: optionRender,
    selectionTextRender: textRender
});

function optionRender($option)
{
    var build = $option.attr('data-value');
    var optionText = $option.find('.picker-option-text').html();
    $option.find('.picker-option-text').replaceWith("<i class='icon icon-" + build + "'>    " + optionText + " </i>");
}

function textRender($text, b, c)
{
    $text.empty();
    $text.addClass('preference-selection');
    var build = c.value;
    $text.prepend('<i class="icon icon-' + build + '">    ' + build + '</i>')
    return $text;
}
