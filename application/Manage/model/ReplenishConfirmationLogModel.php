<?php

namespace app\Manage\model;

use think\Model;

class ReplenishConfirmationLogModel extends Model
{
    protected $name = 'replenishment_confirmation_log';

    protected $resultSetType = 'collection';

    public function confirm(): \think\model\relation\HasOne
    {
        return $this->hasOne('ReplenishConfirmationModel', 'id', 'confirmation_id');
    }

    public function detail(): \think\model\relation\HasOne
    {
        return $this->hasOne('ReplenishConfirmationDetailModel', 'id', 'detail_id');
    }

    public function adminUser(): \think\model\relation\HasOne
    {
        return $this->hasOne('AccountModel', 'id', 'user_id');
    }
}
