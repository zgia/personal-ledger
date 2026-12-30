# Personal Ledger — 个人消费账本

Personal Ledger 是一款自托管的多币种支出记账应用。每个用户都有默认账本，也可以新建账本，与家人或其他成员共同记账。

[多账本与协作权限](#多账本与协作权限) · [本地运行与开发](#本地运行与开发) · [数据库备份](#数据库备份) · [发布流程](#发布流程)

## 多账本与协作权限

管理员通过 `php artisan app:user:create` 创建用户。用户以用户名和密码登录，应用不开放注册。

点击头像或用户名，展开「账本」即可新建或切换账本。移动端入口位于导航抽屉底部。下次登录时自动打开上次选择的账本。

在「管理账本与授权」中，所有者按用户名直接授权，无需对方确认。权限按账本独立设置。

| 角色     | 查看和导出 | 新增、编辑、删除消费及管理分类 | 授权、调整和移除成员 |
| -------- | ---------- | ------------------------------ | -------------------- |
| 所有者   | 可以       | 可以                           | 可以                 |
| 参与记账 | 可以       | 可以                           | 不可以               |
| 只读查看 | 可以       | 不可以                         | 不可以               |

所有成员看到当前账本内的全部消费。切换账本时，概览、消费明细、项目联想、分类、统计和导出范围一起切换。移除成员后，该成员失去访问权限，已记入账本的消费仍然保留。

## 记账与统计

| 页面           | 路径                                            | 功能                                                                               |
| -------------- | ----------------------------------------------- | ---------------------------------------------------------------------------------- |
| 消费概览       | `/dashboard`                                    | 今日和本月支出、本月日均支出、笔数、每日趋势、分类占比与最近六笔消费               |
| 记账列表       | `/transactions`                                 | 按日期范围、类目、项目关键词筛选，按日期或金额排序，查看每日小计和筛选合计         |
| 新增消费       | `/transactions/create`                          | 填写日期、项目、金额、类目和可选备注，支持复制上一笔                               |
| 消费详情与编辑 | `/transactions/{id}`、`/transactions/{id}/edit` | 查看、复制、修改和删除消费                                                         |
| 分类管理       | `/categories`                                   | 设置名称、图标、颜色和排序，启用、停用、合并或删除分类                             |
| 统计分析       | `/statistics`                                   | 查看支出总额、笔数、日均消费、平均每笔、按日、自然周或月的趋势、类目占比和项目排行 |
| 账本管理       | `/ledgers`、`/ledgers/{ledger}`                 | 新建和切换账本，设置默认货币，管理成员授权                                         |

### 录入与导出

- 消费日期默认为今天，支持补录。输入项目名称时，系统根据当前账本的历史记录提供联想，选择项目后推荐最近使用的类目，允许手动修改。
- 新建账本时可选择默认货币，未选择时使用欧元（EUR）。所有者可在「账本管理 → 设置与授权」修改默认货币。所有成员新增消费时使用账本的默认货币，已有消费保留原币种。跨币种复制时需重新填写金额。
- 金额必须大于零，最多两位小数。账单支持按币种筛选，多币种合计和每日小计按币种分列，不进行汇率换算。
- CSV 导出包含当前筛选条件下的全部记录，字段为日期、项目、金额、类目、备注和币种。文件使用带 BOM 的 UTF-8 编码。

### 分类管理

每个账本独立维护分类。默认分类为交通、零食、咖啡、超市、三餐、药品、生活用品、娱乐、购物和其他。图标和颜色见 [CategoryCatalog](app/Support/CategoryCatalog.php)。

停用分类后，新增消费无法选用该分类，历史消费仍显示原分类。

合并时，选择一个启用的目标分类，再勾选同一账本内的其他分类（可含停用分类）。确认后，未删除的消费移入目标分类，来源分类被软删除。已删除的消费保留原分类。**合并后无法在页面撤销。**

### 统计口径

统计按消费日期 `occurred_on` 汇总，排除已删除的消费。概览和统计默认显示账本默认货币，可切换到有消费记录的其他币种。统计页支持本周、上周、本月、上月、今年、去年、全部时间和自定义日期范围。点击类目或项目可查看对应明细。

| 指标                 | 计算方式                            |
| -------------------- | ----------------------------------- |
| 概览页的本月日均支出 | 本月总支出 ÷ 本月已过天数（含今天） |
| 统计页的日均消费     | 所选范围内的总支出 ÷ 有消费的天数   |
| 统计页的平均每笔     | 所选范围内的总支出 ÷ 消费笔数       |

周趋势以周一至周日为一个自然周，横轴显示 ISO 周号，明细列出周号和起止日期。跨月、跨年时仍按同一周汇总。首尾周只统计所选日期范围内的消费。本周和上周均与前一个自然周对比。周趋势和月趋势隐藏所选币种首笔消费之前的周和月。

选择「今年」或「去年」时，日、周、月趋势都从年初和所选币种首笔消费日期中较晚的一天开始，分别按日、自然周和自然月展示。之后没有消费的时段显示为零，年度汇总和上期对比仍按完整年度范围计算。

点击趋势明细中的周标题或日期，可按显示的起止日期查看统计。点击月标题可查看完整自然月。两种操作都会自动应用自定义时间范围，并保留当前币种。

类目占比同时显示合计金额和百分比。项目排行展示消费总额最高的 50 个项目。

## 技术与数据

后端使用 Laravel 12、Session 认证和 SQLite。前端通过 Inertia.js 连接 Vue 3 和 TypeScript，使用 Tailwind CSS、Lucide 和 ECharts。桌面端和移动端共用响应式页面，浅色和深色主题变量见 [app.css](resources/css/app.css)。

| 表               | 关键字段与约束                                                                                                                     |
| ---------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| `users`          | `username` 唯一，`password` 存储密码哈希，`current_ledger_id` 保存当前账本                                                         |
| `ledgers`        | `user_id` 指向所有者，`is_default` 标识默认账本，`default_currency` 保存默认货币                                                   |
| `ledger_members` | 每个账本和用户的组合唯一，角色为 `owner`、`editor` 或 `viewer`                                                                     |
| `categories`     | 按 `ledger_id` 隔离，同一账本内未删除的分类名称唯一                                                                                |
| `transactions`   | `ledger_id` 标识账本，`user_id` 记录创建人，`category_id` 指向同账本分类，`currency` 保存记账时的币种，`amount` 以整数分存储和汇总 |
| `audit_logs`     | 记录账本、成员、分类和消费的操作人、时间、操作类型与变更前后快照，仅供后台查询                                                     |

分类和消费通过 `deleted_at` 软删除。后端按当前账本校验记录归属和写入权限。表结构与索引见 [数据库迁移](database/migrations)。

## 本地运行与开发

### 环境要求

- PHP 8.5
- Composer 2
- Node.js 22.24.0（见 `.nvmrc`）
- pnpm 12（已在 `package.json` 中通过 `packageManager` 固定版本）
- SQLite 3

本地开发与测试无需 Redis。PHPUnit 默认使用内存 SQLite。

### 首次初始化

```bash
composer install
pnpm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
pnpm build
```

开发环境 `DatabaseSeeder` 会创建一个演示账户：用户名 `demo`，密码 `password`。生产环境请不要执行该 Seeder。

### 创建正式用户

不开放公开注册，管理员通过 Artisan 命令创建用户并自动初始化默认账本和分类：

```bash
php artisan app:user:create
```

也可以指定显示名和用户名，密码会在终端中安全提示输入：

```bash
php artisan app:user:create --name="Your Name" --username=yourname
```

### 启动开发环境

```bash
pnpm dev
```

另开终端启动 Laravel：

```bash
php artisan serve
```

打开 `http://127.0.0.1:8000` 即可登录使用。

### 数据库备份

SQLite 数据库默认位于 `database/database.sqlite`（在 Web 根目录之外）。备份命令使用 SQLite `VACUUM INTO` 生成一致性备份：

```bash
php artisan app:backup
```

默认保存到 `storage/app/backups/`，也可以通过参数指定目录：

```bash
php artisan app:backup --path=/path/outside/webroot/backups
```

生产环境建议定期执行该命令，并将备份文件保存在 Web 根目录之外。

### 质量检查

```bash
php artisan test
pnpm lint
pnpm type:check
pnpm build
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=1G
```

`pnpm lint:fix` 自动修复 ESLint 问题，`pnpm format` 默认格式化 `resources/js`，也可传入目录（如 `pnpm format resources/css`）。安装依赖时 Husky 会配置提交钩子，提交前自动运行 `pnpm lint-staged`，修复并重新暂存匹配的文件。

### 时区配置

应用默认使用 UTC。可在 `.env` 中通过 `APP_TIMEZONE` 指定本地时区，例如：

```env
APP_TIMEZONE=Asia/Shanghai
```

统计、首页和“今日”均按该时区的本地日期计算。

---

## 发布流程

除非用户另有说明，编码助手在功能完成且相关检查通过后自动提交、打标签并推送。默认递增最新正式版本的补丁号，详见 [AGENTS.md](AGENTS.md#文档与发布)。

手动发布时，核对本地和远端标签，仅暂存本次改动。新增文件用 `git add -- 文件路径` 单独暂存。以下示例假定最新正式版本为 `v1.2.3`，分支和新标签在同一次推送中更新。

```bash
git fetch origin --tags
git tag --list 'v*' --sort=-v:refname
git add -p
git diff --cached
git commit -m "feat: 功能说明"
git tag v1.2.4
git push --atomic origin HEAD refs/tags/v1.2.4
```

推送 `v*` 标签会触发 [GitHub Actions](.github/workflows/release.yml)。类型检查和前端构建通过后，GitHub Release 提供 `public-build-<tag>.tar.gz`。服务器无需安装 Node.js 或 pnpm。配置 [Webhook 自动部署](#webhook-自动部署) 后，正式版本会触发生产部署和数据库迁移。

## 服务器首次部署

服务器需要：

- `git`
- `gh`（已登录，例如 `gh auth login`）
- `composer`
- PHP 8.5 与 PHP-FPM
- nginx
- SQLite 扩展

首次部署时，在服务器上克隆仓库并准备生产配置。

```bash
sudo mkdir -p /var/www/personal-ledger
sudo chown -R "$USER":"$USER" /var/www/personal-ledger

git clone https://github.com/zgia/personal-ledger.git /var/www/personal-ledger
cd /var/www/personal-ledger
cp .env.example .env
```

在 `.env` 中设置 `APP_ENV=production`、`APP_DEBUG=false` 和站点地址 `APP_URL`。Nginx 站点根目录指向 `public/`。以下命令仅用于全新实例，将 `v1.2.3` 替换为要部署的正式版本。

```bash
git checkout --detach v1.2.3
composer install --no-dev --optimize-autoloader --no-interaction
php artisan key:generate --force
touch database/database.sqlite
./scripts/deploy.sh v1.2.3
php artisan app:user:create
```

## 服务器更新脚本

仓库自带 `scripts/deploy.sh`。更新到某个 tag：

```bash
cd /var/www/personal-ledger
./scripts/deploy.sh v1.2.3
```

脚本会自动完成：

1. 检查 `gh` 登录与 Release 是否存在
2. `git fetch --tags` 并切换到指定 tag
3. 从对应 GitHub Release 下载 `public-build-v1.2.3.tar.gz`
4. 解压到 `public/build`
5. 删除可能遗留的 `public/hot`
6. 执行 `composer install --no-dev --optimize-autoloader`
7. 执行 `php artisan migrate --force`
8. 重建 Laravel 生产缓存

常用环境变量：

```bash
REPO=zgia/personal-ledger \
APP_DIR=/var/www/personal-ledger \
PHP_BIN=php \
COMPOSER_BIN=composer \
GH_BIN=gh \
./scripts/deploy.sh v1.2.3
```

脚本使用 `git checkout --detach <tag>`，因此服务器工作区应保持干净，不要 `/var/www/personal-ledger` 里放未提交修改。如果需要在服务器保存 `.env`，`.env` 被 `.gitignore` 忽略，不会被切 tag 影响。

## 私有仓库与权限

如果仓库是私有的：

```bash
gh auth login
```

或使用具备读取仓库与 Release 权限的 token：

```bash
GH_TOKEN=github_pat_xxx ./scripts/deploy.sh v1.2.3
```

如果仓库是公开的，`gh` 也必须完成一次认证或配置 `GH_TOKEN`，否则 GitHub API 可能触发匿名调用频率限制。

## Webhook 自动部署

配置一次后，推送正式版本（如 `v1.2.0`）即可。Release 附件上传成功后，独立的 `deploy` 作业向服务器发送带 HMAC-SHA256 签名的 HTTPS POST 请求，等待 `./scripts/deploy.sh v1.2.0` 成功退出。其他 `v*` 标签（如 `v1.2.0-rc.1`）只发布 Release。**请限制正式 tag 的创建和修改权限**，打 tag 可以触发生产代码执行和数据库迁移。

### ① 安装服务配置

以下命令适用于 Linux + systemd + adnanh/webhook 2.8.x。使用平时手动部署的非 root 账号，确认 `gh auth status` 正常、Git 拉取无需交互，且该账号能在项目目录执行部署脚本。服务单独监听 `127.0.0.1:9001`，无需开放公网端口或覆盖已有 webhook 服务。

从远端 master 分支提取配置文件。以下命令不会切换当前生产版本。

```bash
cd /var/www/personal-ledger
git fetch origin master
config=$(mktemp -d)
git archive FETCH_HEAD scripts/webhook | tar -x -C "$config"
cd "$config/scripts/webhook"

sudo install -d -m 755 /etc/personal-ledger
sudo install -m 644 hooks.yaml /etc/personal-ledger/
sudo install -m 755 deploy.php /etc/personal-ledger/
sudo install -m 644 personal-ledger-webhook@.service /etc/systemd/system/
```

如果项目目录或 `command -v webhook` 与模板不同，修改 `/etc/systemd/system/personal-ledger-webhook@.service` 的 `WorkingDirectory` 或 `ExecStart`。服务不加载登录 shell 的配置，按需在下面的环境文件中指定 `PATH`、`PHP_BIN` 等变量。

### ② 配置密钥并启动

用 `openssl rand -hex 32` 生成一次随机密钥，保存在密码管理器中。用下面的 `sudoedit` 在文件中写入一行 `DEPLOY_SECRET=生成的密钥`，保存退出。不要把密钥放进仓库或 URL。

```bash
sudo touch /etc/personal-ledger/webhook.env
sudo chmod 600 /etc/personal-ledger/webhook.env
sudoedit /etc/personal-ledger/webhook.env
```

启动服务并确认状态为 `active (running)`。

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now "personal-ledger-webhook@$USER.service"
sudo systemctl status "personal-ledger-webhook@$USER.service"
```

更新配置或更换密钥后执行 `sudo systemctl restart "personal-ledger-webhook@$USER.service"`。不要移除 `-template`，webhook 需要它从环境变量读取密钥。

### ③ 在 Nginx 的 HTTPS server 块中添加

```nginx
location = /hooks/deploy {
    limit_except POST { deny all; }
    client_max_body_size 1k;
    proxy_pass http://127.0.0.1:9001;
    proxy_read_timeout 610s;
}
```

执行 `sudo nginx -t && sudo systemctl reload nginx`。将下面的域名替换为实际域名，未签名请求应返回 **403**，不会触发部署。

```bash
curl -i -H 'Content-Type: application/json' -d '{}' https://ledger.example.com/hooks/deploy
```

### ④ 配置 GitHub Actions

在仓库 **Settings → Secrets and variables → Actions → New repository secret** 中添加：

| Secret          | 值                                                                                   |
| --------------- | ------------------------------------------------------------------------------------ |
| `DEPLOY_URL`    | `https://ledger.example.com/hooks/deploy`（换成实际域名，使用无重定向的 HTTPS 地址） |
| `DEPLOY_SECRET` | 第 ② 步生成的密钥，仅填值                                                            |

两个 Secret 都未配置时保留手动部署，只配置一个时正式版本的部署作业会失败。推送正式标签后，查看 Actions 摘要中的 `Deployed v1.2.0`（版本号以实际为准）。

### 故障排查

- 服务只接受与服务器时间相差 5 分钟以内、且时间戳比上次更新的签名请求。确保服务器时钟同步。自动部署期间拒绝其他部署请求，请勿同时手动运行脚本。
- 脚本失败或请求超过 10 分钟，Actions 会报错。超时后服务器可能仍在执行，先检查最近一次日志 `sudo tail -n 100 /var/lib/personal-ledger-webhook/last-deploy.log` 和服务状态 `sudo journalctl -u "personal-ledger-webhook@$USER.service" -n 50`。
- 确认目标版本和服务器状态后，在 GitHub Actions 选择 **Re-run failed jobs** 重新签名并部署，无需重复打 tag。手动部署命令仍然可用。
