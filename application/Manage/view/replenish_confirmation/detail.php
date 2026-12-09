
{include file="public/header" /}

<style>
    td.editable {
        cursor: pointer;
        position: relative;
    }

    td.editable:hover {
        background-color: #f0f7ff !important;
    }

    /* 编辑输入框 */
    td .td-edit-input {
        width: 120px;
        max-width: 100%;
        height: 28px;
        box-sizing: border-box;
        border: 1px solid #1E9FFF;
        padding: 0 5px;
        outline: none;
        display: inline-block;
    }
</style>

<!-- 主体内容 -->
<div class="layui-body" id="LAY_app_body">
    <div class="right">
        <button class="back_url layui-btn layui-btn-danger layui-btn-sm fr"><i class="layui-icon">&#xe603;</i>返回上一页</button>
        <div class="title">详情</div>

        {if condition="in_array('Replenish', $role) or in_array('Super', $role)""}
        <button type="button" class="layui-btn  layui-btn-normal" id="excel">导入</button>
        <a href="/upload/excel/detail_import_test.xlsx"><span>点击下载模板文件</span></a>
        {/if}
        <div class="layui-form">
            <table class="layui-table" lay-size="sm">
                <colgroup>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col class="w120">
                </colgroup>
                <thead>
                <tr>
                    <th class="tc">标题</th>
                    <th class="tc">SKU</th>
                    <th class="tc">品名</th>
                    <th class="tc">下单数量</th>
                    <th class="tc">运营</th>
                    <th class="tc">状态</th>
                    <th class="tc">操作</th>
                </tr>
                </thead>
                <tbody>
                {foreach name="list" item="item"}
                <tr>
                    <td class="tc">{$item.confirm.title}</td>
                    <td class="tc">{$item.sku}</td>
                    <td class="tc">{$item.sku|getProductTitleByWarehouseSku}</td>
                    <td class="tc editable" data-field="{$item.id}">{$item.qty|intval}</td>
                    <td class="tc">{$item.adminUser.nickname}</td>
                    <td class="tc">{if condition="$item.status eq 1"}<span class="green">已确认</span>{else/}<span class="blue">待确认</span>{/if}</td>
                    <td class="tc">
                        {if condition="in_array('Operation Specialist', $role) or in_array('Super', $role)""}
                        <button data-id="{$item.id}" class="layui-btn layui-btn-sm layui-btn-normal ml0" lay-submit lay-filter="Confirm">确认</button>
                        {/if}
                        {if condition="in_array('Replenish', $role) or in_array('Super', $role)""}
                        <button data-id="{$item.id}" class="layui-btn layui-btn-sm layui-btn-danger ml0" lay-submit lay-filter="Delete">删除</button>
                        {/if}
                    </td>
                </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
    layui.use(['form', 'jquery', 'upload'], function(){
        let $ = layui.jquery,
            form = layui.form,
            upload = layui.upload;

        $(".back_url").click(function () {
            window.history.back();
        });

        // 上传
        let uploadInst = upload.render({
            elem: '#excel' //绑定元素
            ,url: '/Manage/upload/file_upload' //上传接口
            ,exts: 'xls|xlsx|csv'
            ,multiple: true
            ,before: function (obj){
                layer.load(1);
            }
            ,done: function(res){
                //上传完毕回调
                if (res.code === 1) {
                    location.href = "/Manage/ReplenishConfirmation/detail_import/filename/" + res.data + "/id/{$id}";
                } else {
                    layer.alert(res.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                        layer.closeAll();
                    });
                }
            }
            ,error: function(){
                //请求异常回调
            }
        });

        $(document).on('click', 'td.editable', function () {
            let $td = $(this);
            // 防止重复编辑
            if ($td.find('.td-edit-input').length) {
                return;
            }

            let oldValue = $td.text().trim();
            let id = $td.attr('data-field');
            let $input = $('<input type="text" class="td-edit-input">')
                .val(oldValue)
                .css('width', Math.min(Math.max(oldValue.length * 14 + 20, 80), 200) + 'px');

            $td.empty().append($input);
            $input.focus().select();

            // 保存
            function save() {
                let newValue = $input.val();
                $td.text(newValue);
                $.ajax({
                    type:'POST',url:"{:url('qtySave')}",data:{id:id, qty:newValue},dataType:'json',
                    success:function(data){
                        console.log('save success');
                    }
                });
            }

            // 取消
            function cancel() {
                $td.text(oldValue);
            }

            $input.on('keydown', function (e) {
                if (e.keyCode === 13) {
                    e.preventDefault();
                    save();
                }

                if (e.keyCode === 27) {
                    cancel();
                }
            });

            // 失去焦点保存
            $input.on('blur', function () {
                save();
            });
        });

        // 确认
        form.on('submit(Confirm)', function(data){
            const text = $(this).text(),
                button = $(this),
                id = $(this).data('id');
            layer.confirm('确定确认吗？',{icon:3,closeBtn:0,title:false,btnAlign:'c'},function(){
                $('button').attr('disabled',true);
                button.text('请稍候...');
                $.ajax({
                    type:'POST',url:"{:url('confirm')}",data:{id:id},dataType:'json',
                    success:function(data){
                        if(data.code === 1){
                            layer.alert(data.msg,{icon:1,closeBtn:0,title:false,btnAlign:'c'},function(){
                                location.reload();
                            });
                        }else{
                            layer.alert(data.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                                layer.closeAll();
                                $('button').attr('disabled',false);
                                button.text(text);
                            });
                        }
                    }
                });
            });
        });

        // 删除
        form.on('submit(Delete)', function(data){
            var text = $(this).text(),
                button = $(this),
                id = $(this).data('id');
            layer.confirm('确定删除吗？',{icon:3,closeBtn:0,title:false,btnAlign:'c'},function(){
                $('button').attr('disabled',true);
                button.text('请稍候...');
                $.ajax({
                    type:'POST',url:"{:url('detail_delete')}",data:{id:id},dataType:'json',
                    success:function(data){
                        if(data.code === 1){
                            layer.alert(data.msg,{icon:1,closeBtn:0,title:false,btnAlign:'c'},function(){
                                location.reload();
                            });
                        }else{
                            layer.alert(data.msg,{icon:2,closeBtn:0,title:false,btnAlign:'c'},function(){
                                layer.closeAll();
                                $('button').attr('disabled',false);
                                button.text(text);
                            });
                        }
                    }
                });
            });
        });
    });
</script>

{include file="public/footer" /}
