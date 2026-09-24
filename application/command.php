<?php
// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006-2016 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: yunwuxin <448901948@qq.com>
// +----------------------------------------------------------------------

return [
    'app\Manage\command\ProductUpdate', // * * * * *
    'app\Manage\command\UserUpdate', //
    'app\Manage\command\ProductBarcodeUpdate', //
    'app\Manage\command\LeInventoryBatch', //
    'app\Manage\command\LcInventoryBatch', // 自动抓取良仓当日批次库存 * * * * *
    'app\Manage\command\WydInventoryBatch', //
    'app\Manage\command\EdaInventoryBatch', //
];
