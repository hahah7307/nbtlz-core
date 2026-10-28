<?php
namespace app\Manage\controller;

use app\Manage\model\AccountModel;
use app\Manage\model\ProductModel;
use app\Manage\model\UserModel;
use app\Manage\model\WarehouseInventoryReviewModel;
use app\Manage\model\WarehouseModel;
use app\Manage\validate\WarehouseValidate;
use http\Client\Curl\User;
use PHPExcel;
use PHPExcel_IOFactory;
use think\db\exception\BindParamException;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\DbException;
use think\exception\PDOException;
use think\Session;
use think\Config;

class WarehouseController extends BaseController
{
    /**
     * @throws DbException
     */
    public function index(): \think\response\View
    {
        $where = [];
        $keyword = $this->request->get('keyword', '', 'htmlspecialchars');
        $this->assign('keyword', $keyword);
        if ($keyword) {
            $where['username|nickname|phone|email'] = ['like', '%' . $keyword . '%'];
        }

        // 仓库列表
        $storage = new WarehouseModel();
        $list = $storage->where($where)->order('id asc')->paginate(Config::get('PAGE_NUM'));
        $this->assign('list', $list);

        Session::set(Config::get('BACK_URL'), $this->request->url(), 'manage');
        return view();
    }

    // 添加
    public function add()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $post['state'] = WarehouseModel::STATE_ACTIVE;
            $dataValidate = new WarehouseValidate();
            if ($dataValidate->scene('add')->check($post)) {
                $model = new WarehouseModel();
                if ($model->allowField(true)->save($post)) {
                    echo json_encode(['code' => 1, 'msg' => '添加成功']);
                } else {
                    echo json_encode(['code' => 0, 'msg' => '添加失败，请重试']);
                }
            } else {
                echo json_encode(['code' => 0, 'msg' => $dataValidate->getError()]);
            }
            exit;
        } else {

            return view();
        }
    }

    // 编辑

    /**
     * @throws DbException
     */
    public function edit($id)
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $dataValidate = new WarehouseValidate();
            if ($dataValidate->scene('edit')->check($post)) {
                $model = new WarehouseModel();
                if ($model->allowField(true)->save($post, ['id' => $id])) {
                    echo json_encode(['code' => 1, 'msg' => '修改成功']);
                } else {
                    echo json_encode(['code' => 0, 'msg' => '修改失败，请重试']);
                }
            } else {
                echo json_encode(['code' => 0, 'msg' => $dataValidate->getError()]);
            }
            exit;
        } else {
            $info = WarehouseModel::get(['id' => $id,]);
            $this->assign('info', $info);

            return view();
        }
    }

    // 删除

    /**
     * @throws DbException
     */
    public function delete()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $block = WarehouseModel::get($post['id']);
            if ($block->delete()) {
                echo json_encode(['code' => 1, 'msg' => '操作成功']);
            } else {
                echo json_encode(['code' => 0, 'msg' => '操作失败，请重试']);
            }
            exit;
        } else {
            echo json_encode(['code' => 0, 'msg' => '异常操作']);
            exit;
        }
    }

    // 状态切换

    /**
     * @throws DbException
     */
    public function status()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $user = WarehouseModel::get($post['id']);
            $user['state'] = $user['state'] == WarehouseModel::STATE_ACTIVE ? 0 : WarehouseModel::STATE_ACTIVE;
            $user->save();
            echo json_encode(['code' => 1, 'msg' => '操作成功']);
        } else {
            echo json_encode(['code' => 0, 'msg' => '异常操作']);
        }
        exit;
    }

    /**
     * @throws PDOException
     * @throws DbException
     * @throws BindParamException
     */
    public function store(): \think\response\View
    {
        if (Session::get(Config::get('USER_LOGIN_FLAG')) == 1) {
            $where = '';
        } else {
            $user = AccountModel::get(Session::get(Config::get('USER_LOGIN_FLAG')));
            $model = new UserModel();
            $ecang_user = $model->where(['user_name' => $user['nickname']])->find();
            $where = "AND b.productSku IN(SELECT productSku FROM nbtlz_ecang_product WHERE saleStatus != 18 AND saleStatus != 19 AND (FIND_IN_SET(". $ecang_user['user_id'] .", sellerId) > 0 OR personSellerId = " . $ecang_user['user_id'] . "))";
        }

        $sale_day = $this->request->get('sale_day', date('Y-m-d'), 'htmlspecialchars');
        $this->assign('sale_day', $sale_day);
        $sale_day_num = date('Ymd', strtotime($sale_day));

        $model = new ProductModel();
        $storeList = $model->query('
SELECT
	`name`,
	SUM( value ) value
FROM
	(
	SELECT
	CASE
		WHEN
			inventoryAge >= 0 
			AND inventoryAge < 30 THEN 30 WHEN inventoryAge >= 30 
				AND inventoryAge < 60 THEN 60 WHEN inventoryAge >= 60 
					AND inventoryAge < 90 THEN 90 WHEN inventoryAge >= 90 
						AND inventoryAge < 120 THEN 120 WHEN inventoryAge >= 120 
							AND inventoryAge < 150 THEN 150 WHEN inventoryAge >= 150 
								AND inventoryAge < 180 THEN 180 WHEN inventoryAge >= 180 
									AND inventoryAge < 210 THEN 210 WHEN inventoryAge >= 210 
										AND inventoryAge < 240 THEN 240 WHEN inventoryAge >= 240 
											AND inventoryAge < 270 THEN 270 WHEN inventoryAge >= 270 
												AND inventoryAge < 300 THEN 300 WHEN inventoryAge >= 300 
													AND inventoryAge < 330 THEN 330 WHEN inventoryAge >= 330 
														AND inventoryAge < 360 THEN 360 WHEN inventoryAge >= 360 
															AND inventoryAge < 450 THEN 450 WHEN inventoryAge >= 450 
																AND inventoryAge < 540 THEN 540 WHEN inventoryAge >= 540 
																	AND inventoryAge < 630 THEN 630 WHEN inventoryAge >= 630 
																		AND inventoryAge < 720 THEN
																			720 ELSE 750 
																			END AS name,
	SUM( goodsNum ) AS value
FROM
	nbtlz_le_inventory_batch a
	LEFT JOIN nbtlz_ecang_product b ON a.sku = b.productSku 
WHERE
	created_date = ' . $sale_day_num . '  
	AND b.saleStatus != 18
	AND b.saleStatus != 19
	' . $where . '
GROUP BY name UNION ALL
SELECT
CASE
	WHEN
		stock_age >= 0 
		AND stock_age < 30 THEN 30 WHEN stock_age >= 30 
			AND stock_age < 60 THEN 60 WHEN stock_age >= 60 
				AND stock_age < 90 THEN 90 WHEN stock_age >= 90 
					AND stock_age < 120 THEN 120 WHEN stock_age >= 120 
						AND stock_age < 150 THEN 150 WHEN stock_age >= 150 
							AND stock_age < 180 THEN 180 WHEN stock_age >= 180 
								AND stock_age < 210 THEN 210 WHEN stock_age >= 210 
									AND stock_age < 240 THEN 240 WHEN stock_age >= 240 
										AND stock_age < 270 THEN 270 WHEN stock_age >= 270 
											AND stock_age < 300 THEN 300 WHEN stock_age >= 300 
												AND stock_age < 330 THEN 330 WHEN stock_age >= 330 
													AND stock_age < 360 THEN 360 WHEN stock_age >= 360 
														AND stock_age < 450 THEN 450 WHEN stock_age >= 450 
															AND stock_age < 540 THEN 540 WHEN stock_age >= 540 
																AND stock_age < 630 THEN 630 WHEN stock_age >= 630 
																	AND stock_age < 720 THEN
																		720 ELSE 750 
																		END AS name,
			SUM( sellable_quantity ) AS value
		FROM
			nbtlz_lc_inventory_batch a
	LEFT JOIN nbtlz_ecang_product b ON a.product_sku = b.productSku 
WHERE
    created_date = ' . $sale_day_num . '  
	AND b.saleStatus != 18
	AND b.saleStatus != 19
	' . $where . '
		GROUP BY
		name  UNION ALL
SELECT
CASE
	WHEN
		storageAge >= 0 
		AND storageAge < 30 THEN 30 WHEN storageAge >= 30 
			AND storageAge < 60 THEN 60 WHEN storageAge >= 60 
				AND storageAge < 90 THEN 90 WHEN storageAge >= 90 
					AND storageAge < 120 THEN 120 WHEN storageAge >= 120 
						AND storageAge < 150 THEN 150 WHEN storageAge >= 150 
							AND storageAge < 180 THEN 180 WHEN storageAge >= 180 
								AND storageAge < 210 THEN 210 WHEN storageAge >= 210 
									AND storageAge < 240 THEN 240 WHEN storageAge >= 240 
										AND storageAge < 270 THEN 270 WHEN storageAge >= 270 
											AND storageAge < 300 THEN 300 WHEN storageAge >= 300 
												AND storageAge < 330 THEN 330 WHEN storageAge >= 330 
													AND storageAge < 360 THEN 360 WHEN storageAge >= 360 
														AND storageAge < 450 THEN 450 WHEN storageAge >= 450 
															AND storageAge < 540 THEN 540 WHEN storageAge >= 540 
																AND storageAge < 630 THEN 630 WHEN storageAge >= 630 
																	AND storageAge < 720 THEN
																		720 ELSE 750 
																		END AS name,
			SUM( inventoryAvailableNum ) AS value
		FROM
			nbtlz_wyd_inventory_batch a
	LEFT JOIN nbtlz_ecang_product b ON a.masterSku = b.productSku 
WHERE
    created_date = ' . $sale_day_num . '
	AND b.saleStatus != 18
	AND b.saleStatus != 19
	' . $where . '
		GROUP BY
		name UNION ALL
SELECT
CASE
	WHEN
		stockAge >= 0 
		AND stockAge < 30 THEN 30 WHEN stockAge >= 30 
			AND stockAge < 60 THEN 60 WHEN stockAge >= 60 
				AND stockAge < 90 THEN 90 WHEN stockAge >= 90 
					AND stockAge < 120 THEN 120 WHEN stockAge >= 120 
						AND stockAge < 150 THEN 150 WHEN stockAge >= 150 
							AND stockAge < 180 THEN 180 WHEN stockAge >= 180 
								AND stockAge < 210 THEN 210 WHEN stockAge >= 210 
									AND stockAge < 240 THEN 240 WHEN stockAge >= 240 
										AND stockAge < 270 THEN 270 WHEN stockAge >= 270 
											AND stockAge < 300 THEN 300 WHEN stockAge >= 300 
												AND stockAge < 330 THEN 330 WHEN stockAge >= 330 
													AND stockAge < 360 THEN 360 WHEN stockAge >= 360 
														AND stockAge < 450 THEN 450 WHEN stockAge >= 450 
															AND stockAge < 540 THEN 540 WHEN stockAge >= 540 
																AND stockAge < 630 THEN 630 WHEN stockAge >= 630 
																	AND stockAge < 720 THEN
																		720 ELSE 750 
																		END AS name,
			SUM( totalStock ) AS value
		FROM
			nbtlz_eda_inventory_batch a
	LEFT JOIN nbtlz_ecang_product b ON a.skuCode = b.productSku 
		WHERE
			created_date = ' . $sale_day_num . '
	AND b.saleStatus != 18
	AND b.saleStatus != 19
	' . $where . '
		GROUP BY
		name
		) a 
	GROUP BY
		`name` 
ORDER BY
	`name`;
        ');
        $this->assign('storeList', json_encode($storeList));

        $storeData[] = [
            'date',
            $sale_day
        ];
        foreach ($storeList as $key => $item) {
            $storeData[] = [
                $item['name'],
                $item['value']
            ];
        }
        $this->assign('storeData', json_encode($storeData));

        $reviewData = [
            'user_id'       =>  Session::get(Config::get('USER_LOGIN_FLAG')),
            'review_url'    =>  $this->request->url(),
            'review_type'   =>  "INDEX",
            'created_date'  =>  date('Ymd'),
            'created_time'  =>  date('Y-m-d H:i:s')
        ];
        $reviewModel = new WarehouseInventoryReviewModel();
        $reviewModel->insert($reviewData);

        Session::set(Config::get('BACK_URL'), $this->request->url(), 'manage');
        return view();
    }

    /**
     * @throws DataNotFoundException
     * @throws BindParamException
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws PDOException
     * @throws \PHPExcel_Exception
     */
    public function export($sale_day)
    {
        if (Session::get(Config::get('USER_LOGIN_FLAG')) == 1) {
            $where = '';
        } else {
            $user = AccountModel::get(Session::get(Config::get('USER_LOGIN_FLAG')));
            $model = new UserModel();
            $ecang_user = $model->where(['user_name' => $user['nickname']])->find();
            $where = "AND p.productSku IN(SELECT productSku FROM nbtlz_ecang_product WHERE saleStatus != 18 AND saleStatus != 19 AND (FIND_IN_SET(". $ecang_user['user_id'] .", sellerId) > 0 OR personSellerId = " . $ecang_user['user_id'] . "))";
        }

        $this->assign('sale_day', $sale_day);
        $sale_day_num = date('Ymd', strtotime($sale_day));

        $model = new ProductModel();
        $list = $model->query('
SELECT
	t.sku,
	p.productTitle,
	t.num,
	t.age,
CASE
		
		WHEN t.age < 30 THEN
		"0-30"
		WHEN t.age < 60 THEN
		"30-60" 
		WHEN t.age < 90 THEN
		"60-90" 
		WHEN t.age < 120 THEN
		"90-120" 
		WHEN t.age < 150 THEN
		"120-150" 
		WHEN t.age < 180 THEN
		"150-180" 
		WHEN t.age < 210 THEN
		"180-210" 
		WHEN t.age < 240 THEN
		"210-240" 
		WHEN t.age < 270 THEN
		"240-270" 
		WHEN t.age < 300 THEN
		"270-300" 
		WHEN t.age < 330 THEN
		"300-330" 
		WHEN t.age < 360 THEN
		"330-360" 
		WHEN t.age < 450 THEN
		"360-450" 
		WHEN t.age < 540 THEN
		"450-540" 
		WHEN t.age < 720 THEN
		"540-720" ELSE ">720" 
	END AS age_other,
	t.warehouse,
	ROUND(
		IFNULL( r.VALUE, 0 ) * p.productLength * p.productWidth * p.productHeight / 1000000 * t.num * 30 * 1.2,
		6 
	) AS 
VALUE
	,
	u.user_name 
FROM
	(
	SELECT
		sku,
		warehouse,
		age,
		SUM( num ) num 
	FROM
		(
		SELECT
			sku,
			warehouseCode AS warehouse,
			inventoryAge AS age,
			SUM( goodsNum ) AS num 
		FROM
			nbtlz_le_inventory_batch 
		WHERE
			created_date = ' . $sale_day_num . ' 
			AND inventoryAge > 0 
		GROUP BY
			sku,
			warehouseCode,
			inventoryAge UNION ALL
		SELECT
			product_sku,
			warehouse_code,
			stock_age,
			SUM( sellable_quantity ) 
		FROM
			nbtlz_lc_inventory_batch 
		WHERE
			created_date = ' . $sale_day_num . ' 
			AND stock_age > 0 
		GROUP BY
			product_sku,
			warehouse_code,
			stock_age UNION ALL
		SELECT
			masterSku,
			warehouseCode,
			storageAge,
			SUM( inventoryAvailableNum ) 
		FROM
			nbtlz_wyd_inventory_batch 
		WHERE
			created_date = ' . $sale_day_num . ' 
			AND storageAge > 0 
		GROUP BY
			masterSku,
			warehouseCode,
			storageAge UNION ALL
		SELECT
			skuCode,
			warehouseCode,
			stockAge,
			SUM( totalStock ) 
		FROM
			nbtlz_eda_inventory_batch 
		WHERE
			created_date = ' . $sale_day_num .  ' 
			AND stockAge > 0 
		GROUP BY
			skuCode,
			warehouseCode,
			stockAge 
		) x 
	GROUP BY
		sku,
		warehouse,
		age 
	) t
	JOIN nbtlz_ecang_product p ON t.sku = p.productSku
	LEFT JOIN nbtlz_ecang_user u ON p.personSellerId = u.user_id
	LEFT JOIN nbtlz_storage_warehouse_rent r ON t.warehouse = r.warehouse_code 
	AND t.age > r.age_from 
	AND t.age <= r.age_to 
WHERE
	p.saleStatus NOT IN ( 18, 19 ) ' .
	$where. '
ORDER BY
	u.user_name DESC,
	t.sku ASC,
	t.age DESC;        
        ');

        // phpexcel
        require_once './static/classes/PHPExcel/Classes/PHPExcel.php';

        // Create new PHPExcel object
        $objPHPExcel = new PHPExcel();

        // create new sheet
        $objPHPExcel->createSheet();

        // Set name sheet
        $objPHPExcel->setActiveSheetIndex(0)->setTitle($sale_day_num . '库存库龄数据');

        // Add some data
        $objPHPExcel->setActiveSheetIndex(0)
            ->setCellValue('A1', 'SKU')
            ->setCellValue('B1', '品名')
            ->setCellValue('C1', '数量')
            ->setCellValue('D1', '库龄')
            ->setCellValue('E1', '库龄段')
            ->setCellValue('F1', '仓点')
            ->setCellValue('G1', '月仓储预估')
            ->setCellValue('H1', '主销售运营')
        ;

        $storeItemIndex = 1;
        foreach ($list as $storeItem) {
            $storeItemIndex ++;
            $objPHPExcel->setActiveSheetIndex(0)
                ->setCellValue('A' . $storeItemIndex, $storeItem['sku'])
                ->setCellValue('B' . $storeItemIndex, $storeItem['productTitle'])
                ->setCellValue('C' . $storeItemIndex, $storeItem['num'])
                ->setCellValue('D' . $storeItemIndex, $storeItem['age'])
                ->setCellValue('E' . $storeItemIndex, $storeItem['age_other'])
                ->setCellValue('F' . $storeItemIndex, $storeItem['warehouse'])
                ->setCellValue('G' . $storeItemIndex, $storeItem['VALUE'])
                ->setCellValue('H' . $storeItemIndex, $storeItem['user_name'])
            ;
        }

        // Redirect output to a client’s web browser (Excel5)
        header('Content-Type: application/vnd.ms-excel');
        $filename = date("YmdHis") . time() . mt_rand(100000, 999999);
        ob_end_clean();
        header('Content-Disposition:attachment;filename="'.$filename.'.xls"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
        $objWriter->save('php://output');
    }

    /**
     * @throws PDOException
     * @throws BindParamException
     * @throws DbException
     */
    public function inventory($date, $num = 30): \think\response\View
    {
        if (Session::get(Config::get('USER_LOGIN_FLAG')) == 1) {
            $where = '';
        } else {
            $user = AccountModel::get(Session::get(Config::get('USER_LOGIN_FLAG')));
            $model = new UserModel();
            $ecang_user = $model->where(['user_name' => $user['nickname']])->find();
            $where = "WHERE
    b.productSku IN(SELECT productSku FROM nbtlz_ecang_product WHERE saleStatus != 18 AND saleStatus != 19 AND (FIND_IN_SET(". $ecang_user['user_id'] .", sellerId) > 0 OR personSellerId = " . $ecang_user['user_id'] . "))";
        }

        $seller = empty(input('seller')) ? '' : 'AND c.user_name = "' . input('seller') . '"';
        if ($seller) {
            $this->assign('seller', input('seller'));
        }

        if ($num > 360) {
            $numStart = $num - 90;
        } else {
            $numStart = $num - 30;
        }
        $this->assign('numStart', $numStart);
        $this->assign('num', $num);

        $date = date('Ymd', strtotime($date));
        $this->assign('date', $date);

        $model = new ProductModel();
        $list = $model->query('
SELECT
	SUM( num ) num,
	sku,
	warehouse,
	user_name,
	b.productImages,
	b.productTitle 
FROM
	(
		(
		SELECT
			a.sku sku,
			SUM( a.goodsNum ) num,
			inventoryAge age,
			warehouseCode warehouse,
			c.user_name,
			b.productTitle,
			a.created_date 
		FROM
			nbtlz_le_inventory_batch a
			LEFT JOIN nbtlz_ecang_product b ON a.sku = b.productSku
			LEFT JOIN nbtlz_ecang_user c ON b.personSellerId = c.user_id
		WHERE
			a.inventoryAge >= ' . $numStart . ' 
			AND a.inventoryAge < ' . $num . '  
			AND a.created_date = ' . $date . ' 
			AND b.saleStatus != 18 
			AND b.saleStatus != 19 
		GROUP BY
			sku,
			inventoryAge,
			warehouseCode,
			user_name,
			productTitle,
			created_date 
		ORDER BY
			user_name DESC 
		) UNION ALL
		(
		SELECT
			a.product_sku sku,
			SUM( sellable_quantity ) num,
			stock_age age,
			a.warehouse_code warehouse,
			c.user_name,
			b.productTitle,
			a.created_date 
		FROM
			nbtlz_lc_inventory_batch a
			LEFT JOIN nbtlz_ecang_product b ON a.product_sku = b.productSku
			LEFT JOIN nbtlz_ecang_user c ON b.personSellerId = c.user_id
		WHERE
			a.stock_age >= ' . $numStart . '  
			AND a.stock_age < ' . $num . '  
			AND a.created_date = ' . $date . ' 
			AND b.saleStatus != 18 
			AND b.saleStatus != 19 
		GROUP BY
			sku,
			stock_age,
			a.warehouse_code,
			user_name,
			b.productTitle,
			created_date 
		ORDER BY
			user_name DESC 
		) UNION ALL
		(
		SELECT
			a.masterSku sku,
			SUM( a.inventoryAvailableNum ) num,
			storageAge age,
			warehouseCode warehouse,
			c.user_name,
			b.productTitle,
			a.created_date 
		FROM
			nbtlz_wyd_inventory_batch a
			LEFT JOIN nbtlz_ecang_product b ON a.masterSku = b.productSku
			LEFT JOIN nbtlz_ecang_user c ON b.personSellerId = c.user_id
		WHERE
			a.storageAge >= ' . $numStart . '  
			AND a.storageAge < ' . $num . '  
			AND a.created_date = ' . $date . ' 
			AND b.saleStatus != 18 
			AND b.saleStatus != 19 
		GROUP BY
			sku,
			storageAge,
			warehouseCode,
			user_name,
			productTitle,
			created_date 
		ORDER BY
			user_name DESC 
		) 
	) a
	LEFT JOIN nbtlz_ecang_product b ON a.sku = b.productSku 
' . $where . '
GROUP BY
	sku,
	warehouse,
	user_name,
	productImages,
	productTitle 
ORDER BY
	num DESC;
        ');
        $this->assign('list', $list);

        $reviewData = [
            'user_id'       =>  Session::get(Config::get('USER_LOGIN_FLAG')),
            'review_url'    =>  $this->request->url(),
            'review_type'   =>  "DETAIL",
            'created_date'  =>  date('Ymd'),
            'created_time'  =>  date('Y-m-d H:i:s')
        ];
        $reviewModel = new WarehouseInventoryReviewModel();
        $reviewModel->insert($reviewData);

        return view();
    }

    /**
     * @throws PDOException
     * @throws BindParamException
     */
    public function reviewed(): \think\response\View
    {
        $sale_day = $this->request->get('sale_day', date('Y-m-d'), 'htmlspecialchars');
        $this->assign('sale_day', $sale_day);
        $sale_day_num = date('Ymd', strtotime($sale_day));

        $model = new ProductModel();
        $list = $model->query('
SELECT
	MAX( a.created_time ) created_time,
	b.nickname,
	a.created_date 
FROM
	nbtlz_warehouse_inventory_review a
	LEFT JOIN nbtlz_admin_user b ON a.user_id = b.id 
WHERE
	a.created_date = ' . $sale_day_num . ' 
GROUP BY
	nickname,
	created_date
        ');
        $this->assign('list', $list);

        return view();
    }
}
