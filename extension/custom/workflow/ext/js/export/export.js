$(function()
{
    $('#exportPluginButton').on('click', function()
    {
        $('<input />').attr('type', 'hidden').attr('name', 'type').attr('value', 'plugin').appendTo('#exportForm');
        $('#exportForm').submit();
    });

    $('#saveButton').on('click', function()
    {
        $('<input />').attr('type', 'hidden').attr('name', 'type').attr('value', 'save').appendTo('#exportForm');
        $('#exportForm').submit();
    });
});