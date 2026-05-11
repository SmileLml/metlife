$(document).ready(function()
{
    const maxStep = getMaxStep();
    
    updateButtonState(1);

    $('a[data-step]').on('click', function(e)
    {
        e.preventDefault();

        const targetStep = $(this).data('step');

        $('.stepBtn').removeClass('active');
        $(this).parent().addClass('active');

        $('.content').removeClass('active');
        $('#step' + targetStep).addClass('active');

        updateButtonState(targetStep);
    });

    $('#submitImportBtn').on('click', function()
    {
        const currentStep = getCurrentStep();
        
        if(currentStep === maxStep) 
        {
            $('#importForm').submit();
        } 
        else 
        {
            $('a[data-step="' + (currentStep + 1) + '"]').click();
        }
    });

    function updateButtonState(step) 
    {
        const $btn = $('#submitImportBtn');
        if(step === maxStep) 
        {
            $btn.text(save);
            $btn.removeClass('success btn-primary').addClass('next btn-primary');
        } 
        else 
        {
            $btn.text(nextStep);
            $btn.removeClass('next btn-primary').addClass('success btn-primary');
        }
    }

    function getCurrentStep() 
    {
        const $activeStep = $('.stepBtn.active a');
        return parseInt($activeStep.data('step'));
    }

    function getMaxStep() 
    {
        const $steps = $('.stepBtn a[data-step]');
        let maxStep = 1;
        $steps.each(function() 
        {
            const step = parseInt($(this).data('step'));
            if(step > maxStep) maxStep = step;
        });
        return maxStep;
    }
});