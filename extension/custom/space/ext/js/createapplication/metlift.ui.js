
window.onChangeAppType = function(event)
{
    const appType = $(event.target).val();

    if(appType == 'jenkins' || appType == 'sonarqube' || appType == 'nexus')
    {
        $('div.jenkins').removeClass('hidden');
        if(appType == 'jenkins')
        {
            $('div.token').removeClass('hidden');
            $('div.password .form-label').removeClass('required');
        }
        else
        {
            $('div.token').addClass('hidden');
            $('div.password .form-label').addClass('required');
        }
    }
    else
    {
        $('div.jenkins').addClass('hidden');
        $('div.token').removeClass('hidden');
    }

    $('#url').attr('placeholder', '');
    $('#token').attr('placeholder', '');
    $('#account').attr('placeholder', '');
    $('#password').attr('placeholder', '');
    switch(appType)
    {
        case 'gitlab':
            $('#createAppForm').attr('action', $.createLink('gitlab', 'create'));
            $('#url').attr('placeholder', gitlabUrlTips);
            $('#token').attr('placeholder', gitlabTokenTips);
            break;
        case 'gitea':
            $('#createAppForm').attr('action', $.createLink('gitea', 'create'));
            break;
        case 'gogs':
            $('#createAppForm').attr('action', $.createLink('gogs', 'create'));
            break;
        case 'jenkins':
            $('#createAppForm').attr('action', $.createLink('jenkins', 'create'));
            $('#token').attr('placeholder', jenkinsTokenTips);
            $('#password').attr('placeholder', jenkinsPasswordTips);
            break;
        case 'sonarqube':
            $('#createAppForm').attr('action', $.createLink('sonarqube', 'create'));
            $('#url').attr('placeholder', sonarqubeUrlTips);
            $('#account').attr('placeholder', sonarqubeAccountTips);
            break;
        case 'nexus':
            $('#createAppForm').attr('action', $.createLink('instance', 'createExternalApp', 'type=nexus'));
            break;
        case 'azure':
            $('#createAppForm').attr('action', $.createLink('azure', 'create'));
            $('#url').attr('placeholder', azureUrlTips);
            $('#token').attr('placeholder', azureTokenTips);
            break;
    }
}
