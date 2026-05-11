<?php
class zentaobizAI extends aiModel
{
    /**
     * Edit a mini program.
     *
     * @param string $appID
     * @access public
     * @return bool
     */
    public function editMiniProgram($appID)
    {
        $data = fixer::input('post')->get();
        $data->editedBy   = $this->app->user->account;
        $data->editedDate = helper::now();
        $data->published  = '0';
        if(!empty($data->iconName) && isset($data->iconTheme) && $data->iconTheme !== '')
        {
            $data->icon = $data->iconName . '-' . $data->iconTheme;
            unset($data->iconName);
            unset($data->iconTheme);
        }

        $data->model = !isset($data->model) ? '' : $data->model;

        $old = $this->getMiniProgramByID($appID);
        if($old->builtIn == '1') return false;

        $this->dao->update(TABLE_AI_MINIPROGRAM)
            ->data($data)
            ->where('id')->eq($appID)
            ->exec();
        if(dao::isError()) return false;

        $data->id = $appID;
        $changes = common::createChanges($old, $data);
        $actionID = $this->loadModel('action')->create('miniProgram', $appID, 'edited');
        if(!empty($changes)) $this->action->logHistory($actionID, $changes);
        return true;
    }

    /**
     * Create a mini program json data file.
     *
     * @param string $appID
     * @return string
     */
    public function createZtAppJson($appID)
    {
        $miniProgram = $this->getMiniProgramByID($appID);
        $fields = $this->getMiniProgramFields($appID);
        unset($miniProgram->id);
        unset($miniProgram->category);
        unset($miniProgram->createdBy);
        unset($miniProgram->createdDate);
        unset($miniProgram->editedBy);
        unset($miniProgram->editedDate);
        unset($miniProgram->model);
        unset($miniProgram->publishedDate);
        $miniProgram->published = '0';
        $miniProgram->fields = array();

        foreach($fields as $field)
        {
            unset($field->id);
            unset($field->appID);
            $miniProgram->fields[] = $field;
        }

        $appJson = json_encode($miniProgram);
        $file = $this->app->getAppRoot() . "tmp/ztapp.json";
        file_put_contents($file, $appJson);
        return $file;
    }

    /**
     * Create mini program zip.
     *
     * @param string $file
     * @return string
     */
    public function createZtAppZip($file)
    {
        $this->app->loadClass('pclzip', true);
        $zipPath = substr($file, 0, -4) . 'zip';
        $zip = new pclzip($zipPath);
        $zip->create($file, PCLZIP_OPT_REMOVE_ALL_PATH);
        return $zipPath;
    }

    /**
     * Change mini program `deleted` value.
     *
     * @param string $appID
     * @param string $deleted
     * @access public
     * @return bool|string
     */
    public function deleteMiniProgram($appID, $deleted = '1')
    {
        $program = $this->getMiniProgramByID($appID);
        if(!$program) return false;
        if($program->builtIn == '1') return 'Deletion of built-in program is not supported.';
        $this->dao->update(TABLE_AI_MINIPROGRAM)
            ->set('deleted')->eq($deleted)
            ->where('id')->eq($appID)
            ->exec();

        $this->loadModel('action')->create('miniProgram', $appID, 'deleted');
        return !dao::isError();
    }

    /**
     * Create a knowledge item.
     *
     * @param  object $knowledge
     * @param  bool   $skipUpdateExternal 是否跳过更新外部知识库
     * @access public
     * @return int|bool
     */
    public function createKnowledge($knowledge,$skipUpdateExternal = false)
    {
        unset($knowledge->id, $knowledge->syncedDate, $knowledge->externalID);

        $this->dao->insert(TABLE_AI_KNOWLEDGEITEM)
            ->data($knowledge)
            ->autoCheck()
            ->exec();

        if(dao::isError()) return false;

        $knowledge->id = $this->dao->lastInsertID();

        if(!$skipUpdateExternal) $this->updateExternalKnowledge($knowledge);

        return $knowledge->id;
    }

    /**
     * 更新知识条目到 ZAI。
     * Update knowledge item to ZAI.
     *
     * @param object $knowledge
     * @param object $knowledgeLib
     * @return bool
     */
    public function updateExternalKnowledge($knowledge, $knowledgeLib = null)
    {
        $lib = $knowledgeLib ?? $this->getKnowledgeLibByID($knowledge->lib);
        if(!$lib) return false;

        $externalID = $this->ensureExternalKnowledgeLib($lib);
        if(empty($externalID)) return false;

        $attrs = !empty($knowledge->attrs) ? json_decode($knowledge->attrs, true) : [];
        $attrs = array_merge($attrs, ['knowledgeID' => $knowledge->id, 'knowledgeTitle' => $knowledge->title, 'knowledgeType' => $knowledge->type, 'knowledgeLib' => $knowledge->lib]);
        if($knowledge->type == 'object')
        {
            $attrs['objectType'] = $knowledge->objectType;
            $attrs['objectID']   = $knowledge->objectID;
        }
        if($knowledge->type == 'file')
        {
            if(empty($knowledge->content))
            {
                $file = $this->loadModel('file')->getByID($knowledge->file);
                if($file)
                {
                    $extractResult = $this->loadModel('zai')->extractFileContent($file);
                    if($extractResult)
                    {
                        if(isset($extractResult['metadata']['html'])) unset($extractResult['metadata']['html']);
                        $knowledge->content = $extractResult['content'];
                        $attrs['metadata'] = $extractResult['metadata'];
                    }
                    else
                    {
                        $attrs['error'] = $this->lang->ai->knowledgeLibs->cannotExtractFileContent;
                    }
                    $attrs['fileName']    = $file->title;
                    $attrs['objectTitle'] = "{$this->lang->ai->knowledgeLibs->file} #{$knowledge->file} $file->name";
                }
                else
                {
                    $attrs['error'] = $this->lang->ai->knowledgeLibs->fileNotFound;
                }
            }
            $attrs['objectType']  = 'file';
            $attrs['objectID']    = $knowledge->file;
            $attrs['fileID']      = $knowledge->file;
        }
        if($knowledge->type == 'text' && empty($knowledge->content))
        {
            $attrs['error'] = $this->lang->ai->knowledgeLibs->emptyKnowledgeContent;
        }

        if(empty($attrs['error']))
        {
            $key    = "knowledge-{$knowledge->id}";
            $result = $this->loadModel('zai')->updateKnowledgeItem($externalID, $key, $knowledge->content ?? '', $knowledge->contentType ?? 'text', $attrs);

            if(!$result) return false;
            $knowledge->externalID = $result;
        }

        if(empty($knowledge->editedDate)) $knowledge->editedDate = NULL;
        $knowledge->syncedDate = helper::now();
        $knowledge->attrs      = json_encode($attrs);

        $this->dao->update(TABLE_AI_KNOWLEDGEITEM)
            ->data($knowledge)
            ->where('id')->eq($knowledge->id)
            ->exec();

        if(dao::getError()) return false;

        return true;
    }

    /**
     * 更新知识条目。
     * Update knowledge item.
     *
     * @param  int    $id        知识条目 ID
     * @param  object $knowledge 知识条目数据
     * @access public
     * @return bool
     */
    public function updateKnowledge($id, $knowledge)
    {
        $this->dao->update(TABLE_AI_KNOWLEDGEITEM)
            ->data($knowledge)
            ->where('id')->eq($id)
            ->exec();

        return !dao::isError();
    }

    /**
     * 根据 ID 获取知识库条目
     * Get knowledge item by ID.
     *
     * @param  int $id 知识库条目 ID
     * @access public
     * @return object|false
     */
    public function getKnowledgeItemByID($id)
    {
        return $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('id')->eq($id)
            ->fetch();
    }

    /**
     * 更新知识条目
     * Update knowledge item.
     *
     * @param  int    $id                 知识条目 ID
     * @param  object $data               更新数据
     * @param  bool   $skipUpdateExternal 是否跳过更新外部知识库，如果为 no 则强制同步
     * @access public
     * @return bool|string
     */
    public function updateKnowledgeItem($id, $data, $skipUpdateExternal = false)
    {
        $old = $this->getKnowledgeItemByID($id);
        if(!$old) return false;

        if(!isset($data->content))     $data->content     = $old->content;
        if(!isset($data->contentType)) $data->contentType = isset($old->contentType) ? $old->contentType : 'markdown';

        $data->editedBy   = $this->app->user->account;
        $data->editedDate = helper::now();

        /* 如果需要更新外部知识库，则更新外部知识库。 */
        $needUpdateExternal = !$skipUpdateExternal || $skipUpdateExternal === 'no';
        if($skipUpdateExternal !== 'no')
        {
            if($needUpdateExternal && empty($data->content) && empty($data->externalID)) $needUpdateExternal = false; // 跳过内容为空且从未同步的条目
            $oldAttrs  = isset($old->attrs) ? $old->attrs : null;
            $dataAttrs = isset($data->attrs) ? $data->attrs : null;
            if($needUpdateExternal && $old->content == $data->content && $old->contentType == $data->contentType && $oldAttrs == $dataAttrs) $needUpdateExternal = false; // 跳过内容和内容类型未变化的条目
        }
        if($needUpdateExternal)
        {
            $data = (object)array_merge((array)$old, (array)$data);
            $result = $this->updateExternalKnowledge($data);

            /* 数据在 updateExternalKnowledge 中已保存：*/
            if($result) return true;
        }

        $this->dao->update(TABLE_AI_KNOWLEDGEITEM)
            ->data($data)
            ->where('id')->eq($id)
            ->exec();

        return !dao::isError();
    }

    /**
     * 从原始对象更新知识条目
     * Update knowledge item from source.
     *
     * @param  object      $knowledge          知识条目对象
     * @param  bool|string $skipUpdateExternal 是否跳过更新外部知识库，如果为 no 则强制同步
     * @access public
     * @return object|false
     */
    public function updateKnowledgeItemFromSource($knowledge, $skipUpdateExternal = 'no')
    {
        if($knowledge->type != 'object') return false;

        $attrs      = isset($knowledge->attrs) ? json_decode($knowledge->attrs, true) : array();
        $objectType = $knowledge->objectType;
        $objectID   = $knowledge->objectID;

        $actualObjectType = $objectType;
        if($objectType == 'doc' && !empty($attrs['docType']) && $attrs['docType'] == 'api') $actualObjectType = 'api';

        $object = $this->getKnowledgeObjectByID($actualObjectType, $objectID);
        if(!$object) return false;
        if($actualObjectType === 'api') $object->api = true;

        if($objectType == 'release')
        {
            $preparedObjects = $this->prepareReleaseKnowledgeImportList(array((array)$object));
            $object = count($preparedObjects) ? (object)$preparedObjects[0] : $object;
        }

        $langMap    = $this->prepareMarkdownLangMap($objectType);
        $zaiClass   = get_class($this->loadModel('zai'));
        $markdown   = $zaiClass::convertTargetToMarkdown($objectType, $object, $langMap);
        $attrs      = array_merge($attrs, empty($markdown['attrs']) ? array('objectType' => $objectType, 'objectID' => $object->id) : $markdown['attrs']);

        $knowledge->title      = empty($object->title) ? $object->name : $object->title;
        $knowledge->objectData = $this->buildKnowledgeObjectData($objectType, $object, $object->type ?? '');
        $knowledge->attrs      = json_encode($attrs);
        $knowledge->content    = empty($markdown['content']) ? '' : $markdown['content'];
        $knowledge->editedBy   = $this->app->user->account;
        $knowledge->editedDate = helper::now();

        if(!$this->zai->canViewObject($objectType, $objectID, $attrs)) return false;

        $result = $this->updateKnowledgeItem($knowledge->id, $knowledge, $skipUpdateExternal);

        return $result ? $knowledge : false;
    }

    /**
     * 根据对象类型和对象ID获取对象
     * Get object by object type and object ID.
     *
     * @param  string $objectType 对象类型
     * @param  int    $objectID   对象ID
     * @access public
     * @return object|false
     */
    public function getKnowledgeObjectByID($objectType, $objectID)
    {
        $objectModelMap = [];
        $objectModelMap['case']      = 'testcase';
        $objectModelMap['plan']      = 'productplan';
        $objectModelMap['practice']  = 'doc';
        $objectModelMap['component'] = 'doc';

        $modelName = isset($objectModelMap[$objectType]) ? $objectModelMap[$objectType] : $objectType;

        /* Support object types: story, testcase, productplan, release, feedback, ticket, doc, task, bug, issue, risk, opportunity. */
        $object = $this->loadModel($modelName)->getByID($objectID);
        if(!$object) return false;

        if($this->config->edition != 'open')
        {
            $object->relatedObject = $this->loadModel('custom')->getRelatedObjectList($objectID, $modelName, 'byRelation', true);
        }

        return $object;
    }

    /**
     * 删除知识条目
     * Delete knowledge item.
     *
     * @param  int $id 知识条目 ID
     * @access public
     * @return bool
     */
    public function deleteKnowledgeItem($id)
    {
        $knowledgeItem = $this->getKnowledgeItemByID($id);
        if(!$knowledgeItem) return false;

        $this->dao->update(TABLE_AI_KNOWLEDGEITEM)
            ->set('deleted')->eq('1')
            ->set('externalID')->eq('')
            ->set('syncedDate')->eq(NULL)
            ->where('id')->eq($id)
            ->exec();

        if(dao::isError()) return false;

        /* 删除知识条目在 ZAI 中的对应记忆库： */
        if(!empty($knowledgeItem->externalID))
        {
            $knowledgeLib = $this->getKnowledgeLibByID($knowledgeItem->lib);
            if($knowledgeLib)
            {
                $this->loadModel('zai')->deleteKnowledgeItem($knowledgeLib->externalID, $knowledgeItem->externalID);
            }
        }

        return true;
    }

    /**
     * 检查知识库查看权限
     * Check knowledge library view privilege.
     *
     * @param  object|bool|null $knowledgeLib 知识库对象
     * @access public
     * @return bool
     */
    public function checkKnowledgeLibPriv($knowledgeLib)
    {
        if(empty($knowledgeLib)) return false;

        $account = $this->app->user->account;

        if($knowledgeLib->type == 'my')
        {
            return $knowledgeLib->createdBy == $account;
        }

        if($knowledgeLib->type == 'team')
        {
            if($knowledgeLib->acl == 'open') return true;

            /* 从文档库导入的知识库权限与文档库保持一致： */
            if($knowledgeLib->importType === 'doclib')
            {
                $docLib = $this->loadModel('doc')->getLibByID($knowledgeLib->importID);
                if(!$docLib) return false;
                return $this->doc->checkPrivLib($docLib);
            }

            if($knowledgeLib->acl == 'private')
            {
                if($knowledgeLib->createdBy == $account) return true;

                $accountStr = ',' . $account . ',';
                if(!empty($knowledgeLib->users) && strpos(",{$knowledgeLib->users},", $accountStr) !== false) return true;

                if(!empty($knowledgeLib->groups))
                {
                    $userGroups = $this->app->user->groups;
                    foreach($userGroups as $groupID)
                    {
                        if(strpos(",{$knowledgeLib->groups},", ",{$groupID},") !== false) return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * 获取知识库列表
     * Get knowledge libraries list.
     *
     * @param  string $type        知识库类型：my-我的知识库，team-组织知识库
     * @param  string $category    分类筛选：custom-自定义创建，docimport-文档导入，其他值为资产库类型（story/case/issue等）
     * @param  string $published   发布状态筛选：published 字段值（0-未发布，1-已发布）
     * @param  string $orderBy     排序字段和方式
     * @param  object $pager       分页器对象
     * @access public
     * @return array
     */
    public function getKnowledgeLibs($type = 'my', $category = '', $published = '', $orderBy = 'id_desc', $pager = null)
    {
        $account = $this->app->user->account;

        $allKnowledgeLibs = $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGELIB)
            ->where('deleted')->eq('0')
            ->beginIF($type)
                ->andWhere('`type`')->eq($type)
            ->fi()
            ->beginIF(!empty($category))
                ->andWhere('importType')->eq($category)
            ->fi()
            ->beginIF($published !== '')
                ->andWhere('published')->eq($published)
            ->fi()
            ->orderBy($orderBy)
            ->fetchAll('id', false);

        $this->loadModel('common')->saveQueryCondition($this->dao->get(), 'knowledgelib');

        $filteredLibs = array();
        foreach($allKnowledgeLibs as $libID => $knowledgeLib)
        {
            if($this->checkKnowledgeLibPriv($knowledgeLib)) $filteredLibs[$libID] = $knowledgeLib;
        }

        if($pager)
        {
            $totalCount = count($filteredLibs);
            $pager->recTotal = $totalCount;
            $pager->setPageTotal();

            $recPerPage   = $pager->recPerPage;
            $pageID       = $pager->pageID;
            $offset       = ($pageID - 1) * $recPerPage;
            $filteredLibs = array_slice($filteredLibs, $offset, $recPerPage, true);
        }

        return $filteredLibs;
    }

    /**
     * 根据 ID 获取知识库详情
     * Get knowledge library by ID.
     *
     * @param  int    $id   知识库 ID
     * @access public
     * @return object|false
     */
    public function getKnowledgeLibByID($id)
    {
        return $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGELIB)
            ->where('id')->eq($id)
            ->fetch();
    }

    /**
     * 批量获取知识库。
     * Get knowledge libraries by IDs.
     *
     * @param  array $ids   知识库 ID 数组
     * @access public
     * @return array
     */
    public function getKnowledgeLibsByIDs($ids)
    {
        if(empty($ids)) return [];

        $knowledgeLibs = $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGELIB)
            ->where('id')->in($ids)
            ->fetchAll('id', false);

        return $knowledgeLibs;
    }

    /**
     * 获取知识库条目统计信息
     * Get knowledge library items statistics.
     *
     * @param  int    $libID   知识库 ID
     * @access public
     * @return object
     */
    public function getKnowledgeLibStats($libID)
    {
        $stats = new stdClass();

        $stats->totalItems = $this->dao->select('COUNT(*) as count')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($libID)
            ->andWhere('deleted')->eq('0')
            ->fetch('count');

        $typeList = $this->dao->select('DISTINCT `type`')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($libID)
            ->andWhere('deleted')->eq('0')
            ->andWhere('`type`')->ne('')
            ->fetchAll('type');
        $stats->types = array_keys($typeList);

        $objectTypeList = $this->dao->select('DISTINCT objectType')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($libID)
            ->andWhere('deleted')->eq('0')
            ->andWhere('objectType')->ne('')
            ->fetchAll('objectType');
        $stats->objectTypes = array_keys($objectTypeList);

        /* 获取最新的数据（最近创建/修改） */
        $sql = "SELECT `id`, `type`, `objectType`
                FROM " . TABLE_AI_KNOWLEDGEITEM . "
                WHERE `lib` = {$libID}
                AND `deleted` = '0'
                ORDER BY COALESCE(`editedDate`, `createdDate`) DESC
                LIMIT 1";
        $stats->firstItem = $this->dao->query($sql)->fetch();

        return $stats;
    }

    /**
     * 获取知识库中 type = text/file 的条目列表
     * Get text/file type knowledge items.
     *
     * @param  int    $libID   知识库 ID
     * @access public
     * @return array  返回按 type 分组的数组，格式：array('text' => [...], 'file' => [...])
     */
    public function getTextFileItems($libID)
    {
        $items = $this->dao->select('id, title, type')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($libID)
            ->andWhere('deleted')->eq('0')
            ->andWhere('`type`')->in('text,file')
            ->fetchGroup('type', 'id');

        return array(
            'text' => isset($items['text']) ? $items['text'] : array(),
            'file' => isset($items['file']) ? $items['file'] : array(),
        );
    }

    /**
     * 发布知识库
     * Publish knowledge library.
     *
     * @param  int    $id   知识库 ID
     * @access public
     * @return bool
     */
    public function publishKnowledgeLib($id)
    {
        $knowledgeLib = $this->getKnowledgeLibByID($id);
        if(!$knowledgeLib) return false;

        $this->dao->update(TABLE_AI_KNOWLEDGELIB)
            ->set('published')->eq('1')
            ->set('publishedBy')->eq($this->app->user->account)
            ->set('publishedDate')->eq(helper::now())
            ->where('id')->eq($id)
            ->exec();

        return !dao::isError();
    }

    /**
     * 下架知识库
     * Unpublish knowledge library.
     *
     * @param  int    $id   知识库 ID
     * @access public
     * @return bool
     */
    public function unpublishKnowledgeLib($id)
    {
        $knowledgeLib = $this->getKnowledgeLibByID($id);
        if(!$knowledgeLib) return false;

        $this->dao->update(TABLE_AI_KNOWLEDGELIB)
            ->set('published')->eq('0')
            ->where('id')->eq($id)
            ->exec();

        return !dao::isError();
    }

    /**
     * 删除知识库
     * Delete knowledge library.
     *
     * @param  int    $id   知识库 ID
     * @access public
     * @return bool
     */
    public function deleteKnowledgeLib($id)
    {
        $knowledgeLib = $this->getKnowledgeLibByID($id);
        if(!$knowledgeLib) return false;

        /* 删除知识库在 ZAI 中的对应记忆库： */
        if(!empty($knowledgeLib->externalID))
        {
            $deleted = $this->loadModel('zai')->deleteKnowledgeLib($knowledgeLib->externalID);
            if($deleted) $knowledgeLib->externalID = '';
        }

        $this->dao->update(TABLE_AI_KNOWLEDGELIB)
            ->set('deleted')->eq('1')
            ->set('externalID')->eq($knowledgeLib->externalID)
            ->where('id')->eq($id)
            ->exec();

        if(dao::isError()) return false;

        $this->loadModel('action')->create('knowledgelib', $id, 'deleted', '', actionModel::CAN_UNDELETED);

        return true;
    }

    /**
     * 构建知识库搜索表单。
     * Build knowledge library search form.
     *
     * @param  string $type       类型：my/team
     * @param  int    $queryID    查询 ID
     * @param  string $actionURL  搜索结果 URL
     * @access public
     * @return void
     */
    public function buildKnowledgeLibSearchForm($type, $queryID, $actionURL)
    {
        $module = $type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
        $searchConfig = $this->config->ai->{$module}->search;

        $searchConfig['module']    = $module;
        $searchConfig['actionURL'] = $actionURL;
        $searchConfig['queryID']   = $queryID;
        $searchConfig['onMenuBar'] = 'yes';

        $this->loadModel('search')->setSearchParams($searchConfig);
    }

    /**
     * 根据搜索条件获取知识库列表。
     * Get knowledge libraries by search.
     *
     * @param  string $type      类型：my/team
     * @param  int    $queryID   查询 ID
     * @param  string $orderBy   排序
     * @param  object $pager     分页对象
     * @access public
     * @return array
     */
    public function getKnowledgeLibsBySearch($type, $queryID, $orderBy, $pager = null)
    {
        $module = $type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
        $querySessionName = $module . 'Query';
        $formSessionName  = $module . 'Form';

        $query = $this->loadModel('search')->getQuery($queryID);
        if($query)
        {
            $this->session->set($querySessionName, $query->sql);
            $this->session->set($formSessionName, $query->form);
        }
        else if(!$this->session->$querySessionName)
        {
            $this->session->set($querySessionName, ' 1 = 1');
        }

        $condition = $this->session->$querySessionName;

        if(strpos($condition, "deleted =") === false) $condition .= " AND deleted = '0'";

        if(strpos($condition, "`type` =") === false && $type) $condition .= " AND `type` = '{$type}'";

        $allKnowledgeLibs = $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGELIB)
            ->where($condition)
            ->orderBy($orderBy)
            ->fetchAll('id', false);

        $filteredLibs = array();
        foreach($allKnowledgeLibs as $libID => $knowledgeLib)
        {
            if($this->checkKnowledgeLibPriv($knowledgeLib))
            {
                $filteredLibs[$libID] = $knowledgeLib;
            }
        }

        if($pager)
        {
            $totalCount = count($filteredLibs);
            $pager->recTotal = $totalCount;
            $pager->setPageTotal();

            $recPerPage   = $pager->recPerPage;
            $pageID       = $pager->pageID;
            $offset       = ($pageID - 1) * $recPerPage;
            $filteredLibs = array_slice($filteredLibs, $offset, $recPerPage, true);
        }

        return $filteredLibs;
    }

    /**
     * 浏览知识库列表。
     * Browse knowledge library list.
     *
     * @param  string $type        类型：my/team
     * @param  string $category    分类
     * @param  string $published   发布状态（或 bysearch）
     * @param  string $orderBy     排序
     * @param  int    $param       参数（queryID 或其他）
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return object 包含所有视图数据的对象
     */
    public function browseKnowledgeLib($type, $category, $published, $orderBy, $param, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->app->loadClass('pager', $static = true);
        $pager = new pager($recTotal, $recPerPage, $pageID);
        $order = common::appendOrder($orderBy);

        $browseType = strtolower($published);
        $queryID = $browseType == 'bysearch' ? (int)$param : 0;

        if($browseType == 'bysearch')
        {
            $knowledgeLibs = $this->getKnowledgeLibsBySearch($type, $queryID, $order, $pager);
        }
        else
        {
            $knowledgeLibs = $this->getKnowledgeLibs($type, $category, $published, $order, $pager);
        }

        $this->loadModel('user');
        $users = $this->user->getPairs('noletter|nodeleted');
        $userList = $this->user->getListByAccounts(array_keys($users), 'account');

        $methodName = $type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
        $actionURL = helper::createLink('ai', $methodName, "category={$category}&published=bysearch&orderBy={$orderBy}&param=myQueryID&recTotal=0&recPerPage=20&pageID=1");
        $this->buildKnowledgeLibSearchForm($type, $queryID, $actionURL);

        $result = new stdClass();
        $result->knowledgeLibs = $knowledgeLibs;
        $result->users         = $users;
        $result->userList      = $userList;
        $result->category      = $category;
        $result->published     = $published;
        $result->orderBy       = $orderBy;
        $result->pager         = $pager;
        $result->methodName    = $methodName;

        return $result;
    }

    /**
     * 检查AI知识库唯一性。
     * Check AI knowledge library unique.
     *
     * @param  object $knowledgeLib
     * @access public
     * @return bool
     */
    public function checkExistKnowledgeLib($knowledgeLib)
    {
        $count = $this->dao->select('COUNT(1) AS count')->from(TABLE_AI_KNOWLEDGELIB)
            ->where('type')->eq($knowledgeLib->type)
            ->beginIF($knowledgeLib->type == 'my')->andWhere('createdBy')->eq($this->app->user->account)->fi()
            ->beginIF(!empty($knowledgeLib->id))->andWhere('id')->ne($knowledgeLib->id)->fi()
            ->andWhere('name')->eq($knowledgeLib->name)
            ->fetch('count');
        return $count == 0;
    }

    /**
    * Create a knowledge lib.
    *
    * @param object $knowledgeLib
    * @param string $actionType
    * @return int|bool
    */
    public function createKnowledgeLib($knowledgeLib, $actionType = 'created')
    {
        $checkData = clone $knowledgeLib;
        $checkData->id = 0;
        if(!$this->checkExistKnowledgeLib($checkData))
        {
            dao::$errors['name'] = sprintf($this->lang->ai->knowledgeLibs->tips->nameRepeat, $knowledgeLib->name);
            return false;
        }

        $this->dao->insert(TABLE_AI_KNOWLEDGELIB)->data($knowledgeLib)
            ->autoCheck()
            ->exec();

        $lastInsertID = $this->dao->lastInsertID();

        if(dao::isError()) return false;

        $this->loadModel('action')->create('knowledgeLib', $lastInsertID, $actionType);

        $knowledgeLib->id = $lastInsertID;
        $this->ensureExternalKnowledgeLib($knowledgeLib);

        return $lastInsertID;
    }

    /**
     * 检查导入的知识库是否已经存在（未删除）。
     * Check whether knowledge library already imported.
     *
     * @param  string $importType
     * @param  int    $importID
     * @param  string $type
     * @access protected
     * @return bool
     */
    protected function isKnowledgeLibDuplicated($importType, $importID, $type)
    {
        if(empty($importType) || empty($importID) || empty($type)) return false;

        $existing = $this->dao->select('id')->from(TABLE_AI_KNOWLEDGELIB)
            ->where('importType')->eq($importType)
            ->andWhere('importID')->eq($importID)
            ->andWhere('type')->eq($type)
            ->andWhere('deleted')->eq('0')
            ->fetch();

        return !empty($existing);
    }

    /**
     * 确保知识库在 ZAI 中存在。
     * Ensure knowledge library exists in ZAI.
     *
     * @param object $knowledgeLib
     * @return string 返回 ZAI 中的记忆库 ID
     */
    public function ensureExternalKnowledgeLib($knowledgeLib)
    {
        if(!empty($knowledgeLib->externalID)) return $knowledgeLib->externalID;

        /* 在 ZAI 中创建对应的记忆库： */
        $id       = $knowledgeLib->id;
        $libInZai = $this->loadModel('zai')->createKnowledgeLib("zentao_knowledgeLib_{$id}", $knowledgeLib->name);

        if(!$libInZai) return '';

        $this->dao->update(TABLE_AI_KNOWLEDGELIB)
            ->set('externalID')->eq($libInZai['id'])
            ->set('syncedBy')->eq($this->app->user->account)
            ->set('syncedDate')->eq(helper::now())
            ->where('id')->eq($id)
            ->exec();

        if(dao::isError()) return '';
        return $libInZai['id'];
    }

    /**
     * Edit a knowledge lib.
     *
     * @param  int    $id            知识库 ID
     * @param  object $knowledgeLib  知识库数据
     * @access public
     * @return bool
     */
    public function editKnowledgeLib($id, $knowledgeLib)
    {
        $old = $this->getKnowledgeLibByID($id);
        if(!$old) return false;

        $checkData = new stdClass();
        $checkData->name = $knowledgeLib->name;
        $checkData->type = $old->type;
        $checkData->id   = $old->id;
        if(!$this->checkExistKnowledgeLib($checkData))
        {
            dao::$errors['name'] = sprintf($this->lang->ai->knowledgeLibs->tips->nameRepeat, $knowledgeLib->name);
            return false;
        }

        $this->dao->update(TABLE_AI_KNOWLEDGELIB)
            ->data($knowledgeLib)
            ->autoCheck()
            ->where('id')->eq($id)
            ->exec();

        if(dao::isError()) return false;

        $knowledgeLib->id = $id;
        $changes = common::createChanges($old, $knowledgeLib);
        $actionID = $this->loadModel('action')->create('knowledgeLib', $id, 'edited');
        if(!empty($changes)) $this->action->logHistory($actionID, $changes);

        return true;
    }

    /**
     * Import from doc.
     *
     * @param object $knowledgeLib
     * @return int|bool
     */
    public function importFromDoc($knowledgeLib)
    {
        $doclib = $this->loadModel('doc')->getLibByID($knowledgeLib->importID);
        if(!$doclib) return false;

        if($this->isKnowledgeLibDuplicated('doclib', $knowledgeLib->importID, $knowledgeLib->type))
        {
            dao::$errors['import'][] = sprintf($this->lang->ai->knowledgeLibs->duplicateImport, $this->lang->ai->knowledgeLibs->importTypes['doclib']);
            return false;
        }

        $knowledgeLib->acl        = $doclib->acl;
        $knowledgeLib->groups     = $doclib->groups;
        $knowledgeLib->users      = $doclib->users;
        $knowledgeLib->importType = 'doclib';

        $knowledgeLibID = $this->createKnowledgeLib($knowledgeLib, 'importedFromDoc');
        if(!$knowledgeLibID) return false;

        $importedCount = $this->importDocsToKnowledgeLib($knowledgeLibID, $knowledgeLib->importID);

        return $knowledgeLibID;
    }

    /**
     * 批量导入文档库中的文档到知识库
     * Import documents from document library to knowledge library.
     *
     * @param  int    $knowledgeLibID 知识库 ID
     * @param  int    $doclibID       文档库 ID
     * @access public
     * @return int                    成功导入的数量
     */
    protected function importDocsToKnowledgeLib($knowledgeLibID, $doclibID)
    {
        $docModel = $this->loadModel('doc');
        $zaiClass = get_class($this->loadModel('zai'));

        $docIdList = $docModel->getPrivDocs(array($doclibID), 0, 'normal');
        if(empty($docIdList)) return 0;

        $docs = $docModel->getDocsByIdList(array_keys($docIdList));
        if(empty($docs)) return 0;

        $knowledge = new stdclass();
        $knowledge->lib         = $knowledgeLibID;
        $knowledge->type        = 'object';
        $knowledge->objectType  = 'doc';
        $knowledge->contentType = 'markdown';
        $knowledge->createdBy   = $this->app->user->account;
        $knowledge->createdDate = helper::now();

        $skipUpdateExternal = count($docs) > 5;
        $importedCount      = 0;

        foreach($docs as $doc)
        {
            /* 表格中显示字段的特殊处理 */
            $doc->docEditedBy   = $doc->editedBy;
            $doc->docEditedDate = $doc->editedDate;
            $doc->api           = !empty($doc->protocol);

            $markdown = $zaiClass::convertDocToMarkdown($doc);
            $attrs    = array('objectType' => 'doc', 'objectID' => $doc->id, 'docType' => $doc->api ? 'api' : 'doc');
            if(!empty($markdown['attrs']) && is_array($markdown['attrs'])) $attrs = array_merge($attrs, $markdown['attrs']);

            $knowledge->objectData = $this->buildKnowledgeObjectData('doc', $doc);
            $knowledge->objectID   = $doc->id;
            $knowledge->title      = $doc->title;
            $knowledge->attrs      = json_encode($attrs);
            $knowledge->content    = empty($markdown['content']) ? '' : $markdown['content'];

            $result = $this->createKnowledge($knowledge, $skipUpdateExternal);
            if($result) $importedCount++;
        }

        return $importedCount;
    }

    /**
     * 从资产库导入知识库
     * Import from asset.
     *
     * @param object $knowledgeLib
     * @return int|bool
     */
    public function importFromAsset($knowledgeLib)
    {
        $assetType = $knowledgeLib->assetType;

        if($assetType === 'case')
        {
            $asset = $this->loadModel('caselib')->getByID($knowledgeLib->importID);
        }
        else
        {
            $asset = $this->loadModel('assetlib')->getById($knowledgeLib->importID);
        }

        if(!$asset) return false;

        $importType = $assetType . 'lib';
        if($this->isKnowledgeLibDuplicated($importType, $knowledgeLib->importID, $knowledgeLib->type))
        {
            dao::$errors['import'][] = sprintf($this->lang->ai->knowledgeLibs->duplicateImport, $this->lang->ai->knowledgeLibs->importTypes['assetlib']);
            return false;
        }

        $knowledgeLib->name       = $asset->name;
        $assetType = $knowledgeLib->assetType;
        $knowledgeLib->importType = $importType;

        unset($knowledgeLib->assetType);

        $knowledgeLibID = $this->createKnowledgeLib($knowledgeLib, 'importedFromAsset');
        if(!$knowledgeLibID) return false;

        $importedCount = $this->importAssetsToKnowledgeLib($knowledgeLibID, $knowledgeLib->importID, $assetType);

        return $knowledgeLibID;
    }

    /**
     * 批量导入资产库中的数据到知识库
     * Import assets from asset library to knowledge library.
     *
     * @param  int    $knowledgeLibID 知识库 ID
     * @param  int    $assetLibID     资产库 ID
     * @param  string $assetType      资产类型：story/case/issue/risk/opportunity/practice/component
     * @access public
     * @return int                    成功导入的数量
     */
    protected function importAssetsToKnowledgeLib($knowledgeLibID, $assetLibID, $assetType)
    {
        $assetlibModel = $this->loadModel('assetlib');
        $zaiClass      = get_class($this->loadModel('zai'));

        $assets = $assetlibModel->getObjectList($assetType, $assetLibID, 'all', '', 'id_desc');
        if(empty($assets)) return 0;



        $knowledge = new stdclass();
        $knowledge->lib         = $knowledgeLibID;
        $knowledge->type        = 'object';
        $knowledge->contentType = 'markdown';
        $knowledge->objectType  = $assetType;
        $knowledge->createdBy   = $this->app->user->account;
        $knowledge->createdDate = helper::now();

        $importedCount      = 0;
        $titleTypes         = array('story', 'case', 'issue', 'practice', 'component');
        $langMap            = $this->prepareMarkdownLangMap($assetType);
        $skipUpdateExternal = count($assets) > 5;

        foreach($assets as $asset)
        {
            $knowledge->objectID = $asset->id;
            $knowledge->title    = in_array($assetType, $titleTypes) ? $asset->title : $asset->name;

            $markdownTarget = is_array($asset) ? (object)$asset : $asset;
            $markdown       = $zaiClass::convertTargetToMarkdown($assetType, $markdownTarget, $langMap);

            $knowledge->objectData = $this->buildKnowledgeObjectData($assetType, $asset);
            $knowledge->attrs      = json_encode(empty($markdown['attrs']) ? array('objectType' => $assetType, 'objectID' => $asset->id) : $markdown['attrs']);
            $knowledge->content    = empty($markdown['content']) ? '' : $markdown['content'];

            $result = $this->createKnowledge($knowledge, $skipUpdateExternal);
            if($result) $importedCount++;
        }

        return $importedCount;
    }

    /**
     * 构建知识对象存储数据
     * Build objectData payload for knowledge item.
     *
     * @param  string     $objectType 对象类型
     * @param  array|object $source   原始数据
     * @access public
     * @return string
     */
    public function buildKnowledgeObjectData($objectType, $source)
    {
        $data = json_decode(json_encode($source), true);
        if(!is_array($data)) $data = array();

        $data['typeKey'] = !empty($data['type']) ? $data['type'] : '';
        $renameMap = $this->getKnowledgeObjectRenameMap($objectType);
        foreach($renameMap as $from => $to)
        {
            if(array_key_exists($from, $data))
            {
                $data[$to] = $data[$from];
                unset($data[$from]);
            }
        }

        $fieldSet = $this->getKnowledgeObjectFieldSet($objectType);
        $result   = array();
        foreach($fieldSet as $field)
        {
            if(array_key_exists($field, $data)) $result[$field] = $data[$field];
        }

        return json_encode((object)$result);
    }

    /**
     * 构建 Markdown 语言映射。
     * Build Markdown language map for target type.
     *
     * @param  string $objectType
     * @return array
     */
    public function prepareMarkdownLangMap($objectType)
    {
        $langMap = array();

        /* 语言项中的对象名称 */
        if(isset($this->lang->ai->knowledgeLibs->objectLabels[$objectType]))
        {
            $langMap['common'] = $this->lang->ai->knowledgeLibs->objectLabels[$objectType];
        }
        elseif(isset($this->lang->ai->knowledgeLibs->assets[$objectType]))
        {
            $langMap['common'] = $this->lang->ai->knowledgeLibs->assets[$objectType];
        }

        /* 可引用的语言配置 */
        $moduleMap = array(
            'case'        => 'testcase',
            'issue'       => 'issue',
            'risk'        => 'risk',
            'opportunity' => 'opportunity',
            'plan'        => 'productplan',
            'release'     => 'release',
            'ticket'      => 'ticket',
        );

        /* 不同类型 Markdown 章节的标题 */
        $sectionKeyMap = array(
            'case'        => array('basic' => 'legendBasicInfo', 'precondition' => 'precondition', 'steps' => 'steps', 'expect' => 'expect'),
            'issue'       => array('basic' => 'basicInfo', 'desc' => 'desc', 'solution' => 'resolutionComment'),
            'risk'        => array('basic' => 'legendBasicInfo', 'desc' => 'desc', 'prevention' => 'prevention', 'remedy' => 'remedy'),
            'opportunity' => array('basic' => 'legendBasicInfo', 'desc' => 'desc', 'prevention' => 'prevention'),
            'plan'        => array('basic' => 'basicInfo', 'desc' => 'desc'),
            'release'     => array('basic' => 'basicInfo', 'desc' => 'desc'),
            'ticket'      => array('basic' => 'legendBasicInfo', 'desc' => 'desc', 'resolution' => 'resolution', 'history' => 'legendLife'),
        );

        /* 额外字段语言映射 */
        $fieldExtraMap = array(
            'case' => array('precondition' => 'precondition', 'steps' => 'steps', 'expect' => 'expect'),
            'issue' => array('desc' => 'desc', 'resolutionComment' => 'resolution'),
            'risk'  => array('desc' => 'desc', 'prevention' => 'prevention', 'remedy' => 'remedy'),
            'opportunity' => array('desc' => 'desc', 'prevention' => 'prevention'),
            'plan'  => array('desc' => 'desc'),
            'release' => array('desc' => 'desc'),
            'ticket'  => array('desc' => 'desc', 'resolution' => 'resolution', 'history' => 'legendLife'),
        );

        $moduleName = $moduleMap[$objectType] ?? null;
        $moduleLang = null;
        if($moduleName)
        {
            $this->app->loadLang($moduleName);
            $moduleLang = isset($this->lang->$moduleName) ? $this->lang->$moduleName : null;
            if($moduleLang && empty($langMap['common']) && isset($moduleLang->common)) $langMap['common'] = $moduleLang->common;

            if($moduleLang && isset($sectionKeyMap[$objectType]))
            {
                foreach($sectionKeyMap[$objectType] as $sectionKey => $langKey)
                {
                    if(isset($moduleLang->$langKey)) $langMap['sections'][$sectionKey] = $moduleLang->$langKey;
                }
            }
        }

        /* 字段标签从 dtable 配置中获取 */
        $cols   = $this->getKnowledgeObjectCols($objectType);
        $fields = array();
        foreach($cols as $key => $col)
        {
            $fieldKey   = $col['name'] ?? $key;
            $fieldLabel = $col['title'] ?? '';

            if($fieldKey === 'actions' || $fieldKey === 'syncedDate') continue;
            if($fieldKey === '' || $fieldLabel === '') continue;

            $isTrue = static function($value)
            {
                return $value === true || $value === 1 || $value === '1' || $value === 'true';
            };

            /* 暂时跳过表格中的隐藏列 */
            if(isset($col['show']) && !$isTrue($col['show'])) continue;
            if(isset($col['display']) && !$isTrue($col['display'])) continue;
            if(isset($col['hidden']) && $isTrue($col['hidden'])) continue;

            $fields[$fieldKey] = $fieldLabel;
        }

        if(isset($fieldExtraMap[$objectType]))
        {
            foreach($fieldExtraMap[$objectType] as $fieldKey => $langKey)
            {
                if(isset($fields[$fieldKey])) continue;
                if($moduleLang && isset($moduleLang->$langKey)) $fields[$fieldKey] = $moduleLang->$langKey;
            }
        }

        if($fields) $langMap['fields'] = $fields;

        /* 枚举数据 */
        $valueListMap = array(
            'case' => array(
                'pri'           => 'priList',
                'type'          => 'typeList',
                'status'        => 'statusList',
                'lastRunResult' => 'resultList',
            ),
            'plan' => array(
                'status' => 'statusList',
            ),
            'release' => array(
                'status' => 'statusList',
            ),
            'feedback' => array(
                'status'       => 'statusList',
                'feedbackType' => 'typeList',
                'pri'          => 'priList',
            ),
            'ticket' => array(
                'status'     => 'statusList',
                'ticketType' => 'typeList',
                'pri'        => 'priList',
            ),
        );

        if($moduleLang && isset($valueListMap[$objectType]))
        {
            foreach($valueListMap[$objectType] as $field => $listKey)
            {
                if(isset($langMap['maps'][$field])) continue;
                if(isset($moduleLang->$listKey)) $langMap['maps'][$field] = (array)$moduleLang->$listKey;
            }
        }

        foreach($this->lang->ai->knowledgeLibs->columnValueMap[$objectType] ?? array() as $field => $pairs)
        {
            $langMap['maps'][$field] = (array)$pairs;
        }

        return $langMap;
    }

    /**
     * 获取知识对象字段集合
     *
     * @param  string $objectType
     * @access protected
     * @return array
     */
    protected function getKnowledgeObjectFieldSet($objectType)
    {
        $fieldSet = array();
        $cols     = $this->getKnowledgeObjectCols($objectType);
        foreach($cols as $col)
        {
            if(empty($col['name'])) continue;
            $name = $col['name'];
            if(in_array($name, array('actions', 'syncedDate'))) continue;
            $fieldSet[$name] = $name;
        }

        $extraFields = array(
            'story' => array('lib', 'product', 'version', 'typeKey'),
            'case'  => array('product', 'execution', 'productID', 'executionID', 'version'),
            'doc'   => array('docLib', 'module', 'protocol', 'api'),
        );
        if(isset($extraFields[$objectType]))
        {
            foreach($extraFields[$objectType] as $extra) $fieldSet[$extra] = $extra;
        }

        return array_values($fieldSet);
    }

    /**
     * 获取对象字段重命名映射
     *
     * @param  string $objectType
     * @access protected
     * @return array
     */
    protected function getKnowledgeObjectRenameMap($objectType)
    {
        $map = array(
            'issue'       => array('type' => 'issueType', 'createdBy' => 'assetCreatedBy', 'createdDate' => 'assetCreatedDate'),
            'risk'        => array('createdBy' => 'assetCreatedBy', 'createdDate' => 'assetCreatedDate'),
            'opportunity' => array('type' => 'opportunityType', 'createdBy' => 'assetCreatedBy', 'createdDate' => 'assetCreatedDate'),
            'feedback'    => array('type' => 'feedbackType'),
            'ticket'      => array('type' => 'ticketType'),
            'doc'         => array('lib' => 'docLib'),
        );

        return $map[$objectType] ?? array();
    }

    /**
     * 根据对象类型获取知识列表
     * Get knowledge list by object type.
     *
     * @param  int    $libID
     * @param  string $type
     * @param  string $objectType
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getKnowledgeItems($libID, $type, $objectType, $orderBy = 'id_desc', $pager = null)
    {
        $items = $this->dao->select('*')
            ->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($libID)
            ->andWhere('deleted')->eq('0')
            ->beginIF($type != 'all')->andWhere('`type`')->eq($type)->fi()
            ->beginIF(!empty($objectType))->andWhere('objectType')->eq($objectType)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        return $items;
    }

    /**
     * 根据对象类型获取知识条目列表（支持分页）
     * Get knowledge items by object type with pagination support.
     *
     * @param  int     $libID      知识库 ID
     * @param  string  $objectType 对象类型：story, task, bug, case 等
     * @param  object  $pager      分页器对象
     * @access public
     * @return array   知识条目列表
     */
    public function getKnowledgeItemsByObjectType($libID, $objectType, $pager = null)
    {
        $items = $this->getKnowledgeItems($libID, 'object', $objectType, 'id_desc', $pager);

        /* 保留字段列表，避免被覆盖 */
        $fields = array('id', 'lib', 'type', 'file', 'objectType', 'objectID', 'title', 'content', 'contentType', 'objectData', 'attrs', 'createdBy', 'createdDate', 'editedBy', 'editedDate', 'externalID', 'syncedDate', 'deleted');

        foreach($items as $item)
        {
            if(isset($item->objectData) && !empty($item->objectData))
            {
                $objectData = json_decode($item->objectData, true);
                if(is_array($objectData))
                {
                    if($objectType == 'doc' && !empty( $objectData['protocol']))
                    {
                        $item->docID    = $objectData['id'];
                        $item->protocol = $objectData['protocol'];
                        $item->docLib   = $objectData['docLib'];
                        $item->module   = $objectData['module'];
                    }
                    foreach($objectData as $key => $value)
                    {
                        if(!in_array($key, $fields)) $item->$key = $value;
                    }
                }
            }

            if($objectType == 'case') $item->caseID = $item->objectID;

            if($objectType == 'story')
            {
                $storyObject = null;
                $originalLib = 0;
                $typeKey     = $item->typeKey ?? '';
                if(isset($item->objectData) && !empty($item->objectData))
                {
                    $storyObject = json_decode($item->objectData, true);
                    if(is_array($storyObject) && isset($storyObject['lib'])) $originalLib = (int)$storyObject['lib'];
                }

                if(isset($item->attrs) && !empty($item->attrs))
                {
                    $attrs = json_decode($item->attrs, true);
                    if(is_array($attrs) && isset($attrs['productPlan'])) $item->plan = $attrs['productPlan'];
                }

                $isFromAssetLib = (isset($item->product) && $item->product == 0 && $originalLib > 0);

                if($isFromAssetLib)
                {
                    $item->titleLink = helper::createLink('assetlib', 'storyView', "storyID={$item->objectID}");
                }
                else
                {
                    $version = (is_array($storyObject) && isset($storyObject['version'])) ? $storyObject['version'] : '';
                    $item->titleLink = helper::createLink('story', 'view', "storyID={$item->objectID}&version={$version}");
                    if(!empty($typeKey)) $item->titleLink = helper::createLink($typeKey, 'view', "storyID={$item->objectID}&version={$version}");
                    $item->titleLinkModal = true;
                }
            }

            if(isset($item->content)) unset($item->content);
            if(isset($item->objectData)) unset($item->objectData);
        }

        return $items;
    }

    /**
     * 判断知识条目是否需要同步
     * Check if knowledge item needs to be synced.
     *
     * @param  object $knowledge
     * @access public
     * @return bool
     */
    public function isKnowledgeNeedSync($knowledge)
    {
        return empty($knowledge->externalID) || strtotime($knowledge->editedDate) > strtotime($knowledge->syncedDate);
    }

    /**
     * 获取禅道相关知识。
     * Get knowledge of Zentao by object id list.
     *
     * @param int    $lib          知识库 ID
     * @param string $objectType   对象类型
     * @param array  $objectIdList 对象ID 列表
     * @access public
     * @return array
     */
    public function getKnowledgeByObjectIdList($lib, $objectType, $objectIdList)
    {
        $items = $this->dao->select('id, objectID, deleted')->from(TABLE_AI_KNOWLEDGEITEM)
            ->where('lib')->eq($lib)
            ->andWhere('objectType')->eq($objectType)
            ->andWhere('objectID')->in($objectIdList)
            ->fetchAll('objectID');

        return $items;
    }

    /**
     * 批量删除知识条目。
     * Batch delete knowledge items.
     *
     * @param  array $idList
     * @access public
     * @return bool
     */
    public function batchDeleteKnowledgeItem($idList)
    {
        $idList = array_filter($idList);
        if(empty($idList)) return false;

        $idList = array_unique($idList);
        $this->dao->update(TABLE_AI_KNOWLEDGEITEM)
            ->set('deleted')->eq('1')
            ->where('id')->in($idList)
            ->exec();

        if(dao::isError()) return false;

        $knowledgeLibs = array();
        foreach($idList as $id)
        {
            $knowledgeItem = $this->getKnowledgeItemByID($id);
            if(!$knowledgeItem) continue;

            $knowledgeLib = isset($knowledgeLibs[$knowledgeItem->lib]) ? $knowledgeLibs[$knowledgeItem->lib] : $this->getKnowledgeLibByID($knowledgeItem->lib);
            $knowledgeLibs[$knowledgeItem->lib] = $knowledgeLib;
            if(!$knowledgeLib) continue;

            $this->loadModel('zai')->deleteKnowledgeItem($knowledgeLib->externalID, $knowledgeItem->externalID);
        }

        return true;
    }

    /**
     * 获取知识库对象列表的列配置
     * Get column configuration for knowledge object list.
     *
     * @param  string $objectType 对象类型：story, task, bug, case 等
     * @access public
     * @return array  列配置数组
     */
    public function getKnowledgeObjectCols($objectType)
    {
        $moduleMapping = array(
            'story'    => array('module' => 'product',     'method' => 'browse', 'type' => 'story'),
            'task'     => array('module' => 'execution',   'method' => 'task',   'type' => 'task'),
            'case'     => array('module' => 'testcase',    'method' => 'browse'),
            'bug'      => array('module' => 'bug',         'method' => 'browse'),
            'plan'     => array('module' => 'productplan', 'method' => 'browse'),
            'release'  => array('module' => 'release',     'method' => 'browse'),
            'feedback' => array('module' => 'feedback',    'method' => 'admin'),
            'ticket'   => array('module' => 'ticket',      'method' => 'browse'),
        );

        if(isset($moduleMapping[$objectType]))
        {
            $mapping = $moduleMapping[$objectType];

            $datatable = $this->loadModel('datatable');
            $cols = $datatable->getSetting($mapping['module'], $mapping['method'], false, isset($mapping['type']) ? $mapping['type'] : '');

            if(isset($cols['actions'])) unset($cols['actions']);

            $checkIDObjectTypes = array('case', 'bug', 'release', 'feedback', 'ticket');

            foreach($cols as $key => $col)
            {
                $cols[$key]['sortType'] = false;

                if(isset($col['link'])) unset($cols[$key]['link']);
                if($key == 'assignedTo') $cols[$key]['type'] = 'user';

                if($key == 'id' && in_array($objectType, $checkIDObjectTypes))
                {
                    $cols[$key]['name']     = 'id';
                    $cols[$key]['type']     = 'checkID';
                    $cols[$key]['checkbox'] = true;
                }

                if($key == 'pri' && strpos('story,task,case,bug', $objectType) !== false)
                {
                    $moduleLang = ($objectType == 'case') ? $this->lang->testcase : $this->lang->$objectType;
                    $cols[$key]['priList'] = $moduleLang->priList;
                }

                if($key == 'type' && strpos('feedback,ticket', $objectType) !== false)
                {
                    $this->app->loadLang($objectType);
                    $cols[$key]['name'] = $objectType . 'Type';
                    $cols[$key]['map']  = $this->lang->$objectType->typeList;
                }

                if($key == 'title' || $key == 'name')
                {
                    $viewModule = $objectType;
                    $viewMethod = 'view';
                    $viewParams = '';
                    if(isset($cols[$key]['nestedToggle'])) $cols[$key]['nestedToggle'] = false;

                    switch($objectType)
                    {
                        case 'story':
                            $cols[$key]['title'] = $this->lang->ai->dataSource['productplan']['stories']['title'];
                            $viewModule = 'assetlib';
                            $viewMethod = 'storyView';
                            $viewParams = 'storyID={objectID}';
                            break;
                        case 'task':
                            $viewParams = 'taskID={objectID}';
                            break;
                        case 'case':
                            $viewModule = 'testcase';
                            $viewParams = 'caseID={objectID}&version={version}';
                            break;
                        case 'bug':
                            $viewParams = 'bugID={objectID}';
                            break;
                        case 'plan':
                            $viewModule = 'productplan';
                            $viewParams = 'planID={objectID}';
                            break;
                        case 'release':
                            $viewParams = 'releaseID={objectID}';
                            break;
                        case 'feedback':
                            $viewParams = 'feedbackID={objectID}';
                            break;
                        case 'ticket':
                            $viewParams = 'id={objectID}';
                            break;
                    }

                    if($viewParams)
                    {
                        $cols[$key]['link'] = array('url' => helper::createLink($viewModule, $viewMethod, $viewParams));

                        if($objectType != 'story')
                        {
                            $cols[$key]['link']['data-toggle'] = 'modal';
                            $cols[$key]['link']['data-size']   = 'lg';
                        }
                    }
                }
            }

            return $cols;
        }

        return isset($this->config->ai->dtable->knowledgeObjectCols[$objectType])
            ? $this->config->ai->dtable->knowledgeObjectCols[$objectType]
            : $this->config->ai->dtable->knowledgeObjectCols['default'];
    }

    /**
     * 为发布对象批量构建导入数据
     * Normalize release data list used by knowledge import.
     *
     * @param  array $items
     * @access protected
     * @return array
     */
    public function prepareReleaseKnowledgeImportList($items)
    {
        $rawItems   = array();
        $projectIDs = array();
        $buildIDs   = array();

        foreach($items as $item)
        {
            $releaseID = isset($item['id']) ? (int)$item['id'] : (isset($item['objectID']) ? (int)$item['objectID'] : 0);
            if($releaseID <= 0) continue;

            $item['id'] = $releaseID;

            if(!empty($item['project']))
            {
                foreach(explode(',', trim((string)$item['project'], ',')) as $projectID)
                {
                    if($projectID !== '') $projectIDs[$projectID] = $projectID;
                }
            }

            if(!empty($item['build']))
            {
                if(is_array($item['build']))
                {
                    foreach($item['build'] as $build) if(isset($build['id'])) $buildIDs[$build['id']] = $build['id'];
                }
                else
                {
                    foreach(explode(',', trim((string)$item['build'], ',')) as $buildID)
                    {
                        if($buildID !== '') $buildIDs[$buildID] = $buildID;
                    }
                }
            }

            $rawItems[$releaseID] = $item;
        }

        if(!$rawItems) return array();

        $releaseIDs  = array_keys($rawItems);
        $releaseList = $this->loadModel('release')->getListByCondition($releaseIDs, 0, true);
        foreach($releaseList as $release)
        {
            foreach(explode(',', trim((string)$release->project, ',')) as $projectID)
            {
                if($projectID !== '') $projectIDs[$projectID] = $projectID;
            }
            foreach(explode(',', trim((string)$release->build, ',')) as $buildID)
            {
                if($buildID !== '') $buildIDs[$buildID] = $buildID;
            }
        }

        $systemPairs  = $this->loadModel('system')->getPairs();
        $projectPairs = $projectIDs ? $this->dao->select('id,name')->from(TABLE_PROJECT)->where('id')->in($projectIDs)->fetchPairs() : array();
        $buildPairs   = $buildIDs   ? $this->dao->select('id,name')->from(TABLE_BUILD)->where('id')->in($buildIDs)->fetchPairs()   : array();

        $formatProject = static function($projectValue) use ($projectPairs)
        {
            $ids = array_filter(explode(',', trim((string)$projectValue, ',')));
            if(!$ids) return '';

            $names = array();
            foreach($ids as $id)
            {
                $key = (string)$id;
                if(isset($projectPairs[$key]) && $projectPairs[$key] !== '') $names[] = $projectPairs[$key];
            }
            return $names ? implode('，', array_unique($names)) : '';
        };

        $formatBuild = static function($value) use ($buildPairs)
        {
            if(is_array($value))
            {
                $names = array();
                foreach($value as $item)
                {
                    if(is_object($item)) $item = (array)$item;
                    if(isset($item['name']) && $item['name'] !== '') $names[] = $item['name'];
                }
                return $names ? implode('，', array_unique($names)) : '';
            }

            $ids = array_filter(explode(',', trim((string)$value, ',')));
            if(!$ids) return '';

            $names = array();
            foreach($ids as $id)
            {
                $key = (string)$id;
                if(isset($buildPairs[$key]) && $buildPairs[$key] !== '') $names[] = $buildPairs[$key];
            }
            return $names ? implode('，', array_unique($names)) : '';
        };

        $result = array();
        foreach($rawItems as $releaseID => $raw)
        {
            $info = isset($releaseList[$releaseID]) ? (array)$releaseList[$releaseID] : array();

            $systemID = $info['system'] ?? ($raw['system'] ?? '');
            $system   = $systemID === '' ? '' : zget($systemPairs, (string)$systemID, (string)$systemID);

            $project = $raw['projectName'] ?? $formatProject($info['project'] ?? ($raw['project'] ?? ''));
            if($project === '' && !empty($raw['project'])) $project = trim(str_replace(array(',', ' '), '，', $raw['project']), '，');

            $build = $formatBuild($info['builds'] ?? $info['build'] ?? null);
            if($build === '' && isset($raw['build'])) $build = $formatBuild($raw['build']);

            $result[] = array(
                'id'           => $releaseID,
                'rowID'        => $raw['rowID'] ?? $releaseID,
                'system'       => $system,
                'name'         => $info['name'] ?? ($raw['name'] ?? ($raw['title'] ?? '')),
                'project'      => $project,
                'build'        => $build,
                'status'       => $info['status'] ?? ($raw['status'] ?? ''),
                'date'         => $info['date'] ?? ($raw['date'] ?? ''),
                'releasedDate' => $info['releasedDate'] ?? ($raw['releasedDate'] ?? ''),
                'desc'         => $info['desc'] ?? ($raw['desc'] ?? ''),
                'syncedDate'   => $raw['syncedDate'] ?? '',
                'actions'      => (isset($raw['actions']) && is_array($raw['actions'])) ? $raw['actions'] : array(),
            );
        }

        return $result;
    }
}
