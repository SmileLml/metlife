<?php

class azureModel extends model
{
    /**
     * 检测 token 是否有效。
     * 
     * @param  string $url
     * @param  string $token
     * @return array|bool
     * @access public
     */
    public function checkTokenAccess($url = '', $token = '')
    {
        $apiUrl = rtrim($url, '/') . '/_apis/connectionData';

        $response = commonModel::http($apiUrl, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->buildHeaders($token), 'json', 'GET', 30, true);

        if(!empty($response['errno']) && $response['errno'] !== 0) return array('result' => false, 'httpCode' => 0, 'message' => $response['info']['error'] ?? $this->lang->azure->error->unknown);

        $httpCode = $response[1] ?? 0;
        if($httpCode === 0) return array('result' => false, 'httpCode' => 0, 'message' => $this->lang->azure->error->invalidResponse);

        $body    = $response['body'] ?? '';
        $decoded = null;
        if(!empty($body))
        {
            $decoded = json_decode($body);
            if(json_last_error() !== JSON_ERROR_NONE) $decoded = null;
        }

        if($httpCode !== 200)
        {
            $errorMessage = $this->extractErrorMessage($httpCode, $decoded, $body);
            return array('result' => false, 'httpCode' => $httpCode, 'message' => $errorMessage);
        }

        if(!$decoded || empty($decoded->authenticatedUser)) return array('result' => false, 'httpCode' => 200, 'message' => $this->lang->azure->error->missingAuthenticatedUser);

        return array('result'  => true, 'httpCode' => 200, 'data' => $decoded->authenticatedUser);
    }

    /**
     * 构造 Azure DevOps API 请求头
     *
     * @param  string $token
     * @return array
     */
    private function buildHeaders($token = '')
    {
        $basicAuth = base64_encode(':' . $token);

        $headers = array();
        $headers[] = 'Authorization: Basic ' . $basicAuth;
        $headers[] = 'Accept: application/json';
        $headers[] = 'X-TFS-FedAuthRedirect: Suppress';
        $headers[] = 'X-VSS-ForceMsaPassThrough: true';

        return $headers;
    }

    /**
     * 从错误响应中提取可读的错误信息
     *
     * @param  int         $httpCode
     * @param  object|null $decoded
     * @param  string      $rawBody
     * @return string
     */
    private function extractErrorMessage($httpCode, $decoded, $rawBody)
    {
        if($decoded && !empty($decoded->message)) return $decoded->message;

        if($decoded && !empty($decoded->error->message)) return $decoded->error->message;

        $preview = strlen($rawBody) > 200 ? substr($rawBody, 0, 200) . '...' : $rawBody;

        return ($preview ?: $this->lang->azure->error->noErrorDetails);
    }

    /**
     * 获取azure根据id。
     * Get a azure by id.
     *
     * @param  int $id
     * @access public
     * @return object|false
     */
    public function getByID($id)
    {
        return $this->loadModel('pipeline')->getByID($id);
    }

    /**
     * 获取azure列表。
     * Get azure list.
     *
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($orderBy = 'id_desc', $pager = null)
    {
        $azureList = $this->loadModel('pipeline')->getList('azure', $orderBy, $pager);

        return $azureList;
    }

    /**
     * Get azure api base url and header by id.
     *
     * @param  int    $azureID
     * @param  string $collection
     * @param  string $project
     * @param  string $service
     * @param  string $api
     * @access public
     * @return array
     */
    public function getApiRoot($azureID, $collection = '', $project = '', $service = '', $api = '')
    {
        $azure = $this->loadModel('pipeline')->getByID($azureID);
        if(!$azure) return array('', array());

        return array(rtrim($azure->url, '/') . "/{$collection}/{$project}/_apis/{$service}/{$api}", $this->buildHeaders($azure->token));
    }

    /**
     * 获取Azure DevOps 集合
     * Ajax get Azure collections by server.
     *
     * @param  int    $azureID
     * @access public
     * @return array
     */
    public function apiGetCollections($azureID)
    {
        list($apiRoot, $headers) = $this->getApiRoot($azureID, '', '' ,'projectcollections', '');

        if(!$apiRoot) return array();

        $result = json_decode(commonModel::http($apiRoot, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $headers));
        if(empty($result) || empty($result->value) || !is_array($result->value)) return array();

        return $result->value;
    }

    /**
     * 获取Azure DevOps项目
     * Ajax get Azure projects by server.
     *
     * @param  int    $azureID
     * @access public
     * @return array
     */
    public function apiGetProjects($azureID)
    {
        $collections = $this->apiGetCollections($azureID);
        if(empty($collections)) return array();

        $repositories = array();
        foreach($collections as $collection)
        {
            list($apiRoot, $headers) = $this->getApiRoot($azureID, $collection->name, '', 'git', 'repositories');
            if(!$apiRoot) continue;

            $result = json_decode(commonModel::http($apiRoot, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $headers));
            foreach($result->value as &$repository)
            {
                $repository->collectionID   = $collection->id;
                $repository->collectionName = $collection->name;
            }
            $repositories = array_merge($repositories, $result->value);
        }

        return $repositories;
    }

    /**
     * 添加一个推送和合并请求事件的webhook到Azure项目。
     * Add webhook with push and merge request events to Azure project.
     *
     * @param  object $repo
     * @param  string $token
     * @access public
     * @return bool|array
     */
    public function addPushWebhook($repo, $token = '')
    {
        return true;
    }

    /**
     * 更新版本库的代码地址。
     * Update repo code path.
     *
     * @param  int    $azureID
     * @param  string $collectionName
     * @param  string $projectName
     * @param  string $serviceProject
     * @param  int    $repoID
     * @access public
     * @return string
     */
    public function updateCodePath($azureID, $collectionName, $projectName, $serviceProject, $repoID)
    {
        $project = $this->apiGetSingleProject($azureID, $collectionName, $projectName, $serviceProject);
        if(is_object($project) and !empty($project->remoteUrl))
        {
            $this->dao->update(TABLE_REPO)->set('path')->eq($project->remoteUrl)->where('id')->eq($repoID)->exec();
            return $project->remoteUrl;
        }

        return '';
    }

    /**
     * Get a project by api.
     *
     * @param  int    $azureID
     * @param  string $collectionName
     * @param  string $projectName
     * @param  string $repositorieID
     * @access public
     * @return object|null
     */
    public function apiGetSingleProject($azureID, $collectionName, $projectName, $repositorieID)
    {
        list($apiRoot, $headers) = $this->getApiRoot($azureID, $collectionName, $projectName, 'git', "repositories/{$repositorieID}");
        if(!$apiRoot) return null;

        $repositorie = json_decode(commonModel::http($apiRoot, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $headers));

        if(empty($repositorie) || empty($repositorie->id)) return null;

        if(!empty($repositorie->name) && !empty($repositorie->webUrl) && !empty($repositorie->remoteUrl))
        {
            $repositorie->name_with_namespace = $repositorie->project->name . '/' . $repositorie->name;
            $repositorie->path_with_namespace = $repositorie->project->name . '/' . $repositorie->name;
            $repositorie->http_url_to_repo    = $repositorie->webUrl;

            $azure = $this->fetchByID($azureID);
            $repositorie->tokenCloneUrl = $repositorie->remoteUrl;
            $repositorie->baseToken     = base64_encode(':' . $azure->token);
        }

        return $repositorie;
    }








    /**
     * 通过API获取Gitea用户列表。
     * Get gitea user list.
     *
     * @param  int    $azureID
     * @param  bool   $onlyLinked
     * @access public
     * @return array
     */
    public function apiGetUsers($azureID, $onlyLinked = false)
    {
        // todo: get azure users by api
    }

    /**
     * 获取gitlab 提交列表。
     * Get Gitlab commits.
     *
     * @param  object $repo
     * @param  string $entry
     * @param  object $pager
     * @param  string $begin
     * @param  string $end
     * @param  object $query
     * @access public
     * @return array
     */
    public function getCommits($repo, $entry, $pager = null, $begin = '', $end = '', $query = null, $branchOrTag = 'branch')
    {
        $scm = $this->app->loadClass('scm');
        $scm->setEngine($repo);

        $comments = $scm->engine->getCommitsByPath($entry, $branchOrTag, isset($pager->recPerPage) ? $pager->recPerPage : 10, isset($pager->pageID) ? $pager->pageID : 1);

        if(!is_array($comments)) return array();

        if(isset($pager->recTotal)) $pager->recTotal = count($comments) < $pager->recPerPage ? $pager->recPerPage * $pager->pageID : $pager->recPerPage * ($pager->pageID + 1);

        $commitIds = array();
        foreach($comments as $comment)
        {
            $commitDate = isset($comment->author->date) ? $comment->author->date : $comment->committed_date;

            $comment->revision        = $comment->id;
            $comment->originalComment = $comment->comment;
            $comment->committed_date  = $commitDate;
            $comment->comment         = $this->loadModel('repo')->replaceCommentLink($comment->comment);
            $comment->committer       = isset($comment->author->name) ? $comment->author->name : $comment->committer_name;
            $comment->time            = date("Y-m-d H:i:s", strtotime($commitDate));
            $commitIds[]              = $comment->id;
        }

        $commitCounts = $this->dao->select('revision,commit')->from(TABLE_REPOHISTORY)->where('revision')->in($commitIds)->fetchPairs();
        foreach($comments as $comment) $comment->commit = !empty($commitCounts[$comment->id]) ? $commitCounts[$comment->id] : '';

        return $comments;
    }

    /**
     * 获取文件最后一次提交信息。
     * Get file last commit info.
     *
     * @param  object $repo
     * @param  string $path
     * @param  string $branch
     * @param  string $branchOrTag
     * @access public
     * @return object|array|null
     */
    public function getFileLastCommit($repo, $path, $branch = 'HEAD', $branchOrTag = 'branch')
    {
        $scm = $this->app->loadClass('scm');
        $scm->setEngine($repo);
        $file = $scm->engine->files('/' . $path, $branch, $branchOrTag);

        if(!isset($file->revision)) return null;

        return $file;
    }
}
