<?php

$lang->pivot->costProduced = '员工费用产出汇总表';

$lang->pivotList->staff->lists[40] = '员工费用产出汇总表|pivot|costProduced';

$lang->pivot->search = array(
    'beginTime' => '开始时间',
    'endTime'   => '结束时间',
    'account'   => '用户',
    'crSystem'  => 'CR系统',
    'project'   => '项目',
    'product'   => '供应商',
    'cr'        => 'CR',
    'group'     => '组别',
    'status'    => '任务状态',
    'subStatus' => '子状态',
    'taskName'  => '任务名称',
    'query'     => '查询',
    'reset'     => '重置',
);

$lang->pivot->customFields = array(
    'username'       => '用户',
    'dept'           => '供应商',
    'unitPrice'      => '人员单价',
    'workDay'        => '考勤(天)',
    'workFees'       => '考勤费用',
    'cr'             => 'CR号',
    'system'         => '系统',
    'group'          => '组别',
    'task'           => '任务',
    'status'         => '状态',
    'subStatus'      => '子状态',
    'testCaseCreate' => '用例(创建)',
    'testCaseExec'   => '用例(执行)',
    'bug'            => '缺陷',
    'inputDay'       => '投入(天)',
    'inputHour'      => '投入(时)',
    'inputFees'      => '费用投入',
    'otherInputDay'  => '其它投入(天)',
    'otherInputHour' => '其它投入(时)',
);

$lang->pivot->daylist['lastMonth']    = '上月';
$lang->pivot->daylist['thisMonth']    = '本月';
$lang->pivot->daylist['lastYear']     = '上年';
$lang->pivot->daylist['thisYear']     = '本年';
$lang->pivot->daylist['lastQuarter']  = '上季度';
$lang->pivot->daylist['thisQuarter']  = '本季度';
$lang->pivot->daylist['lastHalfYear'] = '上半年';
$lang->pivot->daylist['thisHalfYear'] = '下半年';

$lang->pivot->subStatusList = array(
    ''             => '',
    'Not_Begin'    => '未开始',
    'Req_Analysis' => '需求分析',
    'Case_Design'  => '案例设计',
    'Test_Exec'    => '测试执行',
    'PASS'         => '通过',
    'FAILED'       => '不通过',
    'Cond_PASS'    => '有条件通过',
    'Paused'       => '已暂停',
    'Cancelled'    => '已取消',
    'Closed'       => '已关闭',
);
$lang->pivot->tips = new stdclass();
$lang->pivot->tips->costProduced = <<<EOT
<p>用户：系统成员的姓名和用户名</p>
<p>供应商：成员的所届部门</p>
<p>人员单价：后台设置的该成员人天的单价</p>
<p>考勤（天）：工作日且在公司考勤设置的签到和签退时间范围内的工时 + 加班工时</p>
<p>考勤费用：人员单价 X 考勤（天）</p>
<p>CR号：在起止范围内，该成员日志有填写的任务、用例、Bug 记录的CR号</p>
<p>系统：任务关联的系统名称</p>
<p>组别：任务对应的组别</p>
<p>任务：跟CR号匹配的任务</p>
<p>用例（创建）：该成员在起止日期时间内创建且跟CR号匹配的用例数量</p>
<p>用例（执行）：该成员在起止日期时间内执行过且跟CR号匹配的用例数量</p>
<p>缺陷：该用户在起止日期内创建且跟CR号匹配的Bug数量</p>
<p>投入（天）：在起止时间范围内，对应CR任务相关任务、用例、BUG 的日志消耗总和</p>
<p>费用投入：投入（天） X 人员单价</p>
<p>其他投入（天）= 该成员在起止时间范围内，填写的跟cr无关的日志之和 / 后台配置的每日工作时长</p>
<p>其他投入（h）= 该成员在起止时间范围内，填写的跟cr无关的日志之和</p>
EOT;
