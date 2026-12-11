<?php
/**
 * SPOSCOR Table Tennis — スポーツ設定ファイル
 *
 * 配置先：sposcor-table-tennis/sports/table_tennis/config.php
 *
 * 卓球は Core の Set エンジン（engine_type='set'）で動く。
 * バドミントン 1.4.0（もとはパデル）を雛形にしている。
 *
 * ■ スコア構造（ITTF 規則）
 *   1 ゲーム 11 点先取。10-10 以降は 2 点差がつくまで続く（上限なし）。
 *   試合は奇数ゲーム制で、既定は 5 ゲームマッチ（3 ゲーム先取）。
 *   7 ゲームマッチ（4 ゲーム先取）と 3 ゲームマッチ（2 ゲーム先取）も選べる。
 *   ゲーム数の切り替えは Core 1.2.1 の「方式ごとのユニット数」（variants の unit_count）で表す。
 *
 * ■ タイブレークは使わない
 *   テニス・パデルの tiebreak は「6-6 の次を 7-6 で決着させる」ための規則で、卓球には無い。
 *
 * ■ 用語
 *   卓球では 1 本の区切りを「セット」ではなく「ゲーム」と呼ぶ。
 *   Core のエンジンは内部的に set を使うが、画面に出る文言は Game に差し替える
 *   （score.unit_head_label / score.unit_total_label）。
 *
 * ■ シングルスとダブルス
 *   players_per_side は 2 のまま。シングルスは 2 人目の欄を空にするだけで成立する。
 *   表示側（スコアボード・ヘッダー・OBS）は選手配列を走査して空名を飛ばすデータ駆動
 *   なので、1 人でも 2 人でも同じコードで正しく出る。config を分岐させないこと。
 *
 * ■ 団体戦（例：4 シングルス＋1 ダブルス）
 *   初版では扱わない。1 試合（シングルス／ダブルス）単位で記録する。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

return [

    // ─── 基本情報 ─────────────────────────────────────────────
    'sport_id'    => 'table_tennis',
    'sport_name'  => 'Table Tennis',
    'engine_type' => 'set',            // ← Set エンジンに切り替わる（match / set / record / target）
    'text_domain' => 'sposcor-table-tennis',
    'version'     => ( defined( 'SPOSCOR_TABLE_TENNIS_VERSION' ) ? SPOSCOR_TABLE_TENNIS_VERSION : '1.0.0' ),
    'menu_icon'   => 'dashicons-awards',
    'sport_id_short' => 'ttn',
    // 大会（トーナメント）CPT名。新規競技なので自由（20文字以内）。
    // shared/design-apply.php の sposcor_pro_tournament_post_type_name() がこの値を最優先で使う。
    // sport_id を含まない名前なので、文字列一致で競技を判定しないこと（パデルで実際にバグが出た）。
    'tournament_post_type' => 'sposcor_ttn_t',
    'premium_slug' => 'sposcor-table-tennis-premium',
    // チーム（Pro・sports/table_tennis/teams-pro.php）の投稿タイプ名とメンバー表の列。
    // 卓球も試合ごとにペア（またはシングルス）を組むので、名簿は「名前・メモ」だけで足りる。
    'team_post_type' => 'sposcor_ttn_team',
    'roster_columns' => [ 'name', 'memo' ],
    'rewrite_slug'=> 'table-tennis-match',

    // ─── スコアボード設定（Set エンジンが読む） ────────────────
    'score' => [
        'unit_label'   => __( 'Game', 'sposcor-table-tennis' ),
        // Core 1.0.9 以降、Set エンジンの見出しはこの 2 つで差し替えられる。
        // 未設定だと "Set 1" / "Sets" のままになるため、卓球では必ず指定する。
        'unit_head_label'  => __( 'Game', 'sposcor-table-tennis' ),
        'unit_total_label' => __( 'Games', 'sposcor-table-tennis' ),
        // 列の見出しは番号だけ（1 2 3 …）。7 ゲームまであるので「Game 1」だと横幅を取る。
        // SPOSCOR Core 1.2.6 以降で効く（それより前の Core では Game 1 … のまま）。
        'unit_head_numeric' => true,
        'unit_labels'  => [ '1', '2', '3', '4', '5', '6', '7' ],
        'unit_count'   => 7,           // 保存に使う最大ゲーム数。実際のゲーム数は方式で決まる
        'min_unit_count' => 7,
        'extendable'   => false,       // ＋ユニット追加なし
        'stat_columns' => [],

        // ── Set エンジン固有のスコアルール ──
        'set_win_score' => 11,          // 1ゲームの取得点（卓球=11）
        'deuce'         => true,        // 10-10 以降は 2 点差が必要
        'deuce_gap'     => 2,
        'tiebreak'      => false,       // テニス/パデルのタイブレーク制とは別物
        'score_cap'     => 0,           // 上限なし（2 点差がつくまで続く）

        // 行われなかったゲームの列を、決着後は出さない（3-0 の試合に空の第 4・第 5 ゲームを並べない）
        'hide_unplayed_units' => true,

        // ── 試合形式（Core 1.2.0 以降の得点方式の仕組みを使う）──────────
        // ゲーム数だけが違う。どれを使うかはサイト設定・大会・試合の 3 層で選べる。
        // array_merge で上書きするので、方式ごとに全部の値を書いておくこと。
        'variants' => [
            'b5_11' => [
                'label'         => __( 'Best of 5 games - 11 points', 'sposcor-table-tennis' ),
                'unit_count'    => 5,
                'set_win_score' => 11,
                'deuce_gap'     => 2,
                'score_cap'     => 0,
            ],
            'b7_11' => [
                'label'         => __( 'Best of 7 games - 11 points', 'sposcor-table-tennis' ),
                'unit_count'    => 7,
                'set_win_score' => 11,
                'deuce_gap'     => 2,
                'score_cap'     => 0,
            ],
            'b3_11' => [
                'label'         => __( 'Best of 3 games - 11 points', 'sposcor-table-tennis' ),
                'unit_count'    => 3,
                'set_win_score' => 11,
                'deuce_gap'     => 2,
                'score_cap'     => 0,
            ],
        ],
        'variant_default' => 'b5_11',

        // ラリー列（試合展開）を有効にする。Core 1.1.0 以降。
        // 管理画面の得点欄に − / ＋ が付き、押した記録がそのまま展開グラフになる。
        // 毎ラリー必ず 1 点入る競技でのみ意味を持つ（バレー・卓球・ハンドボールも同様）。
        'rally_log'     => true,
    ],

    // ─── チーム（ペア／選手）設定 ──────────────────────────────
    // 卓球はシングルスとダブルスの両方がある。入力欄は 2 人ぶん用意し、
    // シングルスは 2 人目を空欄にする運用。空名は表示側で自動的に飛ばされる。
    'players_per_side' => 2,
    'icon_per'         => 'pair',  // アイコンはサイドに1つ
    'teams' => [
        'count'  => 2,
        'labels' => [
            'h' => __( 'Home', 'sposcor-table-tennis' ),
            'v' => __( 'Away', 'sposcor-table-tennis' ),
        ],
        'has_lineup' => false,
        'has_logo'   => true,
    ],

    // ─── ラインナップ・投手（卓球にはなし） ────────────
    'pitchers' => [ 'enabled' => false ],

    // ─── ハイライト種別（初版は無効・スコア中心） ──────────────
    'highlight_types' => [],

    // ─── 試合ステータス ────────────────────────────────────────
    'statuses' => [
        'scheduled' => __( 'Scheduled', 'sposcor-table-tennis' ),
        'live'      => __( 'Live',      'sposcor-table-tennis' ),
        'final'     => __( 'Final',     'sposcor-table-tennis' ),
        'postponed' => __( 'Postponed', 'sposcor-table-tennis' ),
        'cancelled' => __( 'Cancelled', 'sposcor-table-tennis' ),
    ],

    // ─── 管理画面メタボックス表示 ──────────────────────────────
    'admin_boxes' => [
        'shortcode'  => true,
        'gameinfo'   => true,
        'teams'      => true,
        'scoreboard' => true,
        'lineup'     => false,
        'pitchers'   => false,
        'highlights' => true,
    ],

    // ─── 配信用ビュー設定（Pro版） ────────────────────────────
    'live_view' => [
        'enabled' => true,
        'themes'  => ['dark', 'light', 'minimal'],
        'default_theme' => 'dark',
        'update_interval' => 5000,   // Ajax更新間隔（ms）
    ],

    // ─── フロントエンドセクション表示 ─────────────────────────
    'frontend_sections' => [
        'scoreboard' => true,
        'lineup'     => false,
        'pitchers'   => false,
        'highlights' => true,
        'gameinfo'   => true,
    ],

    // 設定画面のセクション一覧から除外（対戦型互換の余計な項目を消す）
    'sections_exclude' => [ 'pitchers', 'lineup' ],

    // セクション名の上書き。卓球の「ハイライト」は得点場面の列挙ではなく
    // 試合展開グラフなので、それが分かる名前にする。
    // 表示・非表示と並び順は既存の Display Settings がそのまま面倒を見る。
    'section_labels' => [
        'highlights' => __( '📈 Match Flow', 'sposcor-table-tennis' ),
    ],

    // ─── 設定プレビュー（settings.php のプレビュー画面用） ────
    'preview' => [
        'home_emoji'       => '🏓',
        'unit_labels'      => [ '1', '2', '3', '4', '5', '6', '7' ],
        'extra_cols'       => [ 'Games' ],
        'extra_section'    => null,
        'page_title_emoji' => '🏓',
    ],
];
