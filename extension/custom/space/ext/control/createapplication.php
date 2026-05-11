<?php

class mySpace extends space
{
    /**
     * 创建一个应用。
     * Create a application.
     *
     * @param  int    $appID
     * @access public
     * @return void
     */
    public function createApplication($appID = 0)
    {
        $this->app->loadLang('azure');

        parent::createApplication($appID);
    }
}
