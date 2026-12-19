<?php

Class BaseController extends Controller
{


    /**
     * 初始化 action 执行之前执行
     */
    public function init()
    {
        $this->layout = "layout.php";
    }

    /**
     * 统一输出分页 HTML。
     */
    public function pager(array $pageArr, string $param = ''): string
    {
        if (empty($pageArr['all_pages'])) {
            return '';
        }
        $param = $param === '' ? '' : '&' . $param;
        $current = (int)$pageArr['current_page'];
        $totalPage = (int)$pageArr['total_page'];
        $pageStr = '共 ' . e($pageArr['total_count']) . ' 条记录 / ' . e($totalPage) . ' 页 ';
        $pageStr .= $current > 1
            ? '<a href="?page=1' . e($param) . '">首页</a>&nbsp;<a href="?page=' . ($current - 1) . e($param) . '">上一页</a>'
            : '<span>首页</span><span>上一页</span>';
        foreach ($pageArr['all_pages'] as $p) {
            $p = (int)$p;
            $pageStr .= $p === $current
                ? '<span> ' . $p . ' </span>'
                : '<a href="?page=' . $p . e($param) . '"> ' . $p . ' </a>';
        }
        $pageStr .= $current < $totalPage
            ? '<a href="?page=' . ($current + 1) . e($param) . '">下一页</a>&nbsp;<a href="?page=' . $totalPage . e($param) . '">末页</a>'
            : '<span>下一页</span><span>末页</span>';
        return $pageStr;
    }
}
