/**
 * Changed SCM.
 *
 * @param  string $scm
 * @access public
 * @return void
 */
window.onScmChange = function()
{
    if(typeof scmList == 'undefined' || !scmList) return;

    var scm = $('[name=SCM]').val();
    if(!scm)
    {
        for(i in scmList)
        {
            scm = i;
            break;
        }
    }

    (scm == 'Git') ? $('.tips-git').removeClass('hidden') : $('.tips-git').addClass('hidden');

    if(scm != 'Subversion')
    {
        $('.account-fields').addClass('hidden');
        $('#path').attr('placeholder', pathGitTip);
        $('#client').attr('placeholder', clientGitTip);
        if(!client) $('#client').val('/usr/bin/git');
    }
    else
    {
        $('.account-fields').removeClass('hidden');
        $('#path').attr('placeholder', pathSvnTip);
        $('#client').attr('placeholder', clientSvnTip);
        if(!client) $('#client').val('/usr/bin/svn');
    }

    if(scm == 'Git' || scm == 'Subversion')
    {
        $('.service').toggle(false);
        $('.hide-service').toggle(true);
    }
    else
    {
        $('.service').toggle(true);
        if(scm == 'Gitea' || scm == 'Gogs')
        {
            $('.hide-service').each(function()
            {
                if(!$(this).hasClass('hide-git')) $(this).toggle(true);
            });
            $('.hide-git').toggle(false);
        }
        else
        {
            $('.hide-service').toggle(false);
        }

        var url = $.createLink('repo', 'ajaxGetHosts', "scm=" + scm);
        $.getJSON(url, function(data)
        {
            const $hostPicker = $('#serviceHost').zui('picker');
            $hostPicker.render({items: data});
            $hostPicker.$.clear();
        });
    }
}

window.onProjectChange = function()
{
    const $picker    = $('#serviceProject').zui('picker');
    const selections = $picker.$.state.selections;

    const serviceProject = selections.length > 0 ? selections[0].text : '';
    if(!serviceProject)
    {
        $('#name').val('');
        $('#azureCollectionName').val('');
        $('#azureProjectName').val('');
        return;
    }
    else
    {
        let path           = selections[0].parent;
        let pathParts      = path.split('/').filter(part => part !== '');
        let collectionName = pathParts[0] || '';
        let projectName    = pathParts[1] || '';
        $('#name').val(serviceProject);
        $('#azureCollectionName').val(collectionName);
        $('#azureProjectName').val(projectName);
    }
}
