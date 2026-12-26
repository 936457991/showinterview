# 博客卡片列表布局修改说明

## 修改内容

将博客卡片列表页面的布局从默认的**一行2个卡片**改为**一行4个卡片**（在大屏幕上）。

## 修改的文件

### 1. `templates/module-post.php` (第40行)

**修改前：**
```php
<article class="block card-plain post-item col-md-6 col-12 post-item-card">
```

**修改后：**
```php
<article class="block card-plain post-item col-lg-3 col-md-6 col-12 post-item-card">
```

**说明：**
- `col-lg-3`: 在大屏幕（≥992px）上，每个卡片占3列，即一行显示4个卡片（12÷3=4）
- `col-md-6`: 在中等屏幕（768-991px）上，每个卡片占6列，即一行显示2个卡片（12÷6=2）
- `col-12`: 在小屏幕（<768px）上，每个卡片占12列，即一行显示1个卡片

### 2. `header.php` (第13-37行)

添加了自定义CSS样式来调整4列布局下的卡片间距：

```css
/* 自定义4列卡片布局样式 */
@media (min-width: 992px) {
    #posts .post-item-card {
        padding-left: 7px !important;
        padding-right: 7px !important;
    }
    #posts .post-item-card:nth-child(4n+1) {
        padding-left: 0 !important;
    }
    #posts .post-item-card:nth-child(4n) {
        padding-right: 0 !important;
    }
}
/* 中等屏幕保持2列布局 */
@media (min-width: 768px) and (max-width: 991px) {
    #posts .post-item-card {
        padding-left: 7px !important;
        padding-right: 7px !important;
    }
    #posts .post-item-card:nth-child(2n+1) {
        padding-left: 0 !important;
    }
    #posts .post-item-card:nth-child(2n) {
        padding-right: 0 !important;
    }
}
```

**说明：**
- 大屏幕（≥992px）：4列布局，第1列和第4列的外边距为0，中间列保持7px间距
- 中等屏幕（768-991px）：2列布局，左列左边距为0，右列右边距为0
- 小屏幕（<768px）：1列布局，自动应用默认样式

### 3. `assets/style/style.less` (第808-852行)

更新了LESS源文件中的卡片间距样式（已修改，但需要重新编译才能生效。由于已在header.php中添加了CSS，无需重新编译即可使用）。

## 响应式布局

| 屏幕尺寸 | 每行卡片数 | Bootstrap断点 |
|---------|----------|--------------|
| 大屏幕（≥992px） | 4个 | col-lg-3 |
| 中等屏幕（768-991px） | 2个 | col-md-6 |
| 小屏幕（<768px） | 1个 | col-12 |

## 生效范围

此修改影响以下页面的博客卡片列表：
- 首页文章列表
- 分类页文章列表
- 标签页文章列表
- 搜索结果页
- 日期归档页

## 测试建议

1. 清除浏览器缓存
2. 刷新页面查看效果
3. 在不同屏幕尺寸下测试响应式布局
4. 检查卡片间距是否均匀

## 日期

修改日期：2026-01-03

