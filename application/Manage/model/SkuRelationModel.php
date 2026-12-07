<?php

namespace app\Manage\model;

use think\db\exception\BindParamException;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;
use think\exception\PDOException;
use think\Model;

class SkuRelationModel extends Model
{
    protected $name = 'sku_relation';

    protected $resultSetType = 'collection';

    protected $insert = ['created_time', 'updated_time'];

    protected $update = ['updated_time'];

    protected function setCreatedTimeAttr()
    {
        return date('Y-m-d H:i:s');
    }

    protected function setUpdatedTimeAttr()
    {
        return date('Y-m-d H:i:s');
    }

    public function adminUser(): \think\model\relation\HasOne
    {
        return $this->hasOne('AccountModel', 'id', 'seller_id');
    }

    public function user(): \think\model\relation\HasOne
    {
        return $this->hasOne('UserAccountModel', 'id', 'user_account');
    }

    /**
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws DataNotFoundException
     */
    static public function getWarehouseSkuLabelBySSCode($ssCode, $wsgCode): string
    {
        $skuRelationItemModel = new SkuRelationItemModel();
        $warehouseSku = $skuRelationItemModel->where(['ss_code' => $ssCode, 'wsg_code' => $wsgCode])->select();
        $list = [];
        foreach ($warehouseSku as $value) {
            $list[] = $value['warehouse_sku'] . ' * ' . intval($value['qty']) . " (" . $value['percent'] . ")";
        }

        return implode(', ', $list);
    }

    /**
     * @throws PDOException
     * @throws BindParamException
     */
    static public function userWarehouseSku($user_id): array
    {
        $userModel = new AccountModel();
        $user = $userModel->find($user_id);

        $warehouseSkuList = self::query('
    SELECT DISTINCT
	b.warehouse_sku
FROM
	nbtlz_sku_relation a
	LEFT JOIN nbtlz_sku_relation_item b ON a.ss_code = b.ss_code AND a.wsg_code = b.wsg_code
	LEFT JOIN nbtlz_admin_user c ON a.seller_id = c.id
WHERE
	a.`status` = 1
	AND a.seller_id = ' . $user_id . ';
        ');

        return array_column($warehouseSkuList, 'warehouse_sku');
    }

    /**
     * @throws PDOException
     * @throws BindParamException
     */
    static public function getUserByWarehouseSku($warehouse_sku): array
    {
        $userIdList = self::query('
SELECT DISTINCT
	c.id 
FROM
	nbtlz_sku_relation a
	LEFT JOIN nbtlz_sku_relation_item b ON a.ss_code = b.ss_code 
	AND a.wsg_code = b.wsg_code
	LEFT JOIN nbtlz_admin_user c ON a.seller_id = c.id 
WHERE
	a.`status` = 1 
	AND b.warehouse_sku = "' . $warehouse_sku . '";
        ');

        return array_column($userIdList, 'id');
    }
}
