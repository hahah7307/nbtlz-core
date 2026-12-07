<?php
namespace app\Manage\controller;

use app\Manage\model\AccountModel;
use app\Manage\model\ProductModel;
use app\Manage\model\ReplenishConfirmationDetailModel;
use app\Manage\model\ReplenishConfirmationLogModel;
use app\Manage\model\ReplenishConfirmationModel;
use app\Manage\model\ReplenishPlanDetailModel;
use app\Manage\model\ReplenishPlanModel;
use app\Manage\model\ReplenishPlanUserModel;
use app\Manage\model\SkuRelationModel;
use DateTime;
use think\Db;
use think\db\exception\BindParamException;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\Exception;
use think\exception\DbException;
use think\exception\PDOException;
use think\Session;
use think\Config;

class ReplenishConfirmationController extends BaseController
{
    /**
     * @throws DbException
     * @throws Exception
     */
    public function index(): \think\response\View
    {
        $where = [];
        $status = $this->request->get('status', 0, 'htmlspecialchars');
        $this->assign('status', $status);
        if ($status != '-1') {
            $where['status'] = $status;
        }

        $keyword = $this->request->get('keyword', '', 'htmlspecialchars');
        $this->assign('keyword', $keyword);
        if ($keyword) {
            $where['plan_title'] = ['like', '%' . $keyword . '%'];
        }

        if (Session::get(Config::get('USER_LOGIN_FLAG')) != 1 && !in_array('Replenish', AccountModel::account_role())) {
            $where['sku'] = ['in', SkuRelationModel::userWarehouseSku(Session::get(Config::get('USER_LOGIN_FLAG')))];
        }
        $list = new ReplenishConfirmationModel();
        $list = $list->with(['admin_user'])->where($where)->paginate(Config::get('PAGE_NUM'));
        $this->assign('list', $list);

        Session::set(Config::get('BACK_URL'), $this->request->url(), 'manage');
        return view();
    }

    // 添加
    /**
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            if (empty($post['title'])) {
                echo json_encode(['code' => 0, 'msg' => '补货标题不能为空']);
                exit;
            }

            $post['sku'] = strtoupper($post['sku']);
            if (empty($post['sku'])) {
                echo json_encode(['code' => 0, 'msg' => '仓库SKU不能为空']);
                exit;
            }

            $productModel = new ProductModel();
            $product = $productModel->where(['productSku' => $post['sku']])->find();
            if (empty($product)) {
                echo json_encode(['code' => 0, 'msg' => '仓库SKU不存在']);
                exit;
            }

            $userList = SkuRelationModel::getUserByWarehouseSku($post['sku']);
            if (count($userList) <= 0) {
                echo json_encode(['code' => 0, 'msg' => '没有售卖这个SKU的运营人员']);
                exit;
            }

            Db::startTrans();
            try {
                $dataConfirm = [
                    'title'             =>  $post['title'],
                    'sku'               =>  $post['sku'],
                    'total_qty'         =>  $post['total_qty'],
                    'status'            =>  0,
                    'created_time'      =>  date('Y-m-d H:i:s'),
                    'created_id'        =>  Session::get(Config::get('USER_LOGIN_FLAG')),
                ];
                $confirmModel = new ReplenishConfirmationModel();
                if ($id = $confirmModel->insert($dataConfirm)) {
                    $detail = [];
                    foreach ($userList as $user_id) {
                        $detail[] = [
                            'confirmation_id'       =>  $id,
                            'sku'                   =>  $post['sku'],
                            'user_id'               =>  $user_id,
                            'status'                =>  0
                        ];
                    }
                    $detailModel = new ReplenishConfirmationDetailModel();
                    if ($detailModel->insertAll($detail)) {
                        Db::commit();
                        echo json_encode(['code' => 1, 'msg' => '添加成功']);
                        exit;
                    } else {
                        throw new Exception('操作失败！');
                    }
                } else {
                    throw new Exception('操作失败！');
                }
            } catch (Exception $e) {
                Db::rollback();
                echo json_encode(['code' => 0, 'msg' => $e->getMessage()]);
                exit;
            }
        } else {

            return view();
        }
    }

    /**
     * @throws DbException
     * @throws Exception
     */
    public function detail($id): \think\response\View
    {
        $model = new ReplenishConfirmationDetailModel();
        $list = $model->with(['confirm', 'adminUser'])->where(['confirmation_id' => $id])->select();
        $this->assign('list', $list);

        return view();
    }

    public function qtySave()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $model = new ReplenishConfirmationDetailModel();
            $model->update($post);
        }
    }

    // 删除
    /**
     * @throws DbException
     */
    public function detail_delete()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $block = ReplenishConfirmationDetailModel::get($post['id']);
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

    /**
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws DataNotFoundException
     */
    public function confirm()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $model = new ReplenishConfirmationDetailModel();
            $info = $model->find($post['id']);
            if ($info['status'] == 1) {
                echo json_encode(['code' => 0, 'msg' => '异常操作']);
                exit();
            }

            Db::startTrans();
            try {
                if ($model->where(['id' => $post['id']])->setField('status', 1)) {
                    $log = [
                        'detail_id'     =>  $info['id'],
                        'user_id'       =>  $info['user_id'],
                        'created_date'  =>  date('Y-m-d H:i:s')
                    ];
                    $logModel = new ReplenishConfirmationLogModel();
                    if ($logModel->insert($log)) {
                        Db::commit();
                        echo json_encode(['code' => 1, 'msg' => '操作成功']);
                        exit;
                    } else {
                        throw new Exception('操作失败！');
                    }
                } else {
                    throw new Exception('操作失败！');
                }
            } catch (Exception $e) {
                Db::rollback();
                echo json_encode(['code' => 0, 'msg' => $e->getMessage()]);
                exit;
            }
        } else {
            echo json_encode(['code' => 0, 'msg' => '异常操作']);
            exit;
        }
    }

    /**
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws DataNotFoundException
     */
    public function deprecated()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $model = new ReplenishPlanModel();
            $user = $model->find($post['id']);
            if ($user['status'] == 2) {
                echo json_encode(['code' => 0, 'msg' => '异常操作']);
                exit();
            }

            if ($model->where(['id' => $post['id']])->setField('status', 2)) {
                echo json_encode(['code' => 1, 'msg' => '操作成功']);
            } else {
                echo json_encode(['code' => 0, 'msg' => '异常操作']);
            }
            exit();
        } else {
            echo json_encode(['code' => 0, 'msg' => '异常操作']);
            exit;
        }
    }

    /**
     * @throws DataNotFoundException
     * @throws BindParamException
     * @throws PDOException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    static public function get_actual_sales($planUser, $list, $sku): array
    {
        $userModel = new AccountModel();
        $user = $userModel->find($planUser['user_id']);
        $relationList = $userModel->query('
SELECT
	a.id,
	a.seller_sku,
	b.warehouse_sku,
	b.qty,
	e.sp_unit_price,
	e.productTitle,
	b.percent,
	a.warehouse_name,
	d.user_account,
	c.nickname,
	a.created_time,
	a.updated_time,
	a.`status`
FROM
	nbtlz_sku_relation a
	LEFT JOIN nbtlz_sku_relation_item b ON a.ss_code = b.ss_code AND a.wsg_code = b.wsg_code
	LEFT JOIN nbtlz_admin_user c ON a.seller_id = c.id
	LEFT JOIN nbtlz_user_account d ON a.user_account = d.id
	LEFT JOIN nbtlz_ecang_product e ON b.warehouse_sku = e.productSku
WHERE nickname = "' . $user['nickname'] . '"
AND warehouse_sku = "' . $sku . '"
ORDER BY
	a.`status` ASC,
	a.updated_time DESC;
        ');

        $map = [];
        foreach ($relationList as $item) {
            $key = $item['user_account'] . '_' . $item['warehouse_sku'];
            $map[$key] = true;
        }

        $saleRes = [];
        foreach ($list as $value) {
            $relation = $value['userAccount'] . '_' . $sku;
            if (isset($map[$relation])) {
                $saleRes[$value['month']] = $saleRes[$value['month']] ?? 0;
                $saleRes[$value['month']] += $value['avg_daily_qty'];
            }
        }

        return $saleRes;
    }

    /**
     * @throws DbException
     * @throws ModelNotFoundException
     * @throws DataNotFoundException
     * @throws \Exception
     */
    static public function get_user_amount($data, $plan_id)
    {
        $planModel = new ReplenishPlanModel();
        $plan = $planModel->find($plan_id);
        $monthDays = self::getMonthDays($plan['start_date'], $plan['end_date']);
        $amount = 0;
        foreach ($data as $k => $v) {
            $amount += $v * $monthDays[$k];
        }

        return $amount;
    }

    /**
     * @throws \Exception
     */
    static public function getMonthDays($startDate, $endDate): array
    {
        // 转换格式
        $startDate = self::formatDate($startDate);
        $endDate   = self::formatDate($endDate);

        $start = new DateTime($startDate);
        $end = new DateTime($endDate);
        $end->modify('+1 day'); // 包含结束日期

        $result = [];
        while ($start < $end) {
            $month = $start->format('Y-m');
            $monthEnd = (clone $start)->modify('last day of this month');
            if ($monthEnd >= $end) {
                $monthEnd = (clone $end)->modify('-1 day');
            }

            $days = $start->diff($monthEnd)->days + 1;
            $result[$month] = $days;
            $start = $monthEnd->modify('+1 day');
        }

        return $result;
    }

    static public function formatDate($date): string
    {
        // 支持 int 或字符串
        $date = (string)$date;
        return substr($date, 0, 4) . '-' .
            substr($date, 4, 2) . '-' .
            substr($date, 6, 2);
    }
}
