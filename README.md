# サバゲー記録

サバゲー（サバイバルゲーム）の戦績を1ゲームごとに記録し、K/D比の推移をグラフで振り返れる Web アプリです。次に行くフィールドを選ぶための、フィールド情報と天気予報も見られます。

スマホでの利用を優先して作っています（PC にも対応）。

| ホーム | 記録 | 統計 |
|---|---|---|
| ![ホーム](docs/images/home.jpg) | ![記録](docs/images/record.jpg) | ![統計](docs/images/statistics.jpg) |

| ゲーム詳細 | フィールド詳細 | ログイン |
|---|---|---|
| ![ゲーム詳細](docs/images/battle-day.jpg) | ![フィールド詳細](docs/images/field.jpg) | ![ログイン](docs/images/login.jpg) |

※ 画像の戦績は、すべて見本の数字です。

## できること

- **記録**：日付とフィールドを1回選び、ゲームごとに前半・後半のキル数・デス数・勝敗を入力。その日のコメントも残せる
- **ホーム**：通算の戦績と、最近のゲーム
- **統計**：K/D比の推移グラフ（1ヶ月・3ヶ月・全期間）、戦績履歴、フィールド別のK/D比、1日ごとの勝率と内訳
- **フィールド**：地域と名前で絞り込み。基本情報、Googleマップでの経路案内、7日分の天気予報、そのフィールドでの自分の記録
- **アカウント**：新規登録、ログイン、パスワードの再設定、アカウント情報の変更、お問い合わせ
- **ゲストログイン**：登録しなくても、見本の戦績で画面を試せる（見るだけ）

## 使っている技術

| 分類 | 技術 |
|---|---|
| 言語・フレームワーク | PHP 8.6 / Laravel 13 / Livewire 4 |
| 画面 | Tailwind CSS 4 / Flux UI / Alpine.js / Chart.js |
| 認証 | Laravel Fortify |
| データベース | PostgreSQL 18 |
| 外部 API | [Open-Meteo](https://open-meteo.com/)（天気予報） |
| 開発環境 | Docker（Laravel Sail） |
| テスト・静的解析 | Pest / Larastan / Pint |

## 動かし方

Docker Desktop が必要です。80番・5173番・5432番・8025番のポートを使います。

```bash
git clone https://github.com/onizuka-dev-2025/sabage-senseki-app.git
cd sabage-senseki-app

# PHP のパッケージを入れる（Mac に PHP が無くても動きます）
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

cp .env.example .env
./vendor/bin/sail up -d        # 初回はイメージの作成に数分かかります
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

http://localhost を開き、「ゲストログイン」を押すと見本の戦績を見られます。パスワード再設定のメールは http://localhost:8025 （Mailpit）に届きます。

テストは次のコマンドで実行します。

```bash
./vendor/bin/sail artisan test
```

## データベース

```mermaid
erDiagram
    users ||--o{ battle_days : "記録する"
    users ||--o{ inquiries : "送る"
    fields ||--o{ battle_days : "行った場所"
    fields ||--o| field_sources : "取得元"
    battle_days ||--o{ games : "その日のゲーム"

    users {
        bigint id PK
        varchar nickname
        varchar email UK
        varchar password
        varchar role "general / admin / guest"
    }
    fields {
        bigint id PK
        varchar name
        varchar prefecture
        varchar address
        decimal latitude
        decimal longitude
        text official_url
        text business_hours
        varchar indoor_outdoor "indoor / outdoor / both"
        varchar has_parking "yes / no / unknown"
        varchar has_shuttle "yes / no / unknown"
        boolean is_published
    }
    field_sources {
        bigint id PK
        bigint field_id FK,UK
        text source_url
        date fetched_on
    }
    battle_days {
        bigint id PK
        bigint user_id FK
        bigint field_id FK
        date played_on
        text comment
    }
    games {
        bigint id PK
        bigint battle_day_id FK
        integer first_half_kills
        integer first_half_deaths
        varchar first_half_result "win / lose / draw / unknown"
        integer second_half_kills
        integer second_half_deaths
        varchar second_half_result "win / lose / draw / unknown"
    }
    inquiries {
        bigint id PK
        bigint user_id FK
        varchar category "bug / request / other"
        text body
        text user_agent
        varchar status "open / in_progress / done"
        text admin_memo
    }
```

作成日時・更新日時のカラムは省いています。全部のカラムと制約は [schema.sql](docs/step20-er/schema.sql) にあります。

## 設計で決めたこと

- **K/D比と勝率は保存しない**：キル数・デス数・勝敗から毎回計算し、数字の食い違いを防ぐ
- **同じ人・同じ日・同じフィールドの記録は1つだけ**：複合ユニーク制約で、データベース側でも守る
- **ゲストの「見るだけ」はサーバー側で止める**：ボタンを隠すだけでなく、保存や削除の処理でも権限を確かめる
- **天気の API が止まっても、フィールドの情報は見られる**：天気予報だけをあとから読み込み、結果は3時間キャッシュする
- **フィールドは消さずに非公開にする**：閉鎖したフィールドで記録した戦績も残せる

## 今後の予定

- 戦績を1枚の画像にして保存・共有する機能
- 管理画面（フィールドの追加・編集、お問い合わせの確認）

## データについて

フィールドの情報は、2026年12月30日に各フィールドの公式サイトで確かめたものです。変わっていることがあるので、行く前に公式サイトで確認してください。天気データは [Open-Meteo](https://open-meteo.com/) を利用しています。
