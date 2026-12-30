# Personal Ledger — 个人消费账本

## 产品需求与技术设计文档

**项目代号：** Personal Ledger  
**产品类型：** 轻量级个人消费记账 Web 应用  
**初始货币：** EUR（欧元）  
**数据库：** SQLite  
**设计方向：** Warm Minimalism（温暖极简主义）

---

# 一、项目概述

## 1.1 产品定位

Personal Ledger 是一个轻量级的个人消费记录与统计系统，用于记录日常生活中的各项支出，帮助用户了解消费情况、分析消费习惯。

本项目不追求复杂的财务管理功能，而是强调：

1. 记账简单：尽可能减少录入步骤。
2. 数据清晰：能够快速了解每日、每月和每年的消费情况。
3. 视觉舒适：界面精致、温暖，让记账成为一件轻松的事情。
4. 数据自主：使用 SQLite 存储，数据由自己掌控。

## 1.2 用户与权限

- 不提供用户注册功能。
- 用户由管理员通过数据库或 Artisan 命令手动创建。
- 用户通过用户名和密码登录。
- 每个用户只能查看和管理自己的记账数据。
- 不同用户之间的数据相互隔离。

初期不需要复杂的角色权限体系。

## 1.3 初期业务范围

仅支持支出记账。

暂不考虑：

- 收入管理。
- 银行账户管理。
- 预算管理。
- 转账及账户余额。
- 信用卡账单。
- 多币种汇率换算。
- 复杂的财务报表。

---

# 二、技术选型

## 2.1 后端

| 技术   | 选型                           |
| ------ | ------------------------------ |
| 语言   | PHP 8.5                        |
| 框架   | Laravel 12                     |
| 数据库 | SQLite                         |
| ORM    | Eloquent                       |
| 认证   | Laravel Session Authentication |

采用 Laravel 单体应用架构，不单独拆分 API 服务。

## 2.2 前端

| 技术     | 选型           |
| -------- | -------------- |
| 框架     | Vue 3          |
| 语言     | TypeScript     |
| 页面集成 | Inertia.js     |
| CSS      | Tailwind CSS   |
| UI 组件  | shadcn-vue     |
| 图表     | Apache ECharts |
| 图标     | Lucide         |

前后端通过 Inertia.js 交互，避免额外维护独立的前端应用和 API 服务。

## 2.3 架构原则

- 优先采用 Laravel 原生能力。
- 不引入不必要的第三方服务。
- 不采用微服务架构。
- 不引入 Redis、队列等非必要基础设施。
- SQLite 作为唯一业务数据库。
- 业务逻辑保持简单，避免过度抽象。
- 前端组件保持适度复用。

---

# 三、视觉与交互设计

## 3.1 设计理念

采用 Warm Minimalism（温暖极简主义）。

将 A 方案的温暖治愈感与 B 方案的极简高级感结合。

整体视觉要求：

- 奶油白作为主要背景色。
- 低饱和度绿色作为品牌强调色。
- 暖灰色作为辅助文字和边框颜色。
- 大量留白，避免信息拥挤。
- 适度圆角，避免过度卡片化。
- 数字突出，尤其是金额和统计指标。
- 图表尽量简洁，不使用过多颜色。
- 不采用传统 ERP 或企业管理后台的设计风格。

## 3.2 色彩规范

建议使用以下初始色彩体系，具体数值可以在 UI 实现阶段微调。

| 用途     | 颜色       | 色值    |
| -------- | ---------- | ------- |
| 页面背景 | 奶油白     | #FAF9F6 |
| 卡片背景 | 暖白色     | #FFFFFF |
| 主强调色 | 鼠尾草绿   | #718B75 |
| 强调浅色 | 浅鼠尾草绿 | #E9EFE8 |
| 主要文字 | 深炭灰     | #30352F |
| 次要文字 | 暖灰色     | #898A83 |
| 分割线   | 浅暖灰     | #EAE8E1 |
| 提示色   | 柔和橙色   | #D9A36A |
| 危险色   | 柔和红色   | #CB7770 |

设计注意事项：

- 不要使用高饱和度的绿色。
- 不要让所有按钮、图标都使用强调色。
- 不要大量使用渐变、玻璃拟态和阴影。
- 卡片之间通过留白和浅色背景区分，不依赖粗边框。
- 金额数字应清晰醒目，避免装饰性字体。

## 3.3 字体与数字

优先使用系统字体栈。

金额数字建议采用支持等宽数字的字体特性（Tabular Numbers），确保列表和统计数字对齐。

例如：

- `€1,234.56`
- `€85.30`
- `€12.00`

统一保留两位小数。

## 3.4 布局

采用响应式布局。

桌面端：

- 左侧简洁导航栏。
- 右侧主要内容区域。
- 页面最大宽度适当限制，避免超宽屏内容过于分散。

移动端：

- 使用简洁的底部导航或适配后的导航菜单。
- 记账入口容易触达。
- 表格转换为适合手机阅读的消费记录列表。
- 统计图表支持自适应。

---

# 四、功能需求

## 4.1 用户登录

功能：

- 用户名和密码登录。
- 退出登录。
- 登录状态保持。
- 未登录访问业务页面时自动跳转登录页。
- 不提供注册、找回密码等公开入口。

用户创建：

- 通过 Artisan 命令创建用户。
- 密码使用 Laravel Hash 安全哈希。
- 禁止明文存储密码。

建议命令：

`php artisan app:user:create`

## 4.2 首页：消费概览

首页用于快速了解当前消费情况。

### 核心指标

1. 本月累计支出。
2. 今日支出。
3. 本月日均支出。
4. 本月记账笔数。

### 消费趋势

展示本月每日消费金额的折线图或柱状图。

要求：

- 横轴为日期。
- 纵轴为消费金额。
- 可以识别消费较高的日期。
- 支持查看具体日期金额。
- 无消费日期也应正确显示为零。

### 分类占比

使用环形图展示本月各消费类目的金额占比。

例如：

- 超市：35%
- 交通：15%
- 咖啡：12%
- 三餐：20%
- 其他：18%

支持点击分类查看对应记录。

### 最近消费

展示最近的若干条消费记录。

提供快速新增记账入口。

## 4.3 记账管理

核心功能包括：

- 新增记账。
- 编辑记账。
- 删除记账。
- 查看记账详情。
- 按条件筛选记账记录。

### 记账字段

| 字段 | 类型         | 必填 | 说明             |
| ---- | ------------ | ---- | ---------------- |
| 日期 | Date         | 是   | 默认今天         |
| 项目 | String       | 是   | 如 OVpay、AH超市 |
| 金额 | Decimal 输入 | 是   | 例如 4.75        |
| 类目 | Category     | 是   | 如交通、超市     |
| 备注 | String       | 否   | 如脚气膏         |

金额在数据库中以整数分存储。

### 记账交互

新增记录时：

1. 默认日期为今天。
2. 输入项目名称。
3. 输入消费金额。
4. 选择类目。
5. 可以填写备注。
6. 保存后给予轻量反馈。

重点优化：

**项目自动联想**

根据当前用户的历史记录，输入项目时提供历史项目建议。

例如输入 `AH`，可以提示：

- AH超市
- AH便利店（如果历史记录中存在）

**类目自动推荐**

根据历史消费记录，自动推荐该项目最近使用的类目。

例如：

- OVpay → 交通
- AH超市 → 超市
- 咖啡 → 咖啡
- Jumbo超市 → 超市

自动推荐不代表强制选择，用户始终可以修改类目。

**快速记账**

提供复制上一笔记录的能力。

复制时保留项目和类目，日期默认今天，金额及备注由用户确认或修改。

### 记账列表

按日期倒序排列，支持按日期分组。

例如：

2026年11月3日

| 项目          | 类目 |   金额 |
| ------------- | ---- | -----: |
| OVpay（公交） | 交通 |  €4.96 |
| AH超市        | 超市 | €19.00 |
| Jumbo超市     | 超市 |  €5.97 |
| K店           | 药品 | €12.49 |
| 自助贩卖机    | 零食 |  €6.50 |
| 咖啡          | 咖啡 |  €3.09 |

每天显示当日消费合计。

列表顶部提供：

- 日期范围筛选。
- 类目筛选。
- 项目关键词搜索。
- 金额排序。
- 快速新增。

删除操作需要二次确认。

## 4.4 分类管理

支持用户自定义消费分类。

初始分类建议：

| 分类     | 图标建议       |
| -------- | -------------- |
| 交通     | Bus            |
| 零食     | Cookie         |
| 咖啡     | Coffee         |
| 超市     | ShoppingBasket |
| 三餐     | Utensils       |
| 药品     | Pill           |
| 生活用品 | House          |
| 娱乐     | Gamepad2       |
| 购物     | ShoppingBag    |
| 其他     | Ellipsis       |

功能：

- 新增分类。
- 编辑分类。
- 修改图标。
- 修改颜色。
- 调整排序。
- 启用或停用分类。
- 合并分类。选择当前账本中一个启用的分类作为目标，勾选其他分类（可含停用分类）。确认后，未删除的消费记录会移入目标分类，原分类会被软删除。已删除的消费记录保留原分类。合并后无法在页面撤销。

已被记账记录使用的分类不允许直接物理删除，避免历史记录失去分类信息。

## 4.5 统计分析

统计页面是本项目的重要组成部分。

提供以下统计维度。

### A. 按日统计

- 每日消费总额。
- 每日消费笔数。
- 每日消费趋势。
- 指定日期的消费明细。

### B. 按月统计

- 每月消费总额。
- 每月消费笔数。
- 日均消费金额。
- 月度消费趋势。
- 与上月消费金额对比。

### C. 按年统计

- 每年消费总额。
- 每月消费趋势。
- 各月份消费对比。
- 年度分类消费占比。

### D. 按项目统计

例如：

| 项目          | 消费金额 | 笔数 |
| ------------- | -------: | ---: |
| AH超市        |  €350.00 |   25 |
| Jumbo超市     |  €120.50 |   12 |
| OVpay（公交） |   €95.60 |   20 |
| 咖啡          |   €85.30 |   22 |

支持：

- 按消费金额排序。
- 按消费笔数排序。
- 选择统计时间范围。
- 点击项目查看对应消费记录。

### E. 按类目统计

例如：

| 类目 | 消费金额 | 占比 |
| ---- | -------: | ---: |
| 超市 |  €350.00 |  35% |
| 三餐 |  €200.00 |  20% |
| 交通 |  €150.00 |  15% |
| 咖啡 |  €120.00 |  12% |
| 零食 |   €80.00 |   8% |
| 其他 |  €100.00 |  10% |

支持点击分类查看具体记录。

统计时间范围统一支持：

- 本月。
- 上月。
- 今年。
- 去年。
- 自定义时间范围。

所有统计均以当前登录用户的数据为准。

## 4.6 数据导入与导出

初期支持 CSV 导出。

导出字段：

- 日期。
- 项目。
- 金额。
- 类目。
- 备注。

金额使用欧元格式。

后续可以增加 CSV 导入，方便从 Excel 或其他记账工具迁移数据。

---

# 五、数据库设计

初期采用 SQLite，核心业务表如下。

## 5.1 users

使用 Laravel 默认 users 表结构。

主要字段：

- id
- name
- email（可按实际登录方式调整）
- password
- created_at
- updated_at

不开放注册。

## 5.2 categories

消费分类表。

| 字段       | 类型     | 说明            |
| ---------- | -------- | --------------- |
| id         | INTEGER  | 主键            |
| user_id    | INTEGER  | 用户 ID         |
| name       | VARCHAR  | 分类名称        |
| icon       | VARCHAR  | Lucide 图标名称 |
| color      | VARCHAR  | 分类颜色        |
| sort       | INTEGER  | 排序            |
| is_active  | BOOLEAN  | 是否启用        |
| created_at | DATETIME | 创建时间        |
| updated_at | DATETIME | 更新时间        |

每个用户拥有独立的分类。

## 5.3 transactions

消费记录表。

| 字段        | 类型     | 说明             |
| ----------- | -------- | ---------------- |
| id          | INTEGER  | 主键             |
| user_id     | INTEGER  | 用户 ID          |
| occurred_on | DATE     | 消费日期         |
| project     | VARCHAR  | 项目名称         |
| amount      | INTEGER  | 消费金额，单位分 |
| category_id | INTEGER  | 分类 ID          |
| remark      | TEXT     | 备注             |
| created_at  | DATETIME | 创建时间         |
| updated_at  | DATETIME | 更新时间         |

建议索引：

- user_id + occurred_on
- user_id + category_id
- user_id + project

注意：

- 金额必须为正整数。
- 不使用 FLOAT 或 DOUBLE 存储金额。
- 项目名称不单独建立项目表，初期直接使用文本。
- 所有查询必须限制当前用户的数据范围。
- 日期使用消费发生日期，不使用创建时间代替消费日期。

## 5.4 数据库关系

users 1:N categories

users 1:N transactions

categories 1:N transactions

分类被引用时不允许直接删除，可以停用。

---

# 六、业务规则

1. 每笔消费必须属于一个用户。
2. 每笔消费必须填写日期、项目、金额和类目。
3. 金额以整数分存储。
4. 所有金额展示统一使用 EUR。
5. 消费日期允许补录历史日期。
6. 统计按照 occurred_on 消费日期计算。
7. 不同用户之间的数据完全隔离。
8. 停用分类不能用于新增记账，但历史记录仍然可以显示。
9. 编辑和删除记录必须验证记录归属。
10. 统计金额必须使用整数计算，展示时转换为欧元格式。

---

# 七、页面结构

建议采用以下页面结构：

| 路由                    | 页面     | 说明     |
| ----------------------- | -------- | -------- |
| /login                  | 登录     | 用户登录 |
| /dashboard              | 首页     | 消费概览 |
| /transactions           | 记账列表 | 消费记录 |
| /transactions/create    | 新增记账 | 新增消费 |
| /transactions/{id}/edit | 编辑记账 | 修改消费 |
| /statistics             | 统计分析 | 消费统计 |
| /categories             | 分类管理 | 分类设置 |

导航结构：

1. Overview（概览）
2. Transactions（账单）
3. Statistics（统计）
4. Categories（分类）

不需要复杂的多级菜单。

---

# 八、非功能需求

## 8.1 安全

- 使用 Laravel Session 认证。
- 密码采用安全哈希算法。
- 使用 CSRF 防护。
- 登录接口进行频率限制。
- 所有业务查询执行用户归属校验。
- 不开放公开注册。
- 生产环境关闭 DEBUG。
- 数据库文件不得通过 Web 直接访问或下载。

## 8.2 数据安全

SQLite 数据库文件应存放在 Web 根目录之外。

建议：

- 定期备份 SQLite 数据库。
- 备份文件不存放在公开目录。
- 预留 CSV 导出能力。
- 生产环境备份前确保数据库一致性，优先使用 SQLite Backup API 或 VACUUM INTO。

## 8.3 性能

本项目属于轻量级个人应用。

初期无需缓存系统、消息队列或复杂的数据库优化。

合理使用 SQLite 索引即可满足日常使用。

## 8.4 兼容性

- 桌面端优先。
- 兼容手机浏览器。
- 适配常见现代浏览器。
- 页面支持响应式布局。

---

# 九、开发阶段规划

## Phase 1：基础框架

- 初始化 Laravel 项目。
- 配置 SQLite。
- 安装 Inertia.js。
- 集成 Vue 3 + TypeScript。
- 集成 Tailwind CSS。
- 集成 shadcn-vue。
- 实现登录和退出登录。
- 实现用户创建 Artisan 命令。
- 建立基础页面布局。

## Phase 2：核心记账

- 分类管理。
- 消费记录 CRUD。
- 项目历史联想。
- 类目自动推荐。
- 快速复制上一笔。
- 消费记录筛选和分页。
- 每日消费小计。

## Phase 3：统计分析

- 首页消费概览。
- 每日消费趋势。
- 月度消费统计。
- 年度消费统计。
- 项目消费排行。
- 分类消费占比。
- 统计图表交互。

## Phase 4：完善体验

- CSV 导出。
- 响应式移动端布局。
- 暗色模式（可选）。
- 数据备份机制。
- 基础测试。
- 部署文档。

---

# 十、验收标准

项目完成后应满足：

1. 管理员可以手动创建用户。
2. 用户可以正常登录和退出。
3. 用户无法访问其他用户的账本数据。
4. 用户可以新增、编辑和删除消费记录。
5. 可以按日期、项目和类目筛选记录。
6. 项目支持历史联想。
7. 类目支持自动推荐。
8. 可以查看每日、每月、每年消费统计。
9. 可以按项目和类目查看消费排行。
10. 统计金额与账单明细一致。
11. 金额计算不存在浮点精度问题。
12. 桌面端和移动端均有良好的使用体验。
13. 数据可以导出，数据库可以独立备份。

---

# 十一、明确不做的事情

为了控制项目复杂度，初期明确不实现：

- 用户自主注册。
- 收入记账。
- 多币种换算。
- 银行账户同步。
- 自动读取银行账单。
- 预算及财务规划。
- 复杂的审批和权限体系。
- 多人共享账本。
- AI 消费分析。
- 原生 iOS / Android 应用。

以上功能不应影响第一版的架构设计。

---

# 十二、项目开发原则

1. 优先保证记账体验，而不是功能数量。
2. UI 设计应保持统一，不随意引入不同风格的组件。
3. 尽量使用成熟、轻量的技术和组件。
4. 遵循 Laravel 和 Vue 官方推荐的开发方式。
5. 不为了扩展性引入暂时没有实际需求的抽象层。
6. 保证代码可读性、可维护性和基本测试覆盖。
7. 每个开发阶段完成后进行功能验证。

**最终目标：打造一个打开就愿意记账、记录方便、统计直观、视觉舒适的个人消费账本。**

---

# 十三、本地运行与开发

## 环境要求

- PHP 8.5
- Composer 2
- Node.js 22.24.0（见 `.nvmrc`）
- pnpm 12（已在 `package.json` 中通过 `packageManager` 固定版本）
- SQLite 3

本项目不使用 Redis、队列或额外缓存服务；SQLite 是唯一业务数据库。

## 首次初始化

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

## 创建正式用户

不开放公开注册，管理员通过 Artisan 命令创建用户并自动初始化默认分类：

```bash
php artisan app:user:create
```

也可以指定显示名和用户名，密码会在终端中安全提示输入：

```bash
php artisan app:user:create --name="Your Name" --username=yourname
```

## 启动开发环境

```bash
pnpm dev
```

另开终端启动 Laravel：

```bash
php artisan serve
```

打开 `http://127.0.0.1:8000` 即可登录使用。

## 数据库备份

SQLite 数据库默认位于 `database/database.sqlite`（在 Web 根目录之外）。备份命令使用 SQLite `VACUUM INTO` 生成一致性备份：

```bash
php artisan app:backup
```

默认保存到 `storage/app/backups/`，也可以通过参数指定目录：

```bash
php artisan app:backup --path=/path/outside/webroot/backups
```

生产环境建议定期执行该命令，并将备份文件保存在 Web 根目录之外。

## 质量检查

```bash
php artisan test
pnpm lint
pnpm type:check
pnpm build
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=1G
```

`pnpm lint:fix` 自动修复 ESLint 问题，`pnpm format` 默认格式化 `resources/js`，也可传入目录（如 `pnpm format resources/css`）。安装依赖时 Husky 会配置提交钩子，提交前自动运行 `pnpm lint-staged`，修复并重新暂存匹配的文件。

## 时区配置

应用默认使用 UTC。可在 `.env` 中通过 `APP_TIMEZONE` 指定本地时区，例如：

```env
APP_TIMEZONE=Asia/Shanghai
```

统计、首页和“今日”均按该时区的本地日期计算。

---

# 十四、GitHub Releases 自动构建与服务器部署

生产环境不需要安装 Node.js 或 pnpm。前端由 GitHub Actions 在推送 tag 时构建，服务器只需要 `git`、`gh` 和 `composer`。

## 1. 发布流程

在本地提交并推送代码：

```bash
git add .
git commit -m "feat: ..."
git push origin master
```

打 tag 并推送：

```bash
git tag v1.0.0
git push origin v1.0.0
```

推送 `v*` tag 后，`.github/workflows/release.yml` 会自动执行：

1. 安装 pnpm 与 Node.js
2. 运行 `pnpm install --frozen-lockfile`
3. 运行 `pnpm type:check`
4. 运行 `pnpm build`
5. 检查 `public/build/manifest.json` 存在，并确认没有 `public/hot`
6. 将 `public/build` 打包为 `public-build-v1.0.0.tar.gz`
7. 创建 GitHub Release 并上传构建附件
8. 配置 Webhook 后，自动部署正式版本（见第 5 节）

服务器不需要 Node.js、pnpm，也不需要克隆 `node_modules`。

## 2. 服务器首次部署

服务器需要：

- `git`
- `gh`（已登录，例如 `gh auth login`）
- `composer`
- PHP 8.5 与 PHP-FPM
- nginx
- SQLite 扩展

首次部署时，先在服务器 clone 源码并安装后端依赖：

```bash
sudo mkdir -p /var/www/personal-ledger
sudo chown -R "$USER":"$USER" /var/www/personal-ledger

git clone https://github.com/zgia/personal-ledger.git /var/www/personal-ledger
cd /var/www/personal-ledger
composer install --no-dev --optimize-autoloader --no-interaction

cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan app:user:create
```

然后配置生产 `.env` 与 nginx（参考本文后面的生产部署章节）。

## 3. 服务器更新脚本

仓库自带 `scripts/deploy.sh`。更新到某个 tag：

```bash
cd /var/www/personal-ledger
./scripts/deploy.sh v1.0.0
```

脚本会自动完成：

1. 检查 `gh` 登录与 Release 是否存在
2. `git fetch --tags` 并切换到指定 tag
3. 从对应 GitHub Release 下载 `public-build-v1.0.0.tar.gz`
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
./scripts/deploy.sh v1.0.0
```

脚本使用 `git checkout --detach <tag>`，因此服务器工作区应保持干净，不要 `/var/www/personal-ledger` 里放未提交修改。如果需要在服务器保存 `.env`，`.env` 被 `.gitignore` 忽略，不会被切 tag 影响。

## 4. 私有仓库与权限

如果仓库是私有的：

```bash
gh auth login
```

或使用具备读取仓库与 Release 权限的 token：

```bash
GH_TOKEN=github_pat_xxx ./scripts/deploy.sh v1.0.0
```

如果仓库是公开的，`gh` 也必须完成一次认证或配置 `GH_TOKEN`，否则 GitHub API 可能触发匿名调用频率限制。

## 5. 配置 Webhook 自动部署

配置一次后，推送正式版本（如 `v1.2.0`）即可。Release 附件上传成功后，独立的 `deploy` 作业向服务器发送带 HMAC-SHA256 签名的 HTTPS POST 请求，等待 `./scripts/deploy.sh v1.2.0` 成功退出。其他 `v*` 标签（如 `v1.2.0-rc.1`）只发布 Release。**请限制正式 tag 的创建和修改权限**，打 tag 可以触发生产代码执行和数据库迁移。

### ① 安装服务配置

以下命令适用于 Linux + systemd + adnanh/webhook 2.8.x。使用平时手动部署的非 root 账号，确认 `gh auth status` 正常、Git 拉取无需交互，且该账号能在项目目录执行部署脚本。服务单独监听 `127.0.0.1:9001`，无需开放公网端口或覆盖已有 webhook 服务。

将本次改动推到 master 后，在服务器上提取配置文件。以下命令不会切换当前生产版本。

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

两个 Secret 都未配置时保留手动部署，只配置一个时正式版本的部署作业会失败。下一次推送包含此工作流的正式 tag 后，查看 Actions 摘要中的 `Deployed v1.2.0`（版本号以实际为准）。

### 故障排查

- 服务只接受与服务器时间相差 5 分钟以内、且时间戳比上次更新的签名请求。确保服务器时钟同步。自动部署期间拒绝其他部署请求，请勿同时手动运行脚本。
- 脚本失败或请求超过 10 分钟，Actions 会报错。超时后服务器可能仍在执行，先检查最近一次日志 `sudo tail -n 100 /var/lib/personal-ledger-webhook/last-deploy.log` 和服务状态 `sudo journalctl -u "personal-ledger-webhook@$USER.service" -n 50`。
- 确认目标版本和服务器状态后，在 GitHub Actions 选择 **Re-run failed jobs** 重新签名并部署，无需重复打 tag。手动部署命令仍然可用。

# 十五、多账本与协作权限

- 每个用户首次使用时自动拥有一个“默认账本”，历史分类和消费记录会自动归入该账本。
- 点击左下角的头像或用户名（手机端在导航抽屉底部），展开“账本”即可切换或新建账本。`users.current_ledger_id` 会保存最后一次选择，下次登录直接进入该账本。
- 账本所有者可在“管理账本与授权”中按用户名授权：
    - **参与记账**：除所有者专属的成员管理外，拥有该账本全部记账、分类和删除权限。
    - **只读查看**：可查看与导出数据，不能新增、修改或删除。
- 分类和消费记录均使用 `deleted_at` 软删除；普通查询默认隐藏已删除记录。
- 账本、成员、分类、消费记录的增删改都会写入 `audit_logs`，包含操作人、时间、变更前后快照，当前仅后台记录，不开放 UI。

数据库迁移文件：`database/migrations/2026_12_17_000003_create_ledgers_and_audit_tables.php`。
