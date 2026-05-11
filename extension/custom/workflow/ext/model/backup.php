<?php
/**
 * 恢复数据库备份
 *
 * @param  string $backupFile
 * @access public
 * @return bool
 */
public function restore($backupFile)
{
    if(!file_exists($backupFile))
    {
        return false;
    }
    
    try
    {
        // 读取SQL文件内容
        $sqlContent = file_get_contents($backupFile);
        if(empty($sqlContent))
        {
            return false;
        }
        
        // 分割SQL语句
        $sqlStatements = $this->splitSQL($sqlContent);
        
        // 开始事务
        $this->dao->begin();
        
        // 执行每个SQL语句
        foreach($sqlStatements as $sql)
        {
            $sql = trim($sql);
            if(!empty($sql))
            {
                $result = $this->dao->exec($sql);
                if($result === false)
                {
                    $this->dao->rollback();
                    return false;
                }
            }
        }
        
        // 提交事务
        $this->dao->commit();
        
        // 记录恢复日志
        $this->logRestore($backupFile);
        
        return true;
    }
    catch(Exception $e)
    {
        if($this->dao->inTransaction())
        {
            $this->dao->rollback();
        }
        error_log("备份恢复失败: " . $e->getMessage());
        return false;
    }
}

/**
 * 分割SQL语句
 *
 * @param  string $sqlContent
 * @access private
 * @return array
 */
private function splitSQL($sqlContent)
{
    // 移除注释
    $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
    $sqlContent = preg_replace('/--.*$/m', '', $sqlContent);
    
    // 分割SQL语句（以分号结尾）
    $statements = array();
    $currentStatement = '';
    
    $lines = explode("\n", $sqlContent);
    foreach($lines as $line)
    {
        $line = trim($line);
        if(empty($line)) continue;
        
        $currentStatement .= $line . "\n";
        
        if(substr($line, -1) === ';')
        {
            $statements[] = trim($currentStatement);
            $currentStatement = '';
        }
    }
    
    // 添加最后一个语句（如果没有分号结尾）
    if(!empty(trim($currentStatement)))
    {
        $statements[] = trim($currentStatement);
    }
    
    return $statements;
}

/**
 * 记录恢复日志
 *
 * @param  string $backupFile
 * @access private
 * @return void
 */
private function logRestore($backupFile)
{
    $logData = array(
        'action' => 'restore',
        'backup_file' => basename($backupFile),
        'user' => $this->app->user->account,
        'ip' => $this->server->remote_addr,
        'timestamp' => date('Y-m-d H:i:s'),
        'user_agent' => $this->server->http_user_agent
    );
    
    // 写入日志文件
    $logFile = $this->app->getBasePath() . 'tmp/backup_restore.log';
    $logEntry = json_encode($logData) . "\n";
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * 获取备份文件信息
 *
 * @param  string $backupDir
 * @access public
 * @return array
 */
public function getBackupFiles($backupDir)
{
    $backupFiles = array();
    
    if(!is_dir($backupDir))
    {
        return $backupFiles;
    }
    
    $files = scandir($backupDir);
    foreach($files as $file)
    {
        if($file != '.' && $file != '..' && pathinfo($file, PATHINFO_EXTENSION) == 'sql')
        {
            $filePath = $backupDir . $file;
            $backupFiles[] = array(
                'name' => $file,
                'size' => filesize($filePath),
                'modified' => filemtime($filePath),
                'path' => $filePath
            );
        }
    }
    
    // 按修改时间排序，最新的在前面
    usort($backupFiles, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });
    
    return $backupFiles;
}

/**
 * 验证备份文件
 *
 * @param  string $backupFile
 * @access public
 * @return bool
 */
public function validateBackup($backupFile)
{
    if(!file_exists($backupFile))
    {
        return false;
    }
    
    // 检查文件大小
    $fileSize = filesize($backupFile);
    if($fileSize < 100) // 小于100字节的文件可能不是有效的SQL文件
    {
        return false;
    }
    
    // 检查文件内容
    $content = file_get_contents($backupFile, false, null, 0, 1000);
    if(strpos($content, 'CREATE TABLE') === false && strpos($content, 'INSERT INTO') === false)
    {
        return false;
    }
    
    return true;
}