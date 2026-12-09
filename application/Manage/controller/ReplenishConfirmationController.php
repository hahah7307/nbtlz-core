<?php
namespace app\Manage\controller;

use app\Manage\model\AccountModel;
use app\Manage\model\ProductModel;
use app\Manage\model\ReplenishConfirmationDetailModel;
use app\Manage\model\ReplenishConfirmationLogModel;
use app\Manage\model\ReplenishConfirmationModel;
use app\Manage\model\SkuRelationModel;
use PHPExcel_IOFactory;
use PHPExcel_Reader_Exception;
use think\Db;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\Exception;
use think\exception\DbException;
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
            $where['a.status'] = $status;
        }

        $keyword = $this->request->get('keyword', '', 'htmlspecialchars');
        $this->assign('keyword', $keyword);
        if ($keyword) {
            $where['a.plan_title'] = ['like', '%' . $keyword . '%'];
        }

        if (Session::get(Config::get('USER_LOGIN_FLAG')) != 1 && !in_array('Replenish', AccountModel::account_role())) {
            $where['user_id'] = Session::get(Config::get('USER_LOGIN_FLAG'));
        }
        $list = new ReplenishConfirmationModel();
        $list = ReplenishConfirmationModel::alias('a')
            ->with(['admin_user'])
            ->join('nbtlz_replenishment_confirmation_detail b', 'a.id = b.confirmation_id')
            ->where($where)
            ->field('a.*')
            ->group('a.id')
            ->paginate(Config::get('PAGE_NUM'));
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
        $role = AccountModel::account_role();
        if (in_array('Replenish', $role)) {
            $where = [];
        } else {
            $where['user_id'] = Session::get(Config::get('USER_LOGIN_FLAG'));
        }
        $where['confirmation_id'] = $id;
        $model = new ReplenishConfirmationDetailModel();
        $list = $model->with(['confirm', 'adminUser'])->where($where)->paginate();
        $this->assign('list', $list);
        $this->assign('id', $id);

        Session::set(Config::get('BACK_URL'), $this->request->url(), 'manage');
        return view();
    }

    /**
     * @throws DbException
     * @throws Exception
     */
    public function log($id): \think\response\View
    {
        $model = new ReplenishConfirmationLogModel();
        $list = $model->with(['detail', 'adminUser'])->where(['confirmation_id' => $id])->paginate();
        $this->assign('list', $list);

        Session::set(Config::get('BACK_URL'), $this->request->url(), 'manage');
        return view();
    }

    /**
     * @throws ModelNotFoundException
     * @throws DbException
     * @throws DataNotFoundException
     */
    public function qtySave()
    {
        if ($this->request->isPost()) {
            $post = $this->request->post();
            $model = new ReplenishConfirmationDetailModel();
            $detail = $model->find($post['id']);
            $confirmationObj = new ReplenishConfirmationModel();
            $confirmation = $confirmationObj->find($detail['confirmation_id']);
            if ($confirmation['status'] != 1 && $detail['status'] != 1) {
                $model->update($post);
            }
        }
    }

    /**
     * @throws PHPExcel_Reader_Exception
     */
    public function detail_import()
    {
        // phpexcel
        require_once './static/classes/PHPExcel/Classes/PHPExcel.php';

        $filename = input('filename');
        $id = input('id');
        $file= "./upload/excel/" . $filename;
        $excelReader = PHPExcel_IOFactory::createReaderForFile($file);
        $excelObj = $excelReader->load($file);
        $worksheet = $excelObj->getSheet(0);
        $data = $worksheet->toArray();
        unset($data[0]);

        Db::startTrans();
        try {
            $detailData = [];
            $detailObj = new ReplenishConfirmationDetailModel();
            $accountModel = new AccountModel();
            foreach ($data as $item) {
                $user = $accountModel->where(['nickname' => $item[2]])->find();
                $detailData[] = [
                    "confirmation_id"   =>  $id,
                    "sku"               =>  strtoupper($item[0]),
                    "qty"               =>  $item[1],
                    "user_id"           =>  $user['id'],
                    "status"            =>  0,
                ];
            }
            $detailObj->insertAll($detailData);

            Db::commit();
        } catch (Exception $e) {
            Db::rollback();
            $this->error($e->getMessage(), session('manage.back_url'));
        }
        $this->redirect(session('manage.back_url'));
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
            if ($block['status'] == 1) {
                echo json_encode(['code' => 0, 'msg' => '已确认，无法操作删除']);
                exit();
            }
            if ($block->delete()) {
                echo json_encode(['code' => 1, 'msg' => '操作成功']);
            } else {
                echo json_encode(['code' => 0, 'msg' => '操作失败，请重试']);
            }
        } else {
            echo json_encode(['code' => 0, 'msg' => '异常操作']);
        }
        exit;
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

            if ($info['user_id'] != Session::get(Config::get('USER_LOGIN_FLAG'))) {
                echo json_encode(['code' => 0, 'msg' => '异常操作']);
                exit();
            }

            Db::startTrans();
            try {
                if ($model->where(['id' => $post['id']])->setField('status', 1)) {
                    $log = [
                        'confirmation_id'   =>  $info['confirmation_id'],
                        'detail_id'         =>  $info['id'],
                        'user_id'           =>  $info['user_id'],
                        'created_date'      =>  date('Y-m-d H:i:s')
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
}
