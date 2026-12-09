
{include file="public/header" /}

<!-- 主体内容 -->
<div class="layui-body" id="LAY_app_body">
    <div class="right">
        <button class="back_url layui-btn layui-btn-danger layui-btn-sm fr"><i class="layui-icon">&#xe603;</i>返回上一页</button>
        <div class="title">确认记录</div>
        <div class="layui-form">
            <table class="layui-table" lay-size="sm">
                <colgroup>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                </colgroup>
                <thead>
                <tr>
                    <th class="tc">标题</th>
                    <th class="tc">SKU</th>
                    <th class="tc">品名</th>
                    <th class="tc">下单数量</th>
                    <th class="tc">运营</th>
                    <th class="tc">状态</th>
                </tr>
                </thead>
                <tbody>
                {foreach name="list" item="item"}
                <tr>
                    <td class="tc">{$item.confirm.title}</td>
                    <td class="tc">{$item.detail.sku}</td>
                    <td class="tc">{$item.detail.sku|getProductTitleByWarehouseSku}</td>
                    <td class="tc">{$item.detail.qty|intval}</td>
                    <td class="tc">{$item.adminUser.nickname}</td>
                    <td class="tc">已确认</td>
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
        var $ = layui.jquery,
            form = layui.form;

        $(".back_url").click(function () {
            window.history.back();
        });
    });
</script>

{include file="public/footer" /}
