window.onSupplierTypeChange = function(event)
{
    var value = $(event.target).val();
    var $supplier = $('[name="supplier"]');
    if($supplier.length > 0)
    {
        var $formGroup = $supplier.closest('.form-group');
        if($formGroup.length > 0)
        {
            var $label = $formGroup.find('.form-label');
            if(value == 2)
            {
                $formGroup.addClass('required');
                $supplier.attr('required', 'required');
                $label.addClass('required');
            }
            else
            {
                $formGroup.removeClass('required');
                $supplier.removeAttr('required');
                $label.removeClass('required');
            }
        }
    }
}

$(function() {
    setTimeout(() => {
        window.onSupplierTypeChange({target: 1});
    }, 200);
});