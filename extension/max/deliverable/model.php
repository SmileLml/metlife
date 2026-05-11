<?php
class deliverableModel extends model
{
    /**
     * 根据ID获取交付物。
     * Get deliverable by id.
     *
     * @param int     $id
     * @access public
     * @return object
     */
    public function getByID($id)
    {
        $deliverable = $this->dao->select('*')->from(TABLE_DELIVERABLE)->where('id')->eq($id)->fetch();
        if(empty($deliverable)) return false;

        $deliverable = $this->loadModel('file')->replaceImgURL($deliverable, 'desc');

        $deliverable->stages = $this->dao->select('stage,`required`')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->eq($id)->fetchPairs();

        return $deliverable;
    }

    /**
     * 获取交付物列表。
     * Get deliverable list.
     *
     * @param int    $groupID
     * @param string $browseType
     * @param int    $param
     * @param string $orderBy
     * @param object $pager
     * @access public
     * @return array
     */
    public function getList($groupID = 0, $browseType = '', $param = 0, $orderBy = 'id_desc', $pager = null)
    {
        $deliverableQuery = '';
        $browseType       = strtolower($browseType);
        if($browseType == 'bysearch')
        {
            $query = $param ? $this->loadModel('search')->getQuery($param) : '';
            if($query)
            {
                $this->session->set('deliverableQuery', $query->sql);
                $this->session->set('deliverableForm', $query->form);
            }
            if($this->session->deliverableQuery == false) $this->session->set('deliverableQuery', ' 1=1');
            $deliverableQuery = $this->session->deliverableQuery;
        }

        $deliverables = $this->dao->select('*')->from(TABLE_DELIVERABLE)
            ->where('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($groupID)
            ->andWhere('category')->ne('other')
            ->beginIF(!in_array($browseType, array('all', 'bymodule', 'bysearch')))->andWhere('status')->eq($browseType)->fi()
            ->beginIF($browseType == 'bymodule' && $param)->andWhere('module')->eq($param)->fi()
            ->beginIF($browseType == 'bysearch')->andWhere($deliverableQuery)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        $stages = $this->dao->select('*')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->in(array_keys($deliverables))->fetchGroup('deliverable', 'id');
        foreach($deliverables as $deliverable)
        {
            if(!isset($stages[$deliverable->id])) continue;
            $deliverable->stages = $stages[$deliverable->id];
        }

        return $deliverables;
    }

    /**
     * 获取交付物键值对。
     * Get deliverable list.
     *
     * @param int    $groupID
     * @param string $stageType
     * @param string $params
     * @param int    $projectID
     * @param int    $appendID
     * @param bool   $hasDeleted
     * @access public
     * @return array
    */
    public function getPairs($groupID = 0, $stageType = 'project', $params = '', $projectID = 0, $appendID = 0, $hasDeleted = false)
    {
        $this->loadModel('project');

        $projectDisabledActivities   = empty($projectID) ? array() : $this->loadModel('project')->getDisabledActivities($projectID);
        $projectDisabledDeliverables = empty($projectID) ? array() : $this->loadModel('project')->getDisabledDeliverables($projectID);

        return $this->dao->select('t1.id, t1.name')->from(TABLE_DELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLESTAGE)->alias('t2')->on('t1.id = t2.deliverable')
            ->where('1=1')
            ->beginIF(!$hasDeleted)->andWhere('t1.deleted')->eq(0)->fi()
            ->andWhere('t1.workflowGroup')->eq($groupID)
            ->beginIF($params != 'all')->andWhere('t1.systemList')->eq('0')->fi()
            ->andWhere('t1.status')->eq('enabled')
            ->beginIF($stageType)->andWhere('t2.stage')->eq($stageType)->fi()
            ->beginIF(!empty($projectDisabledActivities))->andWhere('t1.activity')->notin($projectDisabledActivities)->fi()
            ->beginIF(!empty($projectDisabledDeliverables))->andWhere('t1.id')->notin($projectDisabledDeliverables)->fi()
            ->beginIF(!empty($appendID))->orWhere('t1.id')->eq($appendID)->fi()
            ->fetchPairs();
    }

    /**
     * 构建交付物列表搜索表单。
     * Build deliverable list search form.
     *
     * @param int    $groupID
     * @param int    $queryID
     * @param string $actionURL
     * @access public
     * @return void
     */
    public function buildBrowseSearchForm($groupID = 0, $queryID = 0, $actionURL = '')
    {
        $this->config->deliverable->search['actionURL'] = $actionURL;
        $this->config->deliverable->search['queryID']   = $queryID;

        $this->config->deliverable->search['params']['module']['values']   = $this->loadModel('tree')->getOptionMenu($groupID, 'deliverable');
        $this->config->deliverable->search['params']['activity']['values'] = $this->loadModel('activity')->getOptions($groupID);

        $this->loadModel('search')->setSearchParams($this->config->deliverable->search);
    }

    /**
     * 创建交付物。
     * Create deliverable.
     *
     * @param  object $deliverable
     * @param  array  $template
     * @param  array  $stages
     * @param  array  $requires
     * @access public
     * @return bool
     */
    public function create($deliverable, $template, $stages, $requires)
    {
        $this->loadModel('file')->processImgURL($deliverable, 'desc', (string)$this->post->uid);

        if(!$deliverable->module || !$deliverable->activity) $deliverable->status = 'disabled';

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->insert(TABLE_DELIVERABLE)->data($deliverable)
             ->checkIF(!empty($deliverable->name), 'name', 'unique', "workflowGroup = " . $deliverable->workflowGroup . " AND `deleted` = '0'")
             ->exec();
        if(dao::isError()) return false;

        $deliverableID = $this->dao->lastInsertID();

        foreach($stages as $key => $stage)
        {
            if(!$stage) continue;

            $deliverableStage = new stdclass();
            $deliverableStage->deliverable = $deliverableID;
            $deliverableStage->stage       = $stage;
            $deliverableStage->required    = $requires[$key];
            $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
        }

        $this->saveTemplate($deliverableID, $template);
        $this->loadModel('action')->create('deliverable', $deliverableID, 'opened');
        $this->file->updateObjectID($this->post->uid, $deliverableID, 'deliverable');

        return !dao::isError();
    }

    /**
     * 更新交付物。
     * Update deliverable.
     *
     * @param  int    $id
     * @param  object $deliverable
     * @param  array  $template
     * @param  array  $stages
     * @param  array  $requires
     * @access public
     * @return bool
     */
    public function update($id, $deliverable, $template, $stages, $requires)
    {
        $this->loadModel('file')->processImgURL($deliverable, 'desc', (string)$this->post->uid);
        $oldDeliverable = $this->fetchByID($id);

        if(!$deliverable->module || !$deliverable->activity) $deliverable->status = 'disabled';

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->update(TABLE_DELIVERABLE)->data($deliverable)
             ->checkIF(!empty($deliverable->name), 'name', 'unique', "id != $id AND workflowGroup = " . $oldDeliverable->workflowGroup . " AND `deleted` = '0'")
             ->where('id')->eq($id)->exec();
        if(dao::isError()) return false;

        $this->dao->delete()->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->eq($id)->exec();
        foreach($stages as $key => $stage)
        {
            if(!$stage) continue;
            $deliverableStage = new stdclass();
            $deliverableStage->deliverable = $id;
            $deliverableStage->stage       = $stage;
            $deliverableStage->required    = $requires[$key];
            $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
        }

        $newTemplate = $this->saveTemplate($id, $template);
        $oldTemplate = $oldDeliverable->template ? json_decode($oldDeliverable->template, true) : array();
        $comment     = $this->deleteOrRenameFiles($oldTemplate, $newTemplate);
        $changes     = common::createChanges($oldDeliverable, $deliverable);

        if($changes || $comment)
        {
            $actionID = $this->loadModel('action')->create('deliverable', $id, 'edited', $comment);
            $this->action->logHistory($actionID, $changes);
        }

        $this->file->updateObjectID($this->post->uid, $id, 'deliverable');

        return !dao::isError();
    }

    /**
     * 保存交付物模板。
     * Save deliverable template.
     *
     * @param int     $deliverableID
     * @param array   $templates
     * @access public
     * @return void
     */
    public function saveTemplate($deliverableID, $templates)
    {
        /* 向TABLE_FILE表中extra字段添加deliverable_template_id。 */
        $this->loadModel('file');
        $files = array();
        foreach($_FILES as $key => $file)
        {
            foreach($file['name'] as $index => $fileName)
            {
                $_FILES[$key]['extra'][$index] = "{$key}_{$index}";
                if(empty($fileName)) unset($_FILES[$key]['error'][$index]);
            }

            $files = arrayUnion($files, $this->file->saveUpload('deliverable', $deliverableID, '', $key));
        }

        $fileList = $this->dao->select('extra, id, title')->from(TABLE_FILE)->where('id')->in(array_keys($files))->fetchAll('extra');

        /* 将交付物的多维数组转换成扁平的数组，填充附件和文件，同一交付物可以有多个文件，ID相同即可。 */
        $deliverables = array();
        $docIdList    = array();
        foreach($templates as $id => $template)
        {
            foreach($template['name'] as $index => $name)
            {
                $deliverable = array();
                $deliverable['id']         = $id;
                $deliverable['doc']        = $template['doc'][$index] ?? '';
                $deliverable['docVersion'] = $template['docVersion'][$index] ?? '';
                $deliverable['fileID']     = $template['fileID'][$index] ?? '';
                $deliverable['name']       = $template['name'][$index] ?? '';

                $fileExtra = 'template_' . $id . '_' . $index;
                if(isset($fileList[$fileExtra]))
                {
                    $deliverable['fileID'] = $fileList[$fileExtra]->id;
                    $deliverable['name']   = $fileList[$fileExtra]->title;
                }

                if(empty($deliverable['fileID']) && empty($deliverable['doc'])) continue; //  两者都为空的不保存

                $docID = $deliverable['doc'];
                if($docID && in_array($docID, $docIdList)) continue; // 去重文档

                $deliverables[] = $deliverable;
                if($docID) $docIdList[] = $docID;
            }
        }

        $docs = $this->dao->select('id, title')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchPairs();

        /* 填充文档名称。 */
        foreach($deliverables as $id => $deliverable)
        {
            if(!empty($deliverable['doc']) && empty($deliverable['name'])) $deliverables[$id]['name'] = $docs[$deliverable['doc']];
        }

        $this->dao->update(TABLE_DELIVERABLE)->set('template')->eq(json_encode($deliverables))->where('id')->eq($deliverableID)->exec();

        return $deliverables;
    }

    /**
     * 删除或重命名文件。
     * Delete or rename files.
     *
     * @param array  $oldTemplate
     * @param array  $newTemplate
     * @access public
     * @return void
     */
    public function deleteOrRenameFiles($oldTemplate, $newTemplate)
    {
        $comment  = '';
        $newFiles = array();
        $newDocs  = array();
        $oldFiles = array();
        $oldDocs  = array();
        $versions = array();
        foreach($newTemplate as $item)
        {
            if(!empty($item['fileID']))   $newFiles[$item['fileID']] = $item['name'];
            else if(!empty($item['doc'])) $newDocs[$item['doc']]     = $item['name'];
        }

        foreach($oldTemplate as $item)
        {
            if(!empty($item['fileID']))
            {
                if(empty($item['name']))
                {
                    $oldFiles[$item['fileID']] = $this->dao->select('title')->from(TABLE_FILE)->where('id')->eq($item['fileID'])->fetch('title');
                }
                else
                {
                    $oldFiles[$item['fileID']] = $item['name'];
                }
            }
            else if(!empty($item['doc']))
            {
                if(empty($item['name']))
                {
                    $doc = $this->dao->select('title,version')->from(TABLE_DOC)->where('id')->eq($item['doc'])->fetch();
                    $oldDocs[$item['doc']]  = $doc->title;
                    $versions[$item['doc']] = $doc->version;
                }
                else
                {
                    $oldDocs[$item['doc']]  = $item['name'];
                    $versions[$item['doc']] = $item['docVersion'];
                }
            }
        }

        /* 新增文件 或 改名文件*/
        foreach($newFiles as $fileID => $name)
        {
            if(isset($oldFiles[$fileID]) && trim($name) != '' && $oldFiles[$fileID] != $name)
            {
                $comment .= sprintf($this->lang->deliverable->renamedFile, $oldFiles[$fileID], $name) . '<br>';
                $this->dao->update(TABLE_FILE)->set('title')->eq($name)->where('id')->eq($fileID)->exec();
            }

            if(!isset($oldFiles[$fileID])) $comment .= sprintf($this->lang->deliverable->addedFile, $name) . '<br>';
        }

        /* 新增文档 或 改名文档。*/
        foreach($newDocs as $docID => $name)
        {
            if(isset($oldDocs[$docID]) && trim($name) != '' && $oldDocs[$docID] != $name)
            {
                $comment .= sprintf($this->lang->deliverable->renamedDoc, $oldDocs[$docID], $name) . '<br>';
                $this->dao->update(TABLE_DOC)->set('title')->eq($name)->where('id')->eq($docID)->exec();
                $this->dao->update(TABLE_DOCCONTENT)->set('title')->eq($name)->where('doc')->eq($docID)->andWhere('version')->eq($versions[$docID])->exec();
            }

            if(!isset($oldDocs[$docID])) $comment .= sprintf($this->lang->deliverable->addedDoc, $name) . '<br>';
        }

        /* 删除文件 */
        foreach($oldFiles as $fileID => $name)
        {
            if(!isset($newFiles[$fileID]))
            {
                $comment .= sprintf($this->lang->deliverable->deletedFile, $name) . '<br>';
                $this->dao->update(TABLE_FILE)->set('deleted')->eq('1')->where('id')->eq($fileID)->exec();
            }
        }

        /* 删除文档 */
        foreach($oldDocs as $docID => $name)
        {
            if(!isset($newDocs[$docID])) $comment .= sprintf($this->lang->deliverable->deletedDoc, $name) . '<br>';
        }

        return $comment;
    }

    /**
     * 构造交付物适用范围列表。
     * Build deliverable model list.
     *
     * @param  int $groupID
     * @access public
     * @return array
     */
    public function buildStageList($groupID = 0)
    {
        $this->app->loadLang('stage');
        $this->app->loadLang('execution');

        $stageList['project'] = $this->lang->projectCommon . $this->lang->deliverable->whenClose;
        $workflowGroup = $this->loadModel('workflowGroup')->getByID($groupID);

        if(!$workflowGroup) return $stageList;

        if($workflowGroup->projectModel == 'kanban')
        {
            $stageList['kanban'] = $this->lang->execution->kanban . $this->lang->deliverable->whenClose;
        }
        elseif($workflowGroup->projectModel == 'ipd')
        {
            foreach($this->lang->stage->ipdTypeList as $key => $value)
            {
                if(in_array($key, array('launch', 'lifecycle')) && in_array($workflowGroup->projectType, array('tpd', 'cbb'))) continue; // 预研和平台项目不支持发布阶段和生命周期阶段
                if(in_array($key, array('concept', 'lifecycle')) && in_array($workflowGroup->projectType, array('cpdproduct', 'cpdproject'))) continue; // IPD定制项目不支持概念阶段和生命周期阶段
                $stageList[$key] = $value . $this->lang->stage->common . $this->lang->deliverable->whenClose;
            }
        }
        elseif(in_array($workflowGroup->projectModel, array('waterfall', 'waterfallplus')))
        {
            foreach($this->lang->stage->typeList as $key => $value)
            {
                $stageList[$key] = $value . $this->lang->stage->common . $this->lang->deliverable->whenClose;
            }
        }
        elseif(in_array($workflowGroup->projectModel, array('scrum', 'agileplus')))
        {
            $stageList['sprint'] = $this->lang->execution->typeList['sprint'] . $this->lang->deliverable->whenClose;
        }

        return $stageList;
    }

    /**
     * 解码交付物模板, 处理成展示格式。
     * Decode deliverable template, process to display format.
     *
     * @param string $template
     * @access public
     * @return array
     */
    public function decodeTemplate($template, $method = 'view')
    {
        $this->loadModel('doc');
        $template   = $template ? json_decode($template, true) : array();
        $fileIdList = array_column($template, 'fileID');
        $docIdList  = array_column($template, 'doc');

        $files = $this->dao->select('id, title, size, extension')->from(TABLE_FILE)->where('id')->in($fileIdList)->fetchAll('id');
        $docs  = $this->dao->select('*')->from(TABLE_DOC)->where('id')->in($docIdList)->fetchAll('id', false);

        $deliverables = array();
        foreach($template as $item)
        {
            $item['category'] = $method == 'view' ? $item['name'] : $this->lang->other;
            if(isset($files[$item['fileID']]))
            {
                $item['file'] = $files[$item['fileID']];
            }
            elseif(isset($docs[$item['doc']]))
            {
                $item['doc']          = $docs[$item['doc']];
                $item['doc']->canView = $this->doc->checkPrivDoc($item['doc']);
            }

            if(empty($item['file']) && empty($item['doc'])) continue;
            $deliverables[] = $item;
        }

        if($method == 'view' && empty($deliverables)) return array();
        return empty($deliverables) ? array(array('category' => $this->lang->other)) : $deliverables;
    }

    /**
     * 判断交付物是否可点击。
     * Check if deliverable is clickable.
     *
     * @param object $deliverable
     * @param string $action
     * @access public
     * @return bool
     */
    public static function isClickable($deliverable, $action)
    {
        if(!empty($deliverable->builtin)) return false;

        if($action == 'enable')  return $deliverable->status == 'disabled';
        if($action == 'disable') return $deliverable->status == 'enabled';
        if($action == 'delete')
        {
            return !in_array($deliverable->category, array('PP', 'SRS', 'ITTC', 'STTC', 'unittest', 'feature', 'intergrate', 'system', 'smoke', 'bvt'));
        }

        return true;
    }

    /**
     * 设置交付物冻结状态。
     * Set frozen status for deliverable.
     *
     * @param  array  $deliverableReviewPairs
     * @param  string $frozenStatus 空表示不冻结|yes冻结|tmp临时冻结
     * @param  string $params all更新全部交付物，不为all时不更新冻结状态的交付物
     * @access public
     * @return void
     */
    public function setFrozen($deliverableReviewPairs, $frozenStatus = '', $params = '')
    {
        if(empty($deliverableReviewPairs)) return;

        $deliverableList = $this->dao->select('t1.id, t1.doc, t2.category, t4.items')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')
            ->leftJoin(TABLE_REVIEW)->alias('t3')->on('t3.deliverable = t1.id')
            ->leftJoin(TABLE_OBJECT)->alias('t4')->on('t3.object = t4.id')
            ->where('t1.id')->in(array_keys($deliverableReviewPairs))
            ->andWhere('t3.id')->in($deliverableReviewPairs)
            ->beginIF($params != 'all')->andWhere('t1.frozen')->ne('yes')->fi()
            ->fetchAll('id');
        if(empty($deliverableList)) return;

        $this->dao->begin();

        $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('frozen')->eq($frozenStatus)->where('id')->in(array_keys($deliverableList))->exec();
        if(dao::isError()) return $this->dao->rollBack();

        $deliverableDocs = array_filter(array_column($deliverableList, 'doc'));
        if(!empty($deliverableDocs)) $this->dao->update(TABLE_DOC)->set('frozen')->eq($frozenStatus)->where('id')->in($deliverableDocs)->exec();
        if(dao::isError()) return $this->dao->rollback();

        $this->app->loadLang('testcase');
        $this->app->loadLang('design');
        $caseStageList  = array_filter(array_keys($this->lang->testcase->stageList));
        $designTypeList = array_filter(array_keys($this->lang->design->typeList));
        foreach($deliverableList as $deliverable)
        {
            if(empty($deliverable->items)) continue;

            $deliverableObjects = array_keys(json_decode($deliverable->items, true));
            if($deliverable->category == 'PP')  $objectTable = TABLE_PROJECT;
            if($deliverable->category == 'SRS') $objectTable = TABLE_STORY;
            if(in_array($deliverable->category, $designTypeList)) $objectTable = TABLE_DESIGN;
            if(!empty($objectTable)) $this->dao->update($objectTable)->set('frozen')->eq($frozenStatus)->where('id')->in($deliverableObjects)->exec();
            if(dao::isError()) return $this->dao->rollback();
        }

        $this->dao->commit();
    }
}
