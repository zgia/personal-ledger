# Personal Ledger

## 账本与权限

权限见 [多账本与协作权限](README.md#多账本与协作权限) 和 `tests/Feature/LedgerTest.php`。

- 用 `LedgerService::currentFor()` 获取当前账本。消费、分类、联想、统计和导出都按 `ledger_id` 限定范围。仅按 `user_id` 过滤会漏掉协作者的记录。
- 写入消费或分类前在后端调用 `canWrite()`，并校验引用的记录和分类属于当前账本。只读成员可查看和导出，只有所有者可管理成员。
- 消费和分类使用软删除。`AppServiceProvider` 通过模型事件记录账本、成员、分类和消费的变更。批量更新或删除会绕过这些事件，需另行保证审计记录完整。

## 金额与日期

- 新增消费使用账本的 `default_currency`，编辑保留原 `currency`。金额以整数分存储，按币种分别汇总。后端用 `Money::parseToCents()` 解析输入，前端复用 `resources/js/lib/utils.ts` 的 `formatMoney` 和 `formatAmountInput`。
- 按消费日期 `occurred_on` 筛选和统计。前端解析日期字符串用 `parseDate`，避免 UTC 转换导致日期偏移。

## 验证

- 后端用 `php artisan test`，可用 `--filter=LedgerTest` 聚焦权限测试。`phpunit.xml` 使用内存 SQLite，无需 Redis。不要对本地账本库执行 `migrate:fresh`。
- 前端运行 `pnpm lint` 和 `pnpm type:check`。涉及构建时再运行 `pnpm build`。

## 文档与发布

- `AGENTS.md` 和 `README.md` 只保留当前有效的规则、功能和使用方法，不记录开发过程、变更历史或计划。
- 除非用户另有说明，功能完成且相关检查通过后，自动提交本次改动、为该提交创建版本标签，并将当前分支和新标签一起推送到 `origin`。
- 未指定版本时，核对本地和远端最新的正式标签 `vX.Y.Z`，将补丁号加一。按 [发布流程](README.md#发布流程) 仅推送本次标签，不覆盖已有标签。正式标签可能触发生产部署和数据库迁移。
