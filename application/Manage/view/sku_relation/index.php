
{include file="public/header" /}

<?php use app\Manage\model\SkuRelationModel; ?>
<!-- 主体内容 -->
<div class="layui-body" id="LAY_app_body">
    <div class="right">
        <div class="title">销售产品列表</div>
        <form class="layui-form search-form" method="get">
            <div class="layui-inline w200">
                <input type="text" class="layui-input" name="keyword" value="{$keyword}">
            </div>
            <div class="layui-inline w120">
                <select name="status" lay-verify="">
                    <option value="">状态</option>
                    <option value="1" {if condition="$status eq 1"}selected{/if}>使用中</option>
                    <option value="4" {if condition="$status eq 4"}selected{/if}>已停用</option>
                    <option value="5" {if condition="$status eq 5"}selected{/if}>已驳回</option>
                </select>
            </div>
            <div class="layui-inline">
                <button class="layui-btn" lay-submit lay-filter="Search"><i class="layui-icon">&#xe615;</i> 查询</button>
            </div>
            <div class="layui-inline">
                <a class="layui-btn layui-btn-normal" href="{:url('index')}"><i class="layui-icon">&#xe621;</i> 重置</a>
            </div>
        </form>

        <div class="layui-form">
            <a class="layui-btn" href="{:url('add')}">添加</a>
            <a class="layui-btn layui-btn-normal" lay-submit lay-filter="Transfer">批量移交</a>
            <table class="layui-table" lay-size="sm">
                <colgroup>
                    {if condition="$user.super or $user.manage"}
                    <col width="50">
                    {/if}
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col width="80">
                    <col width="100">
                    <col width="180">
                </colgroup>
                <thead>
                <tr>
                    {if condition="$user.super or $user.manage"}
                    <th class="tc">
                        <input type="checkbox" lay-skin="primary" id="YanNanQiu_checkall" lay-filter="YanNanQiu_checkall">
                    </th>
                    {/if}
                    <th>销售SKU系统编号</th>
                    <th>仓库SKU组系统编号</th>
                    <th>所属平台</th>
                    <th>所属店铺</th>
                    <th>所属仓库</th>
                    <th>销售SKU</th>
                    <th>仓库SKU</th>
                    <th>内部使用</th>
                    <th>发货类型</th>
                    <th>创建时间</th>
                    <th>最后修改时间</th>
                    <th>运营人员</th>
                    <th class="tc">状态</th>
                    <th class="tc">操作</th>
                </tr>
                </thead>
                <tbody>
                {foreach name="list" item="v"}
                <tr>
                    {if condition="$user.super or $user.manage"}
                    <td class="tc">
                        <div class="YanNanQiu_Checkbox">
                            <input type="checkbox" name="sku_id[]" lay-skin="primary" lay-filter="imgbox" class="YanNanQiu_imgId" value="{$v.id}">
                        </div>
                    </td>
                    {/if}
                    <td>{$v.ss_code}</td>
                    <td>{$v.wsg_code}</td>
                    <td>{$v.platform}</td>
                    <td>{$v.user.user_account}</td>
                    <td>{$v.warehouse_name}</td>
                    <td>{$v.seller_sku}</td>
                    <td>{:SkuRelationModel::getWarehouseSkuLabelBySSCode($v['ss_code'], $v['wsg_code'])}</td>
                    <td class="tc">{if condition="$v.real eq 1"}否{else/}是{/if}</td>
                    <td class="tc">{$v.delivery_type}</td>
                    <td class="tr">{$v.created_time}</td>
                    <td class="tr">{$v.updated_time}</td>
                    <td>{$v.admin_user.nickname}</td>
                    <td class="tc">
                        {if condition="$v.status eq 0"}
                            <p class="blue">新建待审核</p>
                        {elseif condition="$v.status eq 1"/}
                            <p class="green">使用中</p>
                        {elseif condition="$v.status eq 2"/}
                            <p class="blue">编辑待审核</p>
                        {elseif condition="$v.status eq 3"/}
                            <p class="blue">停用待审核</p>
                        {elseif condition="$v.status eq 4"/}
                            <p class="red">已停用</p>
                        {elseif condition="$v.status eq 5"/}
                            <p class="orange">已驳回</p>
                        {/if}
                    </td>
                    <td class="tc">
                        <a href="{:url('log', ['ssCode' => $v.ss_code])}" class="layui-btn layui-btn-sm">日志</a>
                        {if condition="in_array($v['status'], [1, 5])"}<a href="{:url('edit', ['id' => $v.id])}" class="layui-btn layui-btn-normal layui-btn-sm">编辑</a>{/if}
                        {if condition="$v.status eq 1"}<button data-id="{$v.id}" class="layui-btn layui-btn-sm layui-btn-danger ml0" lay-submit lay-filter="Detele">停用</button>{/if}
                    </td>
                </tr>
                {/foreach}
                </tbody>
            </table>
            {$list->render()}
        </div>

    </div>
</div>
<script>
    layui.use(['form', 'jquery'], function(){
        let $ = layui.jquery,
            form = layui.form;

        // 批量移交
        form.on('submit(Transfer)', function(data){
            let text = $(this).text(),
                button = $(this);
            layer.prompt({
                formType: 0,
                title: '请输入对方名字',
                area: ['300px', '150px']
            }, function(value, index, elem){
                $('button').attr('disabled',true);
                button.text('请稍候...');
                data.field.seller = value;
                axios.post("{:url('transfer')}", data.field, {
                    headers: {
                        'Content-Type': 'multipart/form-data' // 设置请求头，确保服务器正确解析 FormData
                    }
                })
                    .then(function (response) {
                        let res = response.data;
                        if (res.code === 1) {
                            layer.alert(res.msg,{icon:1,closeBtn:0,title:false,btnAlign:'c',},function(){
                                location.reload();
                            });
                        } else {
                            layer.alert(res.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                                layer.closeAll();
                                $('button').attr('disabled',false);
                                button.text(text);
                            });
                        }
                    })
                    .catch(function (error) {
                        console.log(error);
                    });
                return false;
            });
        });

        // 状态
        form.on('switch(formLock)', function(data){
            $('button').attr('disabled',true);
            axios.post("{:url('status')}", {id:data.value,type:'look'})
                .then(function (response) {
                    let res = response.data;
                    if (res.code === 0) {
                        layer.alert(data.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                            location.reload();
                        });
                    }
                })
                .catch(function (error) {
                    console.log(error);
                });
            return false;
        });

        // 删除
        form.on('submit(Detele)', function(data){
            let text = $(this).text(),
                button = $(this),
                id = $(this).data('id');
            layer.confirm('确定停用吗？',{icon:3,closeBtn:0,title:false,btnAlign:'c'},function(){
                $('button').attr('disabled',true);
                button.text('请稍候...');
                axios.post("{:url('delete')}", {id:id})
                    .then(function (response) {
                        let res = response.data;
                        if (res.code === 1) {
                            layer.alert(res.msg,{icon:1,closeBtn:0,title:false,btnAlign:'c',},function(){
                                location.reload();
                            });
                        } else {
                            layer.alert(res.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                                layer.closeAll();
                                $('button').attr('disabled',false);
                                button.text(text);
                            });
                        }
                    })
                    .catch(function (error) {
                        console.log(error);
                    });
                return false;
            });
        });
    });
</script>

{include file="public/footer" /}
