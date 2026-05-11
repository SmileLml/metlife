<?php
/**
 * The model file of user module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Chunsheng Wang <chunsheng@cnezsoft.com>
 * @package     user
 * @version     $Id: model.php 5005 2013-07-03 08:39:11Z chencongzhi520@gmail.com $
 * @link        http://www.zentao.net
 */
?>
<?php
class metlifeCommon extends commonModel
{
    public function calcWorkDuration($start, $end)
    {
        $startTimestamp = strtotime($start);
        $endTimestamp   = strtotime($end);

        if ($endTimestamp <= $startTimestamp) return 0;

        $this->loadModel('attend');
        $this->loadModel('execution');
        // 上班时间
        $signInLimit = $this->config->attend->signInLimit ?? '09:00';
        // 下班时间
        $signOutLimit = $this->config->attend->signOutLimit ?? '18:00';

        // 单休1，双休2
        $weekendMode = $this->config->execution->weekend ?? 2;
        // 单休时生效，0周日，6周六
        $restDay     = $this->config->execution->restDay ?? 0;

        // 1. 获取法定假日和补班日
        $holidayList  = $this->loadModel('holiday')->getHolidays($start, $end);
        $workDaysList = $this->loadModel('holiday')->getWorkingDays($start, $end);

        // 2. 计算时间范围内的所有周末
        $allRestDays = $holidayList;
        $tempTime = strtotime(date('Y-m-d', $startTimestamp));
        while($tempTime <= $endTimestamp)
        {
            $day       = date('Y-m-d', $tempTime);
            $dayOfWeek = date('w', $tempTime);

            if($weekendMode == 2 && ($dayOfWeek == 0 || $dayOfWeek == 6)) $allRestDays[] = $day;
            if($weekendMode == 1 && $dayOfWeek == $restDay) $allRestDays[] = $day;

            $tempTime = strtotime('+1 day', $tempTime);
        }

        // 3. 从所有休息日中排除补班日，得到最终的实际休息日
        $realRestDays = array_diff(array_unique($allRestDays), $workDaysList);

        $totalDuration = 0;
        $current = $startTimestamp;

        while ($current < $endTimestamp)
        {
            $day = date('Y-m-d', $current);

            // 如果当天是实际休息日，则跳过
            if (in_array($day, $realRestDays))
            {
                $current = strtotime($day . ' +1 day');
                continue;
            }

            $dayStartTimestamp = strtotime($day . ' ' . $signInLimit);
            $dayEndTimestamp   = strtotime($day . ' ' . $signOutLimit);

            $effectiveStart = max($current, $dayStartTimestamp);
            $effectiveEnd   = min($endTimestamp, $dayEndTimestamp);

            if ($effectiveEnd > $effectiveStart)
            {
                $totalDuration += ($effectiveEnd - $effectiveStart);
            }

            // 移动到第二天的开始
            $current = strtotime($day . ' +1 day');
        }

        return round($totalDuration / 3600, 2);
    }
}
