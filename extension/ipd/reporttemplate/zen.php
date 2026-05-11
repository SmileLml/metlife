<?php
/**
 * The zen file of reporttemplate module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Yidong Wang <wangyidong@easysoft.ltd>
 * @package     reporttemplate
 * @link        https://www.zentao.net
 */
class reporttemplateZen extends reporttemplate
{
    /*
     * 构建block内容
     * Build block content.
     * @param  string $module
     * @access public
     * @return object
     */
    public function buildBlockContent($module)
    {
        $this->loadModel($module);

        $blockContent = fixer::input('post')->remove('templateID')->get();
        foreach($blockContent as $field => $value)
        {
            if(is_object($value)) $value = (array)$value;
            if(is_array($value))  $value = array_filter($value);
            if(empty($value))
            {
                unset($blockContent->$field);
                continue;
            }

            if((in_array($field, $this->config->reporttemplate->measuremenuConditions[$module]['datepicker']) || $field == 'date') && is_array($value))
            {
                $dateLimit = $value;
                if(empty($dateLimit['begin']) && !empty($dateLimit['end'])) dao::$errors["{$field}[begin]"] = sprintf($this->lang->error->notempty, $this->lang->reporttemplate->beginDate);
                if(!empty($dateLimit['begin']) && empty($dateLimit['end'])) dao::$errors["{$field}[end]"]   = sprintf($this->lang->error->notempty, $this->lang->reporttemplate->endDate);

                if(!empty($dateLimit['begin']) && !empty($dateLimit['end']) && $dateLimit['begin'] > $dateLimit['end']) dao::$errors["{$field}[begin]"] = $this->lang->reporttemplate->error->beginMoreThanEnd;
                $blockContent->{$field}['begin'] .= ' 00:00:00';
                $blockContent->{$field}['end']   .= ' 23:59:59';
            }
        }

        return $blockContent;
    }

    /**
     * 显示报告中的zentao图表。
     * Display zentao chart.
     * @param  object $block
     * @access public
     * @return void
     */
    public function displayZentaoChart($block)
    {
        $this->loadModel('doc');

        $content = json_decode($block->content, true);
        list($module, $type, $chartKey) = explode('_', $block->type);

        $this->view->title     = $this->lang->reporttemplate->chartList[$module][$type][$chartKey];
        $this->view->searchTab = zget($content, 'searchTab', '');

        if(strpos($block->type, '_gantt') !== false && !empty($content['project']))
        {
            $project = $this->loadModel('project')->fetchByID((int)$content['project']);
            $this->view->ganttData   = (array)zget($content, 'ganttOptions', array());
            $this->view->ganttFields = (array)zget($content, 'ganttFields', array());
            $this->view->showFields  = zget($content, 'showFields', '');
            $this->view->canUseGantt = in_array($project->model, array('waterfall', 'waterfallplus', 'ipd'));
        }
        else
        {
            if(!isset($content['chart']))
            {
                $content['chart'] = $this->reporttemplate->getChartOptions($module, $block->type, $content['project'], $content);
                $this->dao->update(TABLE_DOCBLOCK)->set('content')->eq(json_encode($content))->where('id')->eq($block->id)->exec();
            }

            $name = '';
            if($module == 'execution')
            {
                $project = $this->loadModel('project')->fetchByID($content['project']);
                $name    = in_array($project->model, array('waterfall', 'waterfallplus', 'ipd')) ? $this->lang->stage->common : $this->lang->project->reportSettings->execution;
                $this->view->title = str_replace($this->lang->execution->common, $name, $this->view->title);
            }
            $content['chart']['tips'] = $this->reporttemplate->getChartTips($module, $chartKey, $name);

            $this->view->chart = $content['chart'];
        }

        $this->view->module  = $module;
        $this->view->type    = $block->type;
        $this->view->blockID = $block->id;
        $this->view->users   = $this->loadModel('user')->getPairs('noletter|pofirst');
    }
}
