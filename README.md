# 云集商城运营中台

杭州云集供应链电子商务有限公司面向内部运营团队的一体化业务中台，覆盖商品、订单、会员、库存、售后与营销活动的日常运营工作。

## 系统简介

云集商城运营中台承接公司自营商城的多渠道运营事务：商品建档与上下架、订单履约跟踪、会员分层维护、跨仓库存调拨、售后工单处理以及营销活动排期。系统面向运营、商品、客服与仓储四个岗位，所有页面需登录后使用。

## 技术栈

| 项目 | 说明 |
| --- | --- |
| 运行环境 | PHP 8.1（内置开发服务器） |
| 数据库 | SQLite 3（文件位置 `data/yjshop.db`，首次访问自动创建） |
| 数据访问 | PDO + 预处理语句 |
| 前端 | 原生 HTML / CSS，无外部依赖 |
| 会话 | PHP Session + CSRF 令牌 |
| 编码 | UTF-8 |

## 功能模块

| 模块 | 页面 | 说明 |
| --- | --- | --- |
| 工作台 | `dashboard.php` | 今日订单与销售额、待发货、库存预警、退款待处理、近七日成交走势 |
| 商品管理 | `goods.php` / `goods_detail.php` | SKU 编码、标题、类目、售价、库存、上架状态；关键词、类目、状态、库存区间筛选 |
| 订单管理 | `orders.php` / `order_detail.php` | 订单号、会员、金额、支付方式、订单状态、下单时间；多条件组合筛选与详情 |
| 会员管理 | `members.php` / `member_detail.php` | 会员 ID、昵称、手机号、等级、注册时间、累计消费；等级、城市、消费额筛选 |
| 库存调拨 | `transfers.php` / `transfers_new.php` | 调拨单号、商品、调出仓、调入仓、数量、状态；新建调拨单（POST + CSRF） |
| 售后工单 | `aftersales.php` / `aftersale_detail.php` | 工单号、订单号、类型、原因、处理状态、凭据材料 |
| 营销活动 | `campaigns.php` / `campaign_detail.php` | 活动名、类型、时间范围、折扣、参与商品数 |
| 系统设置 | `settings.php` | 基础参数、运营账号清单、合作方网关配置 |

## 启动方式

### Windows

双击 `run.bat`，脚本会同时拉起主站与联调服务：

- 主站：http://127.0.0.1:8301
- 联调服务：http://127.0.0.1:8302

### Linux / macOS / Git Bash

```bash
chmod +x run.sh
./run.sh
```

### 手动启动

```bash
# 主站
../php81/php.exe -S 127.0.0.1:8301 -t public

# 联调服务（在项目根目录执行）
../php81/php.exe -S 127.0.0.1:8302 -t ../partner-yjshop-bridge/public
```

## 默认账号

| 登录账号 | 登录口令 | 姓名 | 岗位 |
| --- | --- | --- | --- |
| admin@yunji-shop.cn | Yjshop@2026 | 周敏华 | 运营总监 |
| liuyang@yunji-shop.cn | Yjshop@2026 | 刘洋 | 商品运营 |
| chenxiaoyu@yunji-shop.cn | Yjshop@2026 | 陈晓雨 | 订单客服 |

> 以上为上线初始口令，正式启用前请在"系统设置 - 运营账号"中逐一修改，并避免多人共用同一口令。

## 数据库重置

删除 `data/yjshop.db`（如存在 `yjshop.db-shm`、`yjshop.db-wal` 一并删除），重新访问登录页即可自动建表并写入初始数据。

## 目录结构

```text
yunji-mall/
├── app/
│   ├── bootstrap.php      # 启动、会话、常量、公共函数
│   ├── db.php             # PDO 连接、建表与初始数据
│   ├── auth.php           # 登录、登出、CSRF、访问控制
│   └── layout.php         # 页面框架与公共片段
├── data/                  # SQLite 数据库文件
├── docs/                  # 接口与安全评估文档
├── public/                # Web 根目录
│   ├── index.php          # 登录页
│   ├── dashboard.php      # 工作台
│   ├── goods.php          # 商品管理
│   ├── orders.php         # 订单管理
│   ├── members.php        # 会员管理
│   ├── transfers.php      # 库存调拨
│   ├── aftersales.php     # 售后工单
│   ├── campaigns.php      # 营销活动
│   ├── settings.php       # 系统设置
│   ├── assets/style.css   # 页面样式
│   ├── uploads/           # 上传落盘目录
│   └── yjshop-*/          # 内部接口目录
├── README.md
├── run.bat
└── run.sh
```

## 使用范围

本系统供杭州云集供应链电子商务有限公司内部授权人员使用，用于自营电商业务的日常运营管理，不对外部开放注册与访问。
