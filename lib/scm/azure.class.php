<?php
class azureRepo
{
    public $client;
    public $root;
    public $token;
    public $branch;
    public $branchOrTag;
    public $repo;
    public $header;

    /**
     * Construct
     *
     * @param  string $client    azure api url.
     * @param  string $root      id of azure project.
     * @param  string $username  null
     * @param  string $password  token of azure api.
     * @param  string $encoding
     * @param  object $repo
     * @access public
     * @return void
     */
    public function __construct($client, $root, $username, $password, $encoding = 'UTF-8', $repo = null)
    {
        $this->client      = $client;
        $this->root        = rtrim($root, '/') . '/';
        $this->token       = $password;
        $this->branch      = isset($_COOKIE['repoBranch']) ? $_COOKIE['repoBranch'] : 'HEAD';
        $this->branchOrTag = isset($_COOKIE['branchOrTag']) ? $_COOKIE['branchOrTag'] : 'branch';
        $this->repo        = $repo;
        $this->header      = $this->buildHeaders($this->token);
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
     * Get latest commit.
     *
     * @access public
     * @return array
     */
    public function getCommitLatest()
    {
        $api = "commits";

        $param = array();
        $param['searchCriteria.$top'] = 1;
        $param['searchCriteria.includeLinks'] = 'true';
        $param['searchCriteria.includePushData'] = 'true';
        $param['searchCriteria.includeWorkItems'] = 'true';

        $response = commonModel::http($this->root . $api . '?' . http_build_query($param), null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header, 'data', 'GET', 30, true);

        if(empty($response) || in_array($response[1] ?? 0, array(500, 404, 401))) return array();

        $body = $response['body'] ?? '';
        $data = json_decode($body);
        if(empty($data) || !isset($data->value)) return array();

        foreach($data->value as &$item)
        {
            $item->committer_name = $item->committer->name;
            $item->id             = $item->commitId;
            $item->message        = $item->comment;
            $item->committed_date = $item->committer->date;
        }

        return $data->value;
    }

    /**
     * Get branches.
     *
     * @access public
     * @return array
     */
    public function branch()
    {
        $repository = json_decode(commonModel::http($this->root, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header));

        if(empty($repository)) return array();

        $defaultBranch = $repository->defaultBranch;

        $branches          = array();
        $continuationToken = null;

        do {
            $queryParts = array();
            $queryParts[] = '$top=100';
            $queryParts[] = 'filter=heads';

            if($continuationToken) $queryParts[] = 'continuationToken=' . trim($continuationToken);

            $queryString = implode('&', $queryParts);
            $apiPath     = "refs";

            $response = commonModel::http($this->root . $apiPath . '?' . $queryString, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header, 'json', 'GET', 30, true);
            if(empty($response)) break;

            $body = $response['body'] ?? '';
            $data = json_decode($body);

            if (empty($data) || !isset($data->value)) break;

            foreach($data->value as $ref)
            {
                if(empty($ref->name)) continue;
                if($ref->name == $defaultBranch) continue;

                $branchName = str_replace('refs/heads/', '', $ref->name);
                $branches[$branchName] = $branchName;
            }

            if(empty($data->value)) break;

            $continuationToken = null;
            $headers = $response['header'] ?? array();

            if(isset($headers['x-ms-continuationtoken']))
            {
                $continuationToken = $headers['x-ms-continuationtoken'];
            }
            elseif(isset($headers['X-MS-ContinuationToken']))
            {
                $continuationToken = $headers['X-MS-ContinuationToken'];
            }

        } while($continuationToken);

        asort($branches);
        $defaultBranch = str_replace('refs/heads/', '', $defaultBranch);
        $branches      = array_merge(array($defaultBranch => $defaultBranch), $branches);

        return $branches;
    }

    /**
     * Get tags
     *
     * @param  string $path
     * @param  string $revision
     * @access public
     * @return array
     */
    public function tags($showDetail = '')
    {
        $tags              = array();
        $continuationToken = null;

        do {
            $queryParts = array();
            $queryParts[] = '$top=100';
            $queryParts[] = 'filter=tags';

            if($showDetail) $queryParts[] = 'filterContains=' . $showDetail;

            if($continuationToken) $queryParts[] = 'continuationToken=' . trim($continuationToken);

            $queryString = implode('&', $queryParts);
            $apiPath     = "refs";

            $response = commonModel::http($this->root . $apiPath . '?' . $queryString, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header, 'json', 'GET', 30, true);
            if(empty($response)) break;

            $body = $response['body'] ?? '';
            $data = json_decode($body);
            if (empty($data) || !isset($data->value)) break;

            foreach($data->value as $ref)
            {
                if(empty($ref->name)) continue;

                $tagName = str_replace('refs/tags/', '', $ref->name);
                $tags[$tagName] = $tagName;
            }

            if(empty($data->value)) break;

            $continuationToken = null;
            $headers = $response['header'] ?? array();

            if(isset($headers['x-ms-continuationtoken']))
            {
                $continuationToken = $headers['x-ms-continuationtoken'];
            }
            elseif(isset($headers['X-MS-ContinuationToken']))
            {
                $continuationToken = $headers['X-MS-ContinuationToken'];
            }

        } while ($continuationToken);

        asort($tags);
        return $tags;
    }

    /**
     * Get commits by path.
     *
     * @param  string    $path
     * @param  string    $fromRevision
     * @param  string    $toRevision
     * @param  int       $perPage
     * @param  int       $page
     * @access public
     * @return array
     */
    public function getCommitsByPath($path, $type = 'branch', $perPage = 0, $page = 1)
    {
        $path = trim($path);
        if($path == '') $path = '/';
        if($path != '/' && strpos($path, '/') !== 0) $path = '/' . $path;

        $api = "commits";

        $param = array();
        $param['searchCriteria.itemPath']            = urldecode($path);
        $param['searchCriteria.includeLinks']        = 'true';
        $param['searchCriteria.includePushData']     = 'true';
        $param['searchCriteria.includeUserImageUrl'] = 'true';
        $param['searchCriteria.includeWorkItems']    = 'true';
        if($type == 'branch')
        {
            $param['searchCriteria.itemVersion.versionType'] = 'branch';
            $param['searchCriteria.itemVersion.version']     = $this->branch;
        }
        elseif($type == 'tag')
        {
            $param['searchCriteria.itemVersion.versionType'] = 'tag';
            $param['searchCriteria.itemVersion.version']     = $this->branch;
        }
        // elseif($type == 'commit')
        // {
        //     $param['searchCriteria.itemVersion.versionType'] = 'commit';
        //     $param['searchCriteria.itemVersion.version']     =  $toRevision;
        // }

        // if($fromRevision)
        // {
        //     if($type == 'branch')
        //     {
        //         $param['searchCriteria.compareVersion.versionType'] = 'branch';
        //         $param['searchCriteria.compareVersion.version']     = empty($fromRevision) ? $this->branch : $fromRevision;
        //     }
        //     elseif($type == 'tag')
        //     {
        //         $param['searchCriteria.compareVersion.versionType'] = 'tag';
        //         $param['searchCriteria.compareVersion.version']     = empty($fromRevision) ? $this->branch : $fromRevision;
        //     }
        //     elseif($type == 'commit')
        //     {
        //         $param['searchCriteria.compareVersion.versionType'] = 'commit';
        //         $param['searchCriteria.compareVersion.version']     = $fromRevision;
        //     }
        // }

        if($perPage > 0)
        {
            $param['searchCriteria.$top']  = $perPage;
            $param['searchCriteria.$skip'] = ($page - 1) * $perPage;
        }
        else
        {
            $param['searchCriteria.$top'] = 100;
        }

        $response = commonModel::http($this->root . $api . '?' . http_build_query($param), null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header, 'data', 'GET', 30, true);

        if(empty($response) || in_array($response[1] ?? 0, array(500, 404, 401))) return array();

        $body = $response['body'] ?? '';
        $data = json_decode($body);
        if(empty($data) || !isset($data->value)) return array();

        foreach($data->value as &$item)
        {
            $item->committer_name = $item->committer->name;
            $item->id             = $item->commitId;
            $item->message        = $item->comment;
            $item->committed_date = $item->committer->date;
        }

        return $data->value;
    }


    /**
     * List files.
     *
     * @param  string $path
     * @param  string $revision
     * @access public
     * @return array
     */
    public function ls($path, $revision = 'HEAD')
    {
        $path = trim($path);
        if($path == '') $path = '/';
        if($path != '/' && strpos($path, '/') !== 0) $path = '/' . $path;

        if(!empty($this->branch)) $revision = $this->branch;
        if(!scm::checkRevision($revision)) return array();

        $api  = "items";

        $param = array();
        $param['scopePath']                     = $path;
        $param['recursionLevel']                = 'OneLevel';
        $param['versionDescriptor.versionType'] = $this->branchOrTag;
        $param['versionDescriptor.version']     = $this->branch;
        $param['includeContentMetadata']        = 'true';
        $param['includeContentMetadata']        = 'true';
        $param['includeLinks']                  = 'true';

        $list = $this->fetch($api, $param, true);
        if(empty($list)) return array();

        $infos = array();
        foreach($list as $file)
        {
            if(empty($file->path) || $file->path == $path) continue;

            $info = new stdClass();
            $info->name = basename($file->path);
            $info->kind = $file->gitObjectType == 'blob' ? 'file' : 'dir';
            $info->path = $file->path;

            if(!empty($file->latestProcessedChange))
            {
                $info->revision = zget($file->latestProcessedChange, 'commitId', '');
                $info->comment  = zget($file->latestProcessedChange, 'comment', '');
                $info->account  = $file->latestProcessedChange->committer->name;
                $info->date     = date('Y-m-d H:i:s', strtotime($file->latestProcessedChange->committer->date));
                $info->size     = 0;
            }
            else
            {
                $commits = $this->getCommitsByPath($file->path, '', '', 1);
                if(empty($commits)) continue;
                $commit = $commits[0];

                $info->revision = $commit->id;
                $info->comment  = $commit->message;
                $info->account  = $commit->committer_name;
                $info->date     = date('Y-m-d H:i:s', strtotime($commit->committed_date));
                $info->size     = 0;
            }

            $infos[] = $info;
            unset($info);
        }

        /* Sort by kind */
        foreach($infos as $key => $info) $kinds[$key] = $info->kind;
        if($infos) array_multisort($kinds, SORT_ASC, $infos);
        return $infos;
    }

    /**
     * Get files info.
     *
     * The API path requested is: "GET /projects/:id/repository/files/:file_path".
     * Known issue of Azure API: if a '%' in 'file_path', Azure API will show a error 'file_path should be a valid file path'.
     *
     * @param  string    $path
     * @param  string    $ref
     * @access public
     * @return object
     * @doc    https://docs.azure.com/ee/api/repository_files.html
     */
    public function files($path, $ref = 'master', $branchOrTag = 'branch')
    {
        $path = trim($path);
        if($path == '') $path = '/';
        if($path != '/' && strpos($path, '/') !== 0) $path = '/' . $path;

        $api  = "items";

        $param = array();
        $param['scopePath']                     = $path;
        $param['$format']                       = 'json';
        $param['latestProcessedChange']         = 'true';
        $param['versionDescriptor.version']     = $ref;
        $param['versionDescriptor.versionType'] = $branchOrTag;
        $result = $this->fetch($api, $param, false);

        if(empty($result) || empty($result->value)) return false;
        $result = $result->value[0];

        $file = new stdClass();
        $file->file_name = basename($result->path);
        $file->file_path = $result->path;
        $file->revision  = $result->commitId;

        if(!empty($result->latestProcessedChange))
        {
            $file->revision     = $result->latestProcessedChange->commitId;
            $file->sha          = $result->latestProcessedChange->commitId;
            $file->author       = isset($result->latestProcessedChange->author->email) ? $result->latestProcessedChange->author : null;
            $file->authorName   = $result->latestProcessedChange->author->name ?? '';
            $file->authoredDate = $result->latestProcessedChange->author->date ?? '';
            $file->committer    = $result->latestProcessedChange->committer->name;
            $file->comment      = $result->latestProcessedChange->comment;
            $file->message      = $result->latestProcessedChange->comment;
            $file->date         = date('Y-m-d H:i:s', strtotime($result->latestProcessedChange->committer->date));
        }

        $result = $this->fetch($api, $param, false);

        return $file;
    }


    /**
     * Cat file.
     *
     * @param  string $entry
     * @param  string $revision
     * @access public
     * @return string
     */
    public function cat($entry, $revision = 'HEAD')
    {
        $entry = trim($entry);
        if($entry == '') $entry = '/';
        if($entry != '/' && strpos($entry, '/') !== 0) $entry = '/' . $entry;

        if(!scm::checkRevision($revision)) return false;
        if($revision == 'HEAD' and $this->branch) $revision = $this->branch;

        $api  = "items";

        $param = array();
        $param['path'] = $entry;
        $param['$format'] = 'json';
        $param['versionDescriptor.version'] = $revision;
        $param['versionDescriptor.versionType'] = $this->branchOrTag;
        $param['includeContent'] = 'true';
        $param['includeContentMetadata'] = 'true';
        $param['latestProcessedChange'] = 'true';
        $param['resolveLfs'] = 'true';

        $result = $this->fetch($api, $param, false);

        return isset($result->content) ? $result->content : '';
    }

    /**
     * Get info.
     *
     * @param  string $entry
     * @param  string $revision
     * @access public
     * @return object
     */
    public function info($entry, $revision = 'HEAD')
    {
        if(!scm::checkRevision($revision)) return false;

        $info = new stdclass();
        $info->kind     = 'dir';
        $info->path     = $entry;
        $info->revision = $revision;
        $info->root     = '';
        if($revision == 'HEAD' and $this->branch) $info->revision = $this->branch;

        if($entry)
        {
            $parent = dirname($entry);
            if($parent == '.') $parent = '/';
            if($parent == '')  $parent = '/';
            $list = $this->ls($parent, 0);
            $file = new stdclass();

            if(!empty($list)) foreach($list as $node) if($node->path == $entry) $file = $node;

            $commits = $this->getCommitsByPath($entry);

            if(!empty($commits)) $file->revision = zget($commits[0], 'id', '');
            $info->kind = (isset($file->type) and $file->type == 'tree') ? 'dir' : 'file';
        }

        return $info;
    }

    /**
     * Get last log.
     *
     * @param  string $path
     * @param  int    $count
     * @access public
     * @return array
     */
    public function getLastLog($path, $count = 10)
    {
        return $this->log($path);
    }

    /**
     * Get logs.
     *
     * @param  string $path
     * @param  string $fromRevision
     * @param  string $toRevision
     * @param  int    $count
     * @access public
     * @return array
     */
    public function log($path, $fromRevision = 0, $toRevision = 'HEAD', $count = 0)
    {
        if(!scm::checkRevision($fromRevision)) return array();
        if(!scm::checkRevision($toRevision))   return array();

        $path  = ltrim($path, DIRECTORY_SEPARATOR);
        $count = $count == 0 ? '' : "-n $count";

        $list = $this->getCommitsByPath($path, $fromRevision, $toRevision);
        foreach($list as $commit)
        {
            if(isset($commit->id)) $commit->diffs = $this->getFilesByCommit($commit->id);
        }

        return $this->parseLog($list);
    }

    /**
     * Blame file
     *
     * @param  string $path
     * @param  string $revision
     * @access public
     * @return array
     */
    public function blame($path, $revision)
    {
        if(!scm::checkRevision($revision)) return array();

        $path    = ltrim($path, DIRECTORY_SEPARATOR);
        $version = ($revision and $revision != 'HEAD') ? $revision : $this->branch;
        $api     = 'items';
        $params  = array(
            'path'                               => '/' . $path,
            'versionDescriptor.version'           => $version,
            'versionDescriptor.versionType'      => 'commit',
            'includeBlameSet'                     => 'true',
        );

        $results = $this->fetch($api, $params);
        if(empty($results) or isset($results->message)) return array();

        $blames    = array();
        $lineIndex = 0;

        $blameItems = isset($results->blameSet) ? $results->blameSet : (isset($results->blame) ? $results->blame : array());
        foreach($blameItems as $blame)
        {
            $commitId   = isset($blame->commit->id) ? $blame->commit->id : '';
            $committer  = isset($blame->commit->committer_name) ? $blame->commit->committer_name : '';
            $message    = isset($blame->commit->message) ? $blame->commit->message : '';
            $commitTime = isset($blame->commit->committed_date) ? date('Y-m-d H:i:s', strtotime($blame->commit->committed_date)) : '';
            $lines      = isset($blame->lines) ? $blame->lines : array();

            foreach($lines as $lineContent)
            {
                $lineIndex++;
                $blames[$lineIndex] = array(
                    'revision'  => $commitId,
                    'committer' => $committer,
                    'message'   => $message,
                    'time'      => $commitTime,
                    'line'      => $lineIndex,
                    'content'   => $lineContent,
                );
            }
        }

        return $blames;
    }

    /**
     * Diff file.
     *
     * @param  string $path
     * @param  string $fromRevision
     * @param  string $toRevision
     * @param  string $fromProject
     * @param  string $extra
     * @access public
     * @return array
     */
    public function diff($path, $fromRevision, $toRevision, $fromProject = '', $extra = '')
    {
        if(!scm::checkRevision($fromRevision) and $extra != 'isBranchOrTag') return array();
        if(!scm::checkRevision($toRevision) and $extra != 'isBranchOrTag')   return array();

        $sameVersion = strpos($fromRevision, $toRevision) === 0;
        if($sameVersion)
        {
            $api    = "commits/$toRevision/changes";
            $params = array();
        }
        else
        {
            $api    = "diffs/commits";
            $params = array(
                'baseVersion'       => $fromRevision,
                'baseVersionType'   => 'commit',
                'targetVersion'     => $toRevision,
                'targetVersionType' => 'commit',
                'diffCommonCommit'  => 'true',
            );
        }

        if($toRevision == 'HEAD' and $this->branch)
        {
            $params['targetVersion']     = $this->branch;
            $params['targetVersionType'] = 'branch';
        }

        $results = $this->fetch($api, $params);

        $diffs = array();
        if(!empty($results->changes))
        {
            foreach($results->changes as $change)
            {
                $diff = new stdclass();
                $diff->old_path = isset($change->item->path) ? ltrim($change->item->path, '/') : '';
                $diff->new_path = $diff->old_path;
                $diff->b_mode   = '';
                $diff->a_mode   = '';
                $diff->new_rev  = $toRevision;
                $diff->old_rev  = $fromRevision;
                $diff->changeType = isset($change->changeType) ? $change->changeType : 1;
                $diffs[] = $diff;
            }
        }
        if(!empty($results->diffs)) $diffs = $results->diffs;
        if($sameVersion && is_array($results)) $diffs = $results;
        if(empty($diffs)) return array();

        $lines = array();
        foreach($diffs as $diff)
        {
            $newPath = isset($diff->new_path) ? $diff->new_path : (isset($diff->path) ? $diff->path : '');
            $oldPath = isset($diff->old_path) ? $diff->old_path : $newPath;
            if($path != '' && strpos($newPath, $path) === false && strpos($oldPath, $path) === false) continue;

            $lines[] = sprintf("diff --git a/%s b/%s", $oldPath, $newPath);
            $lines[] = sprintf("index %s ... %s", $fromRevision, $toRevision);

            if(!empty($diff->diff))
            {
                $diffLines = explode("\n", $diff->diff);
                foreach($diffLines as $diffLine) $lines[] = $diffLine;
            }
        }

        return $lines;
    }

    /**
     * Exec git cmd.
     *
     * @param  string $cmd
     * @access public
     * @todo Exec commands by azure api.
     * @return array
     */
    public function exec($cmd)
    {
        return execCmd(escapeCmd("$this->client $cmd"), 'array');
    }

    /**
     * Parse diff.
     *
     * @param  array $lines
     * @access public
     * @return array
     */
    public function parseDiff($lines)
    {
        if(empty($lines)) return array();
        $diffs   = array();
        $num     = count($lines);
        $endLine = end($lines);
        if(strpos($endLine, '\ No newline at end of file') === 0) $num -= 1;

        $newFile  = false;
        $allFiles = array();
        for($i = 0; $i < $num; $i ++)
        {
            $diffFile = new stdclass();
            if(strpos($lines[$i], "diff --git ") === 0)
            {
                $fileInfo = explode(' ',$lines[$i]);
                $fileName = substr($fileInfo[2], strpos($fileInfo[2], '/') + 1);

                /* Prevent duplicate display of files. */
                if(in_array($fileName, $allFiles)) continue;
                $allFiles[] = $fileName;

                $diffFile->fileName = $fileName;
                for($i++; $i < $num; $i ++)
                {
                    $diff = new stdclass();
                    /* Fix bug #1757. */
                    if($lines[$i] == '+++ /dev/null') $newFile = true;
                    if(strpos($lines[$i], '+++', 0) !== false) continue;
                    if(strpos($lines[$i], '---', 0) !== false) continue;
                    if(strpos($lines[$i], '======', 0) !== false) continue;
                    if(preg_match('/^@@ -(\\d+)(,(\\d+))?\\s+\\+(\\d+)(,(\\d+))?\\s+@@/A', $lines[$i]))
                    {
                        $startLines = trim(str_replace(array('@', '+', '-'), '', $lines[$i]));
                        list($oldStartLine, $newStartLine) = explode(' ', $startLines);
                        list($diff->oldStartLine) = explode(',', $oldStartLine);
                        list($diff->newStartLine) = explode(',', $newStartLine);
                        $oldCurrentLine = $diff->oldStartLine;
                        $newCurrentLine = $diff->newStartLine;
                        if($newFile)
                        {
                            $oldCurrentLine = $diff->newStartLine;
                            $newCurrentLine = $diff->oldStartLine;
                        }
                        $newLines = array();
                        for($i++; $i < $num; $i ++)
                        {
                            if(preg_match('/^@@ -(\\d+)(,(\\d+))?\\s+\\+(\\d+)(,(\\d+))?\\s+@@/A', $lines[$i]))
                            {
                                $i --;
                                break;
                            }
                            if(strpos($lines[$i], "diff --git ") === 0) break;

                            $line = $lines[$i];
                            if(strpos($line, '\ No newline at end of file') === 0)continue;
                            $sign = empty($line) ? '' : $line[0];
                            if($sign == '-' and $newFile) $sign = '+';
                            $type = $sign != '-' ? $sign == '+' ? 'new' : 'all' : 'old';
                            if($sign == '-' || $sign == '+')
                            {
                                $line = substr_replace($line, ' ', 1, 0);
                                if($newFile) $line = preg_replace('/^\-/', '+', $line);
                            }

                            $newLine = new stdclass();
                            $newLine->type  = $type;
                            $newLine->oldlc = $type != 'new' ? $oldCurrentLine : '';
                            $newLine->newlc = $type != 'old' ? $newCurrentLine : '';
                            $newLine->line  = htmlSpecialString($line);

                            if($type != 'new') $oldCurrentLine++;
                            if($type != 'old') $newCurrentLine++;

                            $newLines[] = $newLine;
                        }

                        $diff->lines = $newLines;
                        $diffFile->contents[] = $diff;
                    }

                    if(isset($lines[$i]) and strpos($lines[$i], "diff --git ") === 0)
                    {
                        $i --;
                        $newFile = false;
                        break;
                    }
                }
                $diffs[] = $diffFile;
            }
        }
        return $diffs;
    }

    /**
     * Get commit count.
     *
     * @param  int    $commits
     * @param  string $lastVersion
     * @access public
     * @return int
     */
    public function getCommitCount($commits = 0, $lastVersion = '')
    {
        if(!scm::checkRevision($lastVersion)) return false;

        chdir($this->root);
        $revision = $this->branch ? $this->branch : 'HEAD';
        return execCmd(escapeCmd("$this->client rev-list --count $revision -- ./"), 'string');
    }

    /**
     * Get first revision.
     *
     * @access public
     * @return string
     */
    public function getFirstRevision()
    {
        chdir($this->root);
        $list = execCmd(escapeCmd("$this->client rev-list --reverse HEAD -- ./"), 'array');
        return $list[0];
    }

    /**
     * Get latest revision
     *
     * @access public
     * @return string
     */
    public function getLatestRevision()
    {
        chdir($this->root);
        $revision = $this->branch ? $this->branch : 'HEAD';
        $list     = execCmd(escapeCmd("$this->client rev-list -1 $revision -- ./"), 'array');
        return $list[0];
    }

    /**
     * Get commits.
     *
     * @param  string $version
     * @param  int    $count
     * @param  string $branch
     * @param  bool   $getFile
     * @access public
     * @return array
     */
    public function getCommits($version = '', $count = 0, $branch = '', $getFile = false)
    {
        if(!scm::checkRevision($version)) return array();
        $api     = "commits";
        $commits = array();
        $files   = array();

        if(empty($count)) $count = 10;

        if(!empty($version) and $count == 1)
        {
            $api .= '/' . $version;
            $commit = $this->fetch($api);
            if(isset($commit->id))
            {
                $log = new stdclass;
                $log->committer = $commit->committer->name;
                $log->revision  = $commit->commitId;
                $log->comment   = $commit->comment;
                $log->time      = date('Y-m-d H:i:s', strtotime($commit->committer->date));

                $commits[$commit->id] = $log;
                $files[$commit->id]   = $this->getFilesByCommit($log->revision);

                return array('commits' => $commits, 'files' => $files);
            }
        }

        $params = array();
        $params['searchCriteria.itemVersion.version'] = $branch;
        $list = $this->fetch($api, $params, true);

        foreach($list as $commit)
        {
            if(empty($commit->commitId)) continue;

            $log = new stdclass();
            $log->committer = $commit->committer->name;
            $log->revision  = $commit->commitId;
            $log->comment   = $commit->comment;
            $log->time      = date('Y-m-d H:i:s', strtotime($commit->committer->date));

            $commits[$commit->commitId] = $log;
            $files[$commit->commitId] = $this->getFilesByCommit($log->revision);
        }

        return array('commits' => $commits, 'files' => $files);
    }

    /**
     * getCommit
     *
     * @param  int    $sha
     * @access public
     * @return void
     */
    public function getCommittedDate($sha)
    {
        if(!scm::checkRevision($sha)) return null;
        if(!$sha or $sha == 'HEAD') return date('c');

        global $dao;
        $time = $dao->select('time')->from(TABLE_REPOHISTORY)->where('revision')->eq($sha)->fetch('time');
        if($time) return date('c', strtotime($time));

        $result = $this->fetch("commits/$sha");
        return (isset($result->committed_date)) ? $result->committed_date : false;
    }

    /**
     * Get files by commit.
     *
     * @param  string  $commit
     * @access public
     * @return void
     */
    public function getFilesByCommit($revision)
    {
        if(!scm::checkRevision($revision)) return array();
        $api     = "commits/{$revision}/changes";
        $results = $this->fetch($api);
        if(empty($results->changes)) return array();

        $files = array();
        foreach($results->changes as $row)
        {
            $file = new stdclass();
            $file->revision = $revision;
            $file->path     = $row->item->path;
            $file->type     = empty($row->item->isFolder) ? 'file' : 'dir';
            $file->oldPath  = '';

            $file->action = 'M';
            if($row->changeType == 'add') $file->action = 'A';
            if($row->changeType == 'rename') $file->action = 'R';
            if($row->changeType == 'delete') $file->action = 'D';
            $files[] = $file;
        }

        return $files;
    }

    /**
     * Fetch data from azure api.
     *
     * @param  string    $api
     * @param  array     $params
     * @param  bool      $needToLoop
     * @param  bool      $format
     * @access public
     * @return mixed
     */
    public function fetch($api, $params = array(), $needToLoop = false, $format = true)
    {
        $params = (array) $params;
        $api = ltrim($api, '/');
        $api = $this->root . $api . '?' . http_build_query($params);

        if($needToLoop)
        {
            $allResults = array();
            for($page = 1; true; $page++)
            {
                $pageParams = '&searchCriteria.$skip=' . ($page - 1) * 100 . '&searchCriteria.$top=100';
                $results    = json_decode(commonModel::http($api . $pageParams, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header));
                if(empty($results) || empty($results->value)) break;
                $allResults = array_merge($allResults, $results->value);
                if(count($results->value) < 100) break;
            }
            return $allResults;
        }
        else
        {
            $response = commonModel::http($api, null,  array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1), $this->header, 'data', 'POST', 30, true, false);
            if(!empty(commonModel::$requestErrors))
            {
                commonModel::$requestErrors = array();
                return array();
            }

            if(in_array($response[1], array(500, 404, 401))) return array();
            return $format ? json_decode($response['body']) : $response['body'];
        }
    }

    /**
     * Format bytes shown.
     *
     * @param  int    $size
     * @static
     * @access public
     * @return string
     */
    public static function formatBytes($size)
    {
        if($size < 1024) return $size . 'Bytes';
        if(round($size / (1024 * 1024), 2) > 1) return round($size / (1024 * 1024), 2) . 'G';
        if(round($size / 1024, 2) > 1) return round($size / 1024, 2) . 'M';
        return round($size, 2) . 'KB';
    }

    /**
     * Parse log.
     *
     * @param  array  $logs
     * @access public
     * @return array
     */
    public function parseLog($logs)
    {
        $parsedLogs = array();
        foreach($logs as $commit)
        {
            if(!isset($commit->id)) continue;
            $parsedLog = new stdclass();
            $parsedLog->revision  = $commit->id;
            $parsedLog->committer = $commit->committer_name;
            $parsedLog->time      = date('Y-m-d H:i:s', strtotime($commit->committed_date));
            $parsedLog->comment   = $commit->message;
            $parsedLog->change    = array();
            if(!empty($commit->diffs))
            {
                foreach($commit->diffs as $diff)
                {
                    $diff->path = ltrim($diff->path, '/');
                    $parsedLog->change[$diff->path] = array();
                    $parsedLog->change[$diff->path]['action']  = $diff->action;
                    $parsedLog->change[$diff->path]['kind']    = $diff->type;
                    $parsedLog->change[$diff->path]['oldPath'] = $diff->oldPath;
                }
            }
            $parsedLogs[] = $parsedLog;
        }

        return $parsedLogs;
    }

    /**
     * Get download url.
     *
     * @param  string $branch
     * @param  string $savePath
     * @param  string $ext
     * @access public
     * @return string
     */
        public function getDownloadUrl($branch = 'master', $savePath = '', $ext = 'zip')
    {
        $params = array();
        $params['path']                      = '/';
        $params['$format']                   = $ext;
        $params['versionDescriptor.version'] = $branch;
        $params['api-version']               = '7.0';

        $api = $this->root . 'items?' . http_build_query($params);
        $response = commonModel::http($api, null, array(CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, CURLOPT_RETURNTRANSFER => 1), $this->header);

        $content = '';
        if(is_array($response))
        {
            $content = $response['body'] ?? '';
        }
        elseif(is_string($response))
        {
            $content = $response;
        }

        global $app, $config;
        $fileName = $savePath . DS . "{$this->repo->name}_$branch.zip";
        file_put_contents($fileName, $content);
        return $config->webRoot . $app->getAppName() . 'data' . DS . 'repo' . DS . "{$this->repo->name}_$branch.zip";
    }

    /**
     * List all files.
     *
     * @param  string $path
     * @param  string $revision
     * @param  array  $lists
     * @access public
     * @return array
     */
    public function getAllFiles($path = '', $revision = 'HEAD', &$lists = array())
    {
        if(!scm::checkRevision($revision)) return array();
        $api = "trees";

        $param = new stdclass();
        $param->path      = ltrim($path, '/');
        $param->ref       = $revision;
        $param->recursive = 0;
        if(!empty($this->branch)) $param->ref = $this->branch;

        $list = $this->fetch($api, $param, true);
        if(empty($list)) return array();

        $infos = array();
        foreach($list as $file)
        {
            if(!isset($file->type)) continue;

            if($file->type == 'blob')
            {
                $lists[] = $file->path;
            }
            else
            {
                $this->getAllFiles($file->path, $revision, $lists);
            }
        }
        return $lists;
    }

    /**
     * Get clone url.
     *
     * @access public
     * @return object
     */
    public function getCloneUrl()
    {
        $project = $this->fetch('');
        if(empty($project) || empty($project->webUrl)) return '';

        $cloneUrl = new stdclass();
        $cloneUrl->ssh  = $project->sshUrl . '.git';
        $cloneUrl->http = $project->webUrl . '.git';
        return $cloneUrl;
    }
}