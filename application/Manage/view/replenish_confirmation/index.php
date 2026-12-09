
{include file="public/header" /}

<!-- 主体内容 -->
<div class="layui-body" id="LAY_app_body">
    <div class="right">
        <div class="title">补货确认</div>

        <div class="layui-form">

            {if condition="in_array('Replenish', $role) or in_array('Super', $role)""}
            <a class="layui-btn" href="{:url('add')}">添加</a>
            {/if}
            <table class="layui-table" lay-size="sm">
                <colgroup>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col>
                    <col class="w180">
                    <col>
                    <col class="w100">
                    <col class="w180">
                </colgroup>
                <thead>
                <tr>
                    <th class="tl">标题</th>
                    <th class="tc">产品图片</th>
                    <th class="tc">仓库SKU</th>
                    <th class="tc">品名</th>
                    <th class="tc">总数量</th>
                    <th class="tc">创建时间</th>
                    <th class="tc">创建人</th>
                    <th class="tc">状态</th>
                    <th class="tc">操作</th>
                </tr>
                </thead>
                <tbody>
                {foreach name="list" item="v"}
                <tr>
                    <td class="tl">{$v.title}</td>
                    <td class="tc"><a href="{:getImgUrlByWarehouseSku($v['sku'])}" target="_blank"><img src="{:getImgUrlByWarehouseSku($v['sku'])}" alt="" height="80"></a></td>
                    <td class="tc">{$v.sku}</td>
                    <td class="tc">{:getProductTitleByWarehouseSku($v.sku)}</td>
                    <td class="tc">{$v.total_qty}</td>
                    <td class="tc">{$v.created_time}</td>
                    <td class="tc">{$v.admin_user.nickname}</td>
                    <td class="tc">
                        {if condition="$v.status eq 1"}
                            <span class="green">已确认</span>
                        {else/}
                            <span class="blue">待确认</span>
                        {/if}
                    </td>
                    <td class="tc">
                        <a href="{:url('detail', ['id' => $v.id])}" class="layui-btn layui-btn-sm">列表</a>
                        {if condition="in_array('Replenish', $role) or in_array('Super', $role)""}
                        <a href="{:url('log', ['id' => $v.id])}" class="layui-btn layui-btn-sm">记录</a>
                        <button data-id="{$v.id}" class="layui-btn layui-btn-sm layui-btn-normal ml0" lay-submit lay-filter="Deprecated">废弃</button>
                        {/if}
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
        const $ = layui.jquery,
            form = layui.form;

    });
</script>

{include file="public/footer" /}
