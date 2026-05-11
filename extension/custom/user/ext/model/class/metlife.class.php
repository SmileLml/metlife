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
class metlifeUser extends userModel
{
    public function getSupplierPairs($params = 'nodeleted', $append = '')
    {
        $suppliers = $this->dao->select('id,name')->from($this->config->db->prefix . 'flow_supplier')
            ->where('1=1')
            ->beginIF(strpos($params, 'nodeleted') !== false)->andWhere('deleted')->eq(0)->fi()
            ->beginIF(strpos($params, 'enabled') !== false)->andWhere('deleted')->eq(0)->fi()
            ->beginIF(strpos($params, 'enabled') !== false)->andWhere('status')->eq('enabled')->fi()
            ->orderBy('id_asc')
            ->fetchPairs('id', 'name');

        if(!empty($append))
        {
            $suppliersAppend = $this->dao->select('id,name')->from($this->config->db->prefix . 'flow_supplier')
                ->where('1=1')
                ->andWhere('id')->in($append)
                ->orderBy('id_asc')
                ->fetchPairs('id', 'name');
    
            foreach ($suppliersAppend as $id => $name) $suppliers[$id] = $name;
        }

        $suppliers = array('' => '') + $suppliers;
        return $suppliers;
    }

    public function getBySupplierList()
    {
        $suppliers = $this->dao->select('id,name')->from($this->config->db->prefix . 'flow_supplier')
            ->where('deleted')->eq(0)
            ->andWhere('status')->eq('enabled')
            ->orderBy('id_asc')
            ->fetchPairs('id', 'name');
        $suppliers = array('0' => '请选择') + $suppliers;
        return $suppliers; 
    }
}
