<?php

namespace app\Manage\model;

use think\Model;

class ReplenishConfirmationModel extends Model
{
    protected $name = 'replenishment_confirmation';

    protected $resultSetType = 'collection';

    protected $type = [
        'create_time' => 'datetime'
    ];

    public function adminUser(): \think\model\relation\HasOne
    {
        return $this->hasOne('AccountModel', 'id', 'created_id');
    }

    public function product(): \think\model\relation\HasOne
    {
        return $this->hasOne('ProductModel', 'productSku', 'sku');
    }
}
