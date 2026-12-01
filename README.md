# QuestionSurvey（1問アンケート）

イベント・会場向けの独立型アンケートWebアプリです。Laravel 13 / PHP 8.3で構築されています。

## 実装機能

- 組織単位のデータ分離（他社への貸し出しを想定）
- 質問管理：2〜10択、0/1〜10段階、2軸組み合わせ（最大12ボタン）
- 選択肢の色・アイコン・点数、スキップ、完了メッセージ、共用端末の復帰秒数
- イベント管理：催し名、会場、受付期間、1問目・任意の2問目、複製
- 場所別の秘密URL（100文字トークン）とQRコードの表示・保存・再発行
- 共用端末モード、個人端末の1端末1回モード
- iPad / PC / スマートフォン対応の公開回答画面
- Service Worker + IndexedDBによるオフライン回答キューと復旧後の再送
- 回答数、平均点、最多回答、構成比、時間帯別、設置場所別、2問目クロス集計
- UTF-8 BOM付きCSV出力（Excel / Power BIへの取り込み用）
- 所有者・管理者・閲覧者の権限、ユーザー管理
- 回答済み質問の変更防止、開始済みイベントの1問目変更防止、二重送信防止

## ローカル起動

```powershell
composer install
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

ブラウザで `http://127.0.0.1:8000` を開きます。

初期管理者：

- メール：`admin@example.com`
- パスワード：`password`

## テスト

```powershell
php artisan test --compact
vendor\bin\pint.bat --dirty --format agent
```

## 本番環境

`.env` の `APP_URL`、データベース、メール、ログ設定を本番値に変更し、必ずHTTPSで公開してください。オフライン対応とService WorkerはHTTPS（localhostを除く）で動作します。初期管理者のパスワードは公開前に変更してください。
