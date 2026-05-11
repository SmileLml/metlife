
window.renderCell = function(result, {col, row})
{
    if(col.name === 'name')
    {
        const iconHtml = '<i class="icon card-icon mr-2 icon-' + (row.data.kind == 'dir' ? 'folder text-warning' : 'file-text-alt') + '"></i>';
        result[0] = {html: iconHtml + '<a href="' + row.data.link + '" data-app="' + appTab + '">' + row.data.name + '</a>', className: row.data.account ? '' : 'hidden'};

        return result;
    }

    if(col.name === 'originalComment')
    {
        result[0] = {html:'<span class="repo-comment">' + row.data.comment + '</span>'};

        return result;
    }

    // todo: 处理 Azure 仓库的提交信息
    if(col.name === 'revision' && row.data.scm == 'Azure')
    {
        result[0] = {html:'<span class="repo-revision">' + row.data.revision + '</span>'};

        return result;
    }

    return result;
};

window.afterRender = function()
{
    if(repo.SCM != 'Gitlab' && repo.SCM != 'Azure') return;

    const dtable = $('#table-repo-browse').zui('dtable');
    if(!dtable) return;

    const oldData = dtable.options.data;;
    if(oldData.length == 0) return;

    // 如果正在加载提交信息或已经加载提交信息，直接返回
    if(!dtable.repoID || dtable.repoID != repo.id || !dtable.branch || dtable.branch != base64BranchID || !dtable.path || dtable.path != path)
    {
        dtable.isLoadingCommits   = false;
        dtable.isLoadedAllCommits = false;
    }

    dtable.repoID = repo.id;
    dtable.path = path;
    dtable.branch = base64BranchID;
    if(dtable.isLoadingCommits || dtable.isLoadedAllCommits) return;

    // 设置正在加载提交信息
    dtable.isLoadingCommits = true;

    // 获取下一个需要加载提交信息的行
    const nextCommitRowIndex = oldData.findIndex(row => !row.revision);
    if(nextCommitRowIndex < 0) {
        // 如果没有需要加载提交信息的行，设置已经加载提交信息
        dtable.isLoadedAllCommits = true;
        return;
    }

    const nextCommitRow = oldData[nextCommitRowIndex];
    $.post(
        $.createLink('repo', 'ajaxGetFileCommitInfo'),
        {repoID: repo.id, branch: branch, path: nextCommitRow.path, branchOrTag: branchOrTag}
    ).then(rowData =>
    {
        const commit = JSON.parse(rowData);

        // 取消设置正在加载提交信息
        dtable.isLoadingCommits = false;

        // 合并行数据和提交信息
        oldData[nextCommitRowIndex].date     = commit.authoredDate;
        oldData[nextCommitRowIndex].account  = commit.author ? (commit.author.username ? commit.author.username : commit.author.name) : commit.authorName;
        oldData[nextCommitRowIndex].comment  = commit.comment;
        oldData[nextCommitRowIndex].revision = commit.sha;

        // 重新渲染表格
        dtable.render({data: oldData});
    });
}

/**
 * commit表格渲染跳转链接。
 * Render jump link of version.
 *
 * @access public
 * @return void
 */
window.renderCommentCell = function(result, {col, row})
{
    // todo: 处理 Azure 仓库的提交信息
    if(col.name === 'revision' && row.data.scm != 'Azure')
    {
        result[0] = {html:'<a href="' + row.data.link + '" data-app="' + appTab + '">' + row.data.revision + '</a>', style:{flexDirection:"column"}};

        return result;
    }

    if(col.name === 'originalComment')
    {
        result[0] = {html:'<span class="repo-comment">' + row.data.comment + '</span>', style:{flexDirection:"column"}};

        return result;
    }

    return result;
};
