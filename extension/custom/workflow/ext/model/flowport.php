<?php
/**
 * Export by id.
 *
 * @param  int    $id
 * @access public
 * @return array
 */
public function export($id)
{
    $workflow = $this->dao->select('*')->from(TABLE_WORKFLOW)->where('id')->eq($id)->fetch();
    if(!$workflow) die($this->lang->workflow->tipsNoWorkflow);

    global $dbh;
    $showCreateTableSQL = "SHOW CREATE TABLE `{$workflow->table}`";
    $result = $dbh->query($showCreateTableSQL)->fetch(PDO::FETCH_ASSOC);
    $createTableSQL = $result['Create Table'] . ';';

    /*  获取当前工作流的字段、字段动作、标签、关联数据、联动、联动布局、报表设计、sql相关数据、版本、子表。 */
    $fields          = $this->getListByTable('workflowfield',    array('module' => $workflow->module),     'id');
    $actions         = $this->getListByTable('workflowaction',   array('module' => $workflow->module),     'id');
    $labels          = $this->getListByTable('workflowlabel',    array('module' => $workflow->module),     'id');
    $layouts         = $this->getListByTable('workflowlayout',   array('module' => $workflow->module),     'id');
    $linkDatas       = $this->getListByTable('workflowlinkdata', array('objectType' => $workflow->module), 'id');
    $relations       = $this->getListByTable('workflowrelation', array('prev' => $workflow->module),       'id');
    $relationLayouts = $this->getListByTable('workflowrelation', array('prev' => $workflow->module),       'id');
    $reports         = $this->getListByTable('workflowreport',   array('module' => $workflow->module),     'id');
    $sqls            = $this->getListByTable('workflowsql',      array('module' => $workflow->module),     'id');
    $versions        = $this->getListByTable('workflowversion',  array('module' => $workflow->module),     'id');
    $childTables     = $this->getListByTable('workflow',         array('type' => 'table', 'parent' => $workflow->module), 'id');

    foreach($fields as $field)
    {
        if(in_array($field->control, array('select', 'multi-select', 'radio', 'checkbox')) && is_numeric($field->options))
        {
            $field->dataSourceCode = $this->dao->select('code')->from(TABLE_WORKFLOWDATASOURCE)->where('id')->eq($field->options)->fetch('code');
        }
    }

    unset($workflow->id);
    unset($workflow->actions);
    unset($workflow->positionModule);

    $createSql            = array('command' => 'create_table', 'table' => $workflow->table,         'sql'  => $createTableSQL);
    $workFlowConfig       = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOW',         'rows' => array($workflow), 'mode' => 'mainTable');
    $fieldConfig          = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWFIELD',    'rows' => $fields);
    $actionConfig         = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWACTION',   'rows' => $actions);
    $labelConfig          = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWLABEL',    'rows' => $labels);
    $layoutConfig         = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWLAYOUT',   'rows' => $layouts);
    $linkDataConfig       = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWLINKDATA', 'rows' => $linkDatas);
    $relationConfig       = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWRELATION', 'rows' => $relations);
    $relationLayoutConfig = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWRELATION', 'rows' => $relationLayouts);
    $reportConfig         = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWREPORT',   'rows' => $reports);
    $sqlConfig            = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWSQL',      'rows' => $sqls);
    $versionConfig        = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOWVERSION',  'rows' => $versions);
    $childTablesConfig    = array('command' => 'insert_data',  'table' => 'TABLE_WORKFLOW',         'rows' => $childTables, 'mode' => 'childTable');

    $configList = array('createSql', 'workFlowConfig', 'fieldConfig', 'actionConfig', 'labelConfig', 'layoutConfig', 'linkDataConfig', 'relationConfig', 'relationLayoutConfig', 'reportConfig', 'sqlConfig', 'versionConfig', 'childTablesConfig');

    /* 获取子表的创建sql。 */
    $createChildTableSQL = array();
    if(count($childTables) >= 1)
    {
        $i = 1;
        foreach($childTables as $childTable)
        {
            $showCreateTableSQL = "SHOW CREATE TABLE `{$childTable->table}`";
            $result = $dbh->query($showCreateTableSQL)->fetch(PDO::FETCH_ASSOC);

            /* 处理子表的建表语句。 */
            $sqlCreateParamName    = $this->lang->workflow->sqlCreateParamName . $i;
            $createChildTableSQL   = $result['Create Table'] . ';';
            ${$sqlCreateParamName} = array('command' => 'create_child_table', 'table' => $childTable->table, 'sql' => $createChildTableSQL);

            /* 处理子表的字段信息。 */
            $childParamName    = $this->lang->workflow->childParamName . $i;
            $childFields       = $this->getListByTable('workflowfield', array('module' => $childTable->module), 'id');
            ${$childParamName} = array('command' => 'insert_child_data', 'table' => 'TABLE_WORKFLOWFIELD', 'rows' => $childFields);

            /* 处理子表的获取数据sql相关。 */
            $childSqlParamName    = $this->lang->workflow->childSqlParamName . $i;
            $sqlRows              = $this->getListByTable('workflowsql', array('module' => $childTable->module), 'id');
            ${$childSqlParamName} = array('command' => 'insert_data', 'table' => 'TABLE_WORKFLOWSQL', 'rows' => $sqlRows);

            /* 获取子表的界面设置信息。 */
            $childLayoutParamName    = $this->lang->workflow->childLayoutParamName . $i;
            $childLayouts            = $this->getListByTable('workflowlayout', array('module' => $childTable->module), 'id');
            ${$childLayoutParamName} = array('command' => 'insert_data', 'table' => 'TABLE_WORKFLOWLAYOUT', 'rows' => $childLayouts);

            array_push($configList, $sqlCreateParamName, $childParamName, $childSqlParamName, $childLayoutParamName);
            $i++;
        }
    }

    return compact(...$configList);
}

/**
 * Get records by table and filters.
 *
 * @param  string       $table
 * @param  array        $filters
 * @param  array|string $excludeFields
 * @access public
 * @return array
 */
public function getListByTable($table, $filters = array(), $excludeFields = array())
{
    $stmt = $this->dao->select('*')->from($this->config->objectTables[$table])->where('1=1');
    foreach($filters as $field => $value) $stmt->andWhere($field)->eq($value);
    $list = $stmt->fetchAll();

    if(is_string($excludeFields)) $excludeFields = explode(',', $excludeFields);
    foreach($excludeFields as $excludeField)
    {
        $list = array_map(function($record) use ($excludeField)
        {
            if(isset($record->$excludeField)) unset($record->$excludeField);
            return $record;
        }, $list);
    }

    return $list;
}

/**
 * Get defaulat name.
 *
 * @param  string $module
 * @access public
 * @return array
 */
public function getDefaultName($module)
{
    return $module . '_' . date('ymd');
}

/**
 * Get basic info of workflow export.
 *
 * @param  string $defaultName
 * @access public
 * @return array
 */
public function getWorkflowExportInfo($defaultName)
{
    $info = fixer::input('post')
        ->setDefault('name', $defaultName)
        ->add('host', $_SERVER['HTTP_HOST'])
        ->setIF(isset($this->config->db), 'database', $this->config->db->name)
        ->get();

    return (array)$info;
}

/**
 * Export service.
 *
 * @param  int    $id
 * @param  string $module
 * @access public
 * @return string
 */
public function exportService($id, $module)
{
    $defaultName = $this->getDefaultName($module);

    $workflowConfig = $this->export($id);
    $basicInfo      = array('info' => $this->getWorkflowExportInfo($defaultName));
    $configs        = array_merge($basicInfo, $workflowConfig);

    $exportPath = $this->getExportPath();
    $exportFile = $exportPath . $defaultName . '.php';

    if(!is_dir($exportPath)) mkdir($exportPath, 0777, true);
    file_put_contents($exportFile, json_encode($configs, JSON_PRETTY_PRINT));

    return $exportFile;
}

/**
 * Get work flow config path.
 *
 * @access public
 * @return string
 */
public function getExportPath()
{
    return $this->app->getTmpRoot() . 'workflow' . DS;
}

/**
 * 根据表名获取表字段信息。
 *
 * @param  string $table
 * @access public
 * @return array
 */
public function getColumnsByTable($module, $table)
{
    if(!$this->checkTableExist($table)) return array();
    $oldFields = $this->dao->select('*')->from(TABLE_WORKFLOWFIELD)->where('module')->eq($module)->fetchAll();

    $columns = array();
    foreach($oldFields as $column)
    {
        $columns[$column->field] = array();

        $columns[$column->field]['field']   = $column->field;
        $columns[$column->field]['type']    = trim($column->type . ($column->length ? "({$column->length})" : ''));
        $columns[$column->field]['name']    = $column->name;
        $columns[$column->field]['default'] = $column->default;
        $columns[$column->field]['buildin'] = $column->buildin;
        $columns[$column->field]['role']    = $column->role;
    }

    return $columns;
}

/**
 * Get all fields by table.
 *
 * @param  string $table
 * @access public
 * @return array
 */
public function getFieldsByTable($table)
{
    $fields = array();

    $fieldInfo = $this->dao->query('DESCRIBE ' . $table)->fetchAll();
    foreach($fieldInfo as $field) $fields[] = $field->Field;

    return $fields;
}

/**
 * Check table field.
 *
 * @param  string $module
 * @param  string $table
 * @param  array  $buildin
 * @param  array  $newFields
 * @access public
 * @return array
 */
public function checkTableField($module, $table, $buildin, $newFields = array())
{
    $oldFields = $this->getColumnsByTable($module, $table);

    // Builtin fields are not display.
    $newFields = array_filter($newFields, function($field){ return $field['field'] !== 'id';});
    $newFields = array_map(function($column)
    {
        $newColumn = array();
        $newColumn['field']   = $column['field'];
        $newColumn['type']    = trim($column['type'] . ($column['length'] ? "({$column['length']})" : ''));
        $newColumn['name']    = $column['name'];
        $newColumn['default'] = $column['default'];
        $newColumn['buildin'] = $column['buildin'];
        $newColumn['role']    = $column['role'];

        return $newColumn;
    }, $newFields);

    $newFields = array_combine(array_column($newFields, 'field'), $newFields);
    $mapping   = array_map(function($column) { return $column['name'] . '&nbsp;&nbsp;&nbsp;' . $column['field'] . '&nbsp;' . $column['type']; }, $oldFields);

    $diffFields = array();
    foreach($newFields as $index => $fieldInfo)
    {
        // If the table does not exist, display all fields.
        if(empty($oldFields)) break;

        if(in_array($fieldInfo['role'], array('default', 'buildin'))) continue;

        if(!isset($oldFields[$fieldInfo['field']]))
        {
            $diffFields[] = $fieldInfo;
            continue;
        }

        $oldField = $oldFields[$fieldInfo['field']];
        if(array_diff($fieldInfo, $oldField)) $diffFields[] = $fieldInfo;
    }

    if(!empty($oldFields))
    {
        foreach($oldFields as $oldField)
        {
            if(in_array($oldField['role'], array('default', 'buildin'))) continue;
            if(!isset($newFields[$oldField['field']]))
            {
                $diffFields[] = $oldField;
                continue;
            }
        }
    }

    return array($newFields, $mapping, $diffFields);
}

/**
 * Check table exist.
 *
 * @param  string $table
 * @access public
 * @return bool
 */
public function checkTableExist($table)
{
    return $this->dao->query("show tables like '{$table}'")->rowCount() > 0;
}

/**
 * Get config by exported file.
 *
 * @param  string $name
 * @access public
 * @return array
 */
public function getConfigByFileName($name)
{
    $workFlowConfigFile = $this->getExportPath() . $name;
    if(!is_file($workFlowConfigFile)) die('工作流配置文件不存在');

    return json_decode(file_get_contents($workFlowConfigFile), true);
}

/**
 * Get basic info list by file list.
 *
 * @param  array $files
 * @access public
 * @return array
 */
public function getInfoListByFiles($files)
{
    $infoList = array();
    foreach($files as $id => $file)
    {
        $workflowConfig = $this->getExportPath() . $file;
        $workflowConfig = json_decode(file_get_contents($workflowConfig), true);

        $infoList[$id] = $workflowConfig['info'];
    }

    uasort($infoList, function($a, $b)
    {
        return strtotime($b['date']) - strtotime($a['date']);
    });

    return $infoList;
}

/**
 * Get table columns paris.
 *
 * @param  string $table
 * @access public
 */
public function getTableColumns($table)
{
    if(!$this->checkTableExist($table)) return array();

    $columns = $this->dao->query("SHOW COLUMNS FROM `{$table}`")->fetchAll();
    return array('' => '') + array_combine(array_column($columns, 'Field'), array_column($columns, 'Field'));
}

/**
 * Import by user operate.
 *
 * @param  array  $configs
 * @param  object $mapping
 * @param  array  $tableConfigs
 * @access public
 * @return array
 */
public function importByUserOperate($configs, $mapping, $tableConfigs)
{
    $workflow = !empty($configs['workFlowConfig']) ? current($configs['workFlowConfig']['rows']) : array();
    /* 先判断表是否存在。 */
    foreach($tableConfigs as $key => $tableConfig)
    {
        list($table, $module, $mode) = $tableConfig;
        if($this->checkTableExist($table))
        {
            $createCommand = $mode == 'main' ? 'create_table'  : 'create_child_table';
            $configs = array_filter($configs, function($config) use($createCommand, $table) { return !($config['command'] === $createCommand && $config['table'] === $table); });

            $fieldConfigs = $key == 0 ? $configs['fieldConfig'] : $configs[$this->lang->workflow->childParamName . $key];
            list($newField, $_) = $this->checkTableField($module, $table, $workflow['buildin'], $fieldConfigs['rows']);
            $configs = array_merge($configs, $this->buildTableOpreateCommand($module, $table, $newField, $mapping->mapping[$table]));
        }
    }

    $deleteLayout    = array();
    $notDeleteLayout = array();
    $layouts         = array();
    $actionMapping   = $mapping->actionMapping;
    $allLayouts      = array_merge(...array_values(array_map(function($row){ return $row['rows'];}, array_filter($configs, function($config){ return $config['table'] === 'TABLE_WORKFLOWLAYOUT'; }))));
    $layoutTable     = TABLE_WORKFLOWLAYOUT;
    foreach($actionMapping as $action => $result)
    {
        if(!$result)
        {
            $notDeleteLayout[] = $action;
            continue;
        }

        $deleteLayout[] = array('command' => 'delete_field_layout', 'table' => 'TABLE_WORKFLOWLAYOUT', 'sql' => "DELETE FROM {$layoutTable} WHERE `module` = '{$workflow['module']}' AND `action` = '{$action}'");

        $actionLayouts = array_filter($allLayouts, function($layout) use($action){ return $layout['action'] == $action; });

        foreach($actionLayouts as $layout)
        {
            if(strpos($layout['field'], 'sub_') !== false)
            {
                $module = str_replace('sub_', '', $layout['field']);
                $subLayouts = array_filter($actionLayouts, function($subLayout) use($module, $action){ return $subLayout['module'] == $module && $subLayout['action'] == $action; });

                $layouts = array_merge($layouts, $subLayouts);
            }
            else
            {
                $layouts[] = $layout;
            }
        }
    }
    //移除所有的布局相关数据
    $configs = array_filter($configs, function($config){ return $config['table'] !== 'TABLE_WORKFLOWLAYOUT' && $config['command'] !== 'delete_field_layout'; });
    $configs['layoutConfig'] = array('command' => 'insert_data', 'table' => 'TABLE_WORKFLOWLAYOUT', 'rows' => $layouts);
    $configs = array_merge($configs, $deleteLayout);

    //处理field的数据源问题
    $fields = &$configs['fieldConfig']['rows'];
    $dataSourceMapping = $this->dao->select('code, id')->from(TABLE_WORKFLOWDATASOURCE)->fetchPairs('code');

    foreach($fields as &$field)
    {
        if(isset($field['dataSourceCode']))
        {
            if($field['dataSourceCode'] && isset($dataSourceMapping[$field['dataSourceCode']])) $field['options'] = $dataSourceMapping[$field['dataSourceCode']];

            unset($field['dataSourceCode']);
        }
    }

    return $this->importByCommands($configs, $notDeleteLayout);
}

/**
 * Build table opreate command.
 *
 * @param  string $module
 * @param  string $table
 * @param  array  $newField
 * @param  array  $mapping
 * @access public
 * @return array
 */
public function buildTableOpreateCommand($module, $table, $newField, $mapping = array())
{
    $commands = array();
    $alterModifyTempalte = "ALTER TABLE `{$table}` CHANGE `%s` `%s` %s";
    $alterAddTempalte    = "ALTER TABLE `{$table}` ADD    `%s` %s";
    $dropColumnTempalte  = "ALTER TABLE `{$table}` DROP   `%s`";

    $oldFields = $this->getColumnsByTable($module, $table);
    $oldFields = array_combine(array_column($oldFields, 'field'), array_map(function($column) { return array($column['field'], $column['type'], $column['default']); }, $oldFields));

    $allFields = $this->getFieldsByTable($table);

    foreach($newField as $field)
    {
        if($field['buildin'] == '1') continue;
        // 模块不同但主表相同的工作流导入同一个字段时，略过
        if(in_array($field['field'], $allFields) && empty($mapping[$field['field']])) continue;

        $typeList = explode('(', $field['type']);
        $processed = array_map(function($item){ return trim(trim($item, ')'), '('); }, $typeList);
        $type      = isset($processed[0]) ? $processed[0] : '';
        $length    = isset($processed[1]) ? $processed[1] : '';

        $result = $this->compareFields($field['field'], array($type, $length), $oldFields[$field['field']] ?? array(), $mapping);
        if(!$result) continue;

        if($mapping[$field['field']])
        {
            $mappingField = $mapping[$field['field']] ?? $field['field'];
            $sql = sprintf($alterModifyTempalte, $field['field'], $mappingField, $type . ($length ? "({$length})" : ''));
        }
        else
        {
            $sql = sprintf($alterAddTempalte, $field['field'], $type . ($length ? "({$length})" : ''));
        }

        if($field['default']) $sql .= ' DEFAULT ' . "'{$field['default']}'";

        $commands[] = array('command' => 'modify_column_sql', 'table' => $table, 'sql' => $sql);
    }

    return $commands;
}

/**
 * Compare fields.
 *
 * @param  string $fieldName
 * @param  array  $new
 * @param  array  $old
 * @param  array  $mapping
 * @access public
 * @return bool
 */
public function compareFields($fieldName, $new, $old, $mapping)
{
    if(empty($old)) return true;
    if($mapping[$fieldName] !== $fieldName) return true;

    $oldType = $old[1];
    list($newType, $newLength) = $new;

    $processed = array_map(function($item){ return trim(trim($item, ')'), '('); }, explode('(', $oldType));
    $oldType   = isset($processed[0]) ? $processed[0] : '';
    $oldLength = isset($processed[1]) ? $processed[1] : '';

    if($newType == 'enum' || $oldType == 'enum') return false;
    if($newType == 'mediumint' and strstr($oldType, $newType)) return false;

    if($newType != $oldType || $oldLength != $newLength) return true;

    return false;
}

/**
 * Import by commands.
 *
 * @param  array  $configs
 * @access public
 * @return array
 */
public function importByCommands($configs, $notDeleteLayout)
{
    $createTableConfigs  = array_filter($configs, function($config){ return $config['command'] === 'create_table' || $config['command'] == 'create_child_table'; });
    $deleteColumnConfigs = array_filter($configs, function($config){ return $config['command'] === 'delete_column_sql'; });
    $modifyColumnConfigs = array_filter($configs, function($config){ return $config['command'] === 'modify_column_sql'; });
    $addColumnConfigs    = array_filter($configs, function($config){ return $config['command'] === 'add_column_sql'; });
    $insertDataConfigs   = array_filter($configs, function($config){ return $config['command'] === 'insert_data' || $config['command'] == 'insert_child_data'; });
    $insertChildConfigs  = array_filter($configs, function($config){ return $config['command'] === 'insert_child_row'; });
    $deleteTableConfigs  = array_filter($configs, function($config){ return $config['command'] === 'delete_table_field'; });

    $originalSqlMode = $this->dao->query("SELECT @@sql_mode")->fetch();
    $this->dao->exec("SET sql_mode = ''");

    $sqlConfigs = array('createTableConfigs', 'deleteColumnConfigs', 'modifyColumnConfigs', 'addColumnConfigs');
    foreach($sqlConfigs as $sqlConfig)
    {
        foreach(${$sqlConfig} as $config) $this->dao->exec($config['sql']);
    }

    $this->dao->begin();
    try
    {
        foreach($deleteTableConfigs as $config)
        {
            if(empty($config['rows'])) continue;

            foreach($config['rows'] as $row)
            {
                $this->dao->delete()->from(constant($config['table']))
                    ->where('module')->eq($row['module'])
                    ->andWhere('field')->eq($row['field'])
                    ->exec();
            }
        }

        foreach($insertDataConfigs as $config)
        {
            if(empty($config['rows'])) continue;

            if($config['table'] === 'TABLE_WORKFLOWLABEL')
            {
                $isDeleted = false;
                foreach($config['rows'] as $row)
                {
                    $isExists = $this->dao->select('*')->from(constant($config['table']))->where('module')->eq($row['module'])->andWhere('action')->eq($row['action'])->andWhere('code')->eq($row['code'])->fetch();
                    if(empty($isExists))
                    {
                        $this->dao->insert(constant($config['table']))->data($row)->exec();
                    }
                    else
                    {
                        $this->dao->update(constant($config['table']))->data($row)->where('module')->eq($row['module'])->andWhere('action')->eq($row['action'])->andWhere('code')->eq($row['code'])->exec();
                    }
                }
            }
            else
            {
                if($config['table'] == 'TABLE_WORKFLOWLAYOUT')
                {
                    $this->dao->delete()->from(constant($config['table']))->where('module')->eq($config['rows'][0]['module'])->andWhere('action')->notIn($notDeleteLayout)->exec();
                }

                foreach($config['rows'] as $row)
                {
                    $sql = $this->dao->insert(constant($config['table']))->data($row)->get();
                    $sql .= ' ON DUPLICATE KEY UPDATE ';
                    foreach($row as $key => $value) $sql .= "`{$key}` = VALUES(`{$key}`),";
                    $sql = substr($sql, 0, -1);

                    $this->dao->exec($sql);
                }
            }
        }

        $this->dao->commit();

        if(isset($originalSqlMode) && $originalSqlMode) $this->dao->exec("SET sql_mode = '{$originalSqlMode->{'@@sql_mode'}}'");

        return array(true, '');
    }
    catch(Exception $e)
    {
        $this->dao->rollback();

        if(isset($originalSqlMode) && $originalSqlMode) $this->dao->exec("SET sql_mode = '{$originalSqlMode->{'@@sql_mode'}}'");

        return array(false, $e->getMessage());
    }
}

/**
 * Get child param name.
 *
 * @param  int    $i
 * @access public
 * @return string
 */
public function getChildParamName($i)
{
    return 'childField' . $i;
}

/**
 * Set icon of workflow
 *
 * @param  int    $id
 * @access public
 * @return void
 */
public function setIcon($id)
{
    $this->dao->update(TABLE_WORKFLOW)->set('icon')->eq($this->post->icon)->where('id')->eq($id)->exec();

    return;
}

/**
 * Export workflow config to SQL.
 *
 * @param  array  $workflowConfig
 * @access public
 * @return string
 */
public function exportToSql($workflowConfig)
{
    $sqlStatements = array();

    foreach($workflowConfig as $config)
    {
        if(!is_array($config) || !isset($config['command'])) continue;

        $sql = $this->processConfigCommand($config);
        if($sql) $sqlStatements[] = $sql;
    }

    return implode("\n", $sqlStatements);
}

/**
 * Process individual config command and return SQL statement.
 *
 * @param  array        $config
 * @access private
 * @return string|false
 */
private function processConfigCommand($config)
{
    switch($config['command'])
    {
        case 'create_table':
        case 'create_child_table':
        case 'delete_column_sql':
        case 'modify_column_sql':
        case 'add_column_sql':
        case 'delete_table_field':
        case 'delete_field_layout':
            return $this->processSimpleSqlCommand($config);

        case 'insert_data':
        case 'insert_child_data':
            return $this->processInsertDataCommand($config);

        default:
            return false;
    }
}

/**
 * Process simple SQL commands that just need to return the SQL statement.
 *
 * @param  array        $config
 * @access private
 * @return string|false
 */
private function processSimpleSqlCommand($config)
{
    return isset($config['sql']) ? $config['sql'] : false;
}

/**
 * Process insert data commands and generate INSERT statements.
 *
 * @param  array        $config
 * @access private
 * @return string|false
 */
private function processInsertDataCommand($config)
{
    if(!isset($config['table']) || !isset($config['rows']) || empty($config['rows'])) return false;

    $tableName = constant($config['table']);
    $insertStatements = array();

    foreach($config['rows'] as $row) $insertStatements[] = $this->buildInsertStatement($tableName, $row);

    return implode("\n", $insertStatements);
}

/**
 * Build a single INSERT statement for given table and row data.
 *
 * @param  string  $tableName
 * @param  array   $row
 * @access private
 * @return string
 */
private function buildInsertStatement($tableName, $row)
{
    $fields = array();
    $values = array();

    foreach($row as $field => $value)
    {
        $fields[] = "`{$field}`";
        $values[] = $this->formatValue($value);
    }

    return "INSERT INTO {$tableName} (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ");";
}

/**
 * Format a value for SQL statement.
 *
 * @param  mixed   $value
 * @access private
 * @return string
 */
private function formatValue($value)
{
    if($value === null)   $value = 'NULL';
    if(is_string($value)) $value = "'" . addslashes($value) . "'";

    return $value;
}

/**
 * Export service.
 *
 * @param  int    $id
 * @param  object $workflow
 * @access public
 * @return void
 */
public function exportPlugin($id, $workflow)
{
    $exportName     = !empty($_POST['name']) ? $_POST['name'] : $this->getDefaultName($workflow->module);
    $workflowConfig = $this->export($id);
    $basicInfo      = array('info' => $this->getWorkflowExportInfo($exportName));
    $configs        = array_merge($basicInfo, $workflowConfig);

    $tempDir = $this->createTempDirectoryStructure($workflow->module);

    $sqlFile    = $tempDir . '/db/' . 'install.sql';
    $sqlContent = $this->exportToSql($workflowConfig);
    file_put_contents($sqlFile, $sqlContent);

    $this->copyAndModifyYamlFile($tempDir . '/doc', $workflow, $exportName);

    $this->copyHookFiles($tempDir . '/hook');

    $this->createAndOutputZip($tempDir, $sqlFile, $workflow->module);
}

/**
 * Create temp directory structure.
 *
 * @param  string  $module
 * @access private
 * @return string
 */
private function createTempDirectoryStructure($module)
{
    // 创建临时目录结构
    $tempDir = sys_get_temp_dir() . '/' . $module;
    unlink($tempDir);
    mkdir($tempDir, 0755, true);

    $dbDir   = $tempDir . '/db';
    $docDir  = $tempDir . '/doc';
    $hookDir = $tempDir . '/hook';

    mkdir($dbDir, 0755, true);
    mkdir($docDir, 0755, true);
    mkdir($hookDir, 0755, true);

    return $tempDir;
}

/**
 * Get all files in directory.
 *
 * @param  string  $dir
 * @access private
 * @return array
 */
private function getAllFiles($dir)
{
    $files = array();
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach($iterator as $file)
    {
        if($file->isFile()) $files[] = $file->getRealPath();
    }

    return $files;
}

/**
 * 递归删除目录
 *
 * @param  string $dir
 * @access private
 * @return void
 */
private function removeDirectory($dir)
{
    if(!is_dir($dir)) return;

    $files = array_diff(scandir($dir), array('.', '..'));
    foreach($files as $file)
    {
        $path = $dir . '/' . $file;
        if(is_dir($path))  $this->removeDirectory($path);
        if(!is_dir($path)) unlink($path);
    }

    rmdir($dir);
}

/**
 * 复制并修改 zh-cn.yaml 文件到 doc 目录
 *
 * @param  string  $docDir
 * @param  object  $workflow
 * @param  string  $exportName
 * @access private
 * @return void
 */
private function copyAndModifyYamlFile($docDir, $workflow, $exportName)
{
    $sourceYaml = $this->app->getAppRoot() . '/plugin/doc/zh-cn.yaml';
    if(file_exists($sourceYaml))
    {
        $targetYaml = $docDir . '/zh-cn.yaml';

        $yamlContent = file_get_contents($sourceYaml);

        $name   = !empty($_POST['name']) ? $_POST['name'] : $workflow->name;
        $author = !empty($_POST['account']) ? $_POST['account'] : $this->app->user->realname;
        $desc   = !empty($_POST['comment']) ? $_POST['comment'] : $workflow->name;

        $yamlContent = str_replace('{name}', $name, $yamlContent);
        $yamlContent = str_replace('{code}', $workflow->module, $yamlContent);
        $yamlContent = str_replace('{author}', $author, $yamlContent);
        $yamlContent = str_replace('{desc}', $desc, $yamlContent);
        $yamlContent = str_replace('{date}', helper::today(), $yamlContent);

        file_put_contents($targetYaml, $yamlContent);
    }
}

/**
 * 复制 hook 目录下的文件
 *
 * @param  string  $hookDir
 * @access private
 * @return void
 */
private function copyHookFiles($hookDir)
{
    $sourceHookDir = $this->app->getAppRoot() . '/plugin/hook';
    if(is_dir($sourceHookDir))
    {
        $hookFiles = glob($sourceHookDir . '/*.php');
        foreach($hookFiles as $hookFile)
        {
            $fileName       = basename($hookFile);
            $targetHookFile = $hookDir . '/' . $fileName;
            copy($hookFile, $targetHookFile);
        }
    }
}

/**
 * 创建ZIP文件并输出
 *
 * @param  string  $tempDir
 * @param  string  $exportName
 * @param  string  $sqlFile
 * @param  string  $workflowCode
 * @access private
 * @return void
 */
private function createAndOutputZip($tempDir, $sqlFile, $workflowCode)
{
    $this->app->loadClass('pclzip', true);

    $zipFile = tempnam(sys_get_temp_dir(), 'workflow_') . '.zip';

    $zip = new pclzip($zipFile);
    $result = $zip->create($tempDir, PCLZIP_OPT_REMOVE_PATH, dirname($tempDir));
    if($result != 0)
    {
        $this->removeDirectory($tempDir);
        $this->outputZipFile($zipFile, $workflowCode);
    }
    else
    {
        $this->outputConfigFile($sqlFile, $workflowCode, $tempDir);
    }
}

/**
 * 输出ZIP文件
 *
 * @param  string $zipFile
 * @param  string $exportName
 * @access private
 * @return void
 */
private function outputZipFile($zipFile, $exportName)
{
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $exportName . '.zip"');
    header('Content-Length: ' . filesize($zipFile));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');

    readfile($zipFile);
    unlink($zipFile);
    exit;
}

/**
 * 输出SQL文件
 *
 * @param  string $sqlFile
 * @param  string $workflowCode
 * @param  string $tempDir
 * @access private
 * @return void
 */
private function outputConfigFile($sqlFile, $workflowCode, $tempDir)
{
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $workflowCode . '.sql"');
    header('Content-Length: ' . filesize($sqlFile));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');

    readfile($sqlFile);

    $this->removeDirectory($tempDir);
    exit;
}
