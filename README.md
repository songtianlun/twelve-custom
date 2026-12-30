# Twelve Custom

基于 WordPress 官方主题 Twenty Twelve 4.9 的独立定制主题。

## 安装

从 [Releases](https://github.com/songtianlun/twelve-custom/releases/latest) 下载 `twelve-custom.zip`，在 WP 后台「外观 → 主题 → 安装主题 → 上传主题」中安装。

从 Twenty Twelve 切换过来时，页眉图片、颜色、背景和额外 CSS 会自动迁移。

## 阅读设置

「外观 → 阅读设置」可配置列表页是否截断长文、截断的字数，以及文章列表是否按年份折叠
（需要 Simple Yearly Archive 插件）。

## 页脚设置

「外观 → 页脚设置」可配置 ICP 备案号、公安备案号、虫洞、开往等内容，以及各项是否显示。

## 自定义代码

「外观 → 自定义代码」可在每个页面的 Header、Body、Footer 插入 HTML 代码，例如统计脚本。
代码原样输出，仅有 `unfiltered_html` 权限的用户（默认为管理员）可以修改；更新主题不会丢失。

## 发布新版本

1. 修改 `style.css` 中的 `Version`，提交
2. 打同版本号的 tag 并推送：

```bash
git tag v1.1.1
git push origin main v1.1.1
```

GitHub Actions 会自动打包并发布 Release。版本号与 tag 不一致时会报错，不会发布。

重推同一个 tag（`git tag -f v1.1.1 && git push -f origin v1.1.1`）会替换该 Release 的 zip，
但已装此版本的网站不会收到更新提示。要让网站更新，请发布新版本号。

## 更新网站

WP 后台「外观 → 主题更新」：可以立即检查、一键更新，也可以开启自动更新。

服务器下载 GitHub 较慢时，可在同一页面填写「GitHub 镜像」，例如 Xget 实例 `https://xget.example.com/`。
下载更新包时优先走镜像，失败时自动直连；检查更新始终直连 GitHub。

每次更新前会把当前版本备份到 `wp-content/twelve-custom-backups`，保留最近 3 个，可在同一页面回滚。

不要直接修改服务器上的主题文件，更新时会被覆盖。

## 许可

GPLv2 或更高版本。原主题版权归 WordPress team 所有，资源授权见 `readme.txt`。
`inc/plugin-update-checker` 为 [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 6.0，MIT 许可。
