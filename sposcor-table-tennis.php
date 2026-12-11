<?php

/**
 * Plugin Name:       SPOSCOR Table Tennis
 * Plugin URI:        https://sposcor.com
 * Description:       Publish table tennis match results beautifully on WordPress. Game-by-game scoreboard for singles and doubles, standings, and tournament brackets. Requires SPOSCOR Core.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  sposcor-core
 * Author:            powereight
 * Author URI:        https://8ightco.jp/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sposcor-table-tennis
 *
 * @package SPOSCOR
 *
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !defined( 'SPOSCOR_TABLE_TENNIS_VERSION' ) ) {
    define( 'SPOSCOR_TABLE_TENNIS_VERSION', '1.3.0' );
}
// ═══════════════════════════════════════════════════════════
// Freemius SDK 統合
// ═══════════════════════════════════════════════════════════
// Freemius SDK の統合。
//
// SDK が生成する既定のヘルパー名は `{plugin_initials}_fs`（このプラグインでは sb_fs）だが、
// 2 文字の頭字語は他プラグインと衝突しやすく、WordPress.org のガイドラインでも
// 4 文字以上の一意なプレフィックスが求められる。実際、SPOSCOR Baseball・
// SPOSCOR Basketball・SPOSCOR Table Tennis はいずれも頭字語が SB になるため、
// 既定名のままだと 3 本を同時に有効化した時点で sb_fs() の二重定義で fatal error になる。
// そのため関数名・グローバル変数・アクション名のすべてを
// `sposcor_table_tennis_` プレフィックスに統一している。
// Freemius は id と public_key で製品を識別するため、名前を変えても紐付きは失われない。
if ( !function_exists( 'sposcor_table_tennis_fs' ) ) {
    function sposcor_table_tennis_fs() {
        global $sposcor_table_tennis_fs;
        if ( !isset( $sposcor_table_tennis_fs ) ) {
            require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';
            $sposcor_table_tennis_fs = fs_dynamic_init( array(
                'id'               => '46425',
                'slug'             => 'sposcor-table-tennis',
                'premium_slug'     => 'sposcor-table-tennis-premium',
                'type'             => 'plugin',
                'public_key'       => 'pk_ac6373be48d45726faefa4e158799',
                'is_premium'       => false,
                'premium_suffix'   => 'Pro',
                'has_addons'       => false,
                'has_paid_plans'   => true,
                'is_org_compliant' => true,
                'menu'             => array(
                    'slug'       => 'edit.php?post_type=sposcor_table_tennis',
                    'first-path' => 'edit.php?post_type=sposcor_table_tennis',
                    'support'    => false,
                ),
                'is_live'          => true,
            ) );
        }
        return $sposcor_table_tennis_fs;
    }

    sposcor_table_tennis_fs();
    do_action( 'sposcor_table_tennis_fs_loaded' );
    /**
     * Core に本プラグインの Freemius ヘルパー関数名を伝える。
     * 既定マップと同値だが、関数名を変更した際の追随漏れを防ぐため明示的に登録する。
     */
    add_filter( 'sposcor_freemius_function_map', function ( $map ) {
        if ( !is_array( $map ) ) {
            $map = array();
        }
        $map['table_tennis'] = 'sposcor_table_tennis_fs';
        return $map;
    } );
}
// Freemius 標準のプラン有効化メッセージ文言を差し替え（砕けた「ヤッホー!」を抑制）。
// WP 6.7 以降、init より前に翻訳関数を呼ぶと _load_textdomain_just_in_time の
// 「too early」通知が出るため、差し替えは init まで遅らせる。
add_action( 'init', function () {
    if ( !function_exists( 'fs_override_i18n' ) ) {
        return;
    }
    fs_override_i18n( array(
        'yee-haw'               => __( 'Thank you', 'sposcor-table-tennis' ),
        'plan-upgraded-message' => __( 'The Pro version has been activated.', 'sposcor-table-tennis' ),
    ), 'sposcor-table-tennis' );
}, 1 );
// ═══════════════════════════════════════════════════════════
// 関数定義
// ═══════════════════════════════════════════════════════════
// WordPress.org の言語パックは wp-content/languages/plugins/ に自動配置され、
// WordPress 4.6 以降は load_plugin_textdomain() の呼び出しは不要。
// Freemius 経由の Pro 版でも、翻訳は WordPress.org の翻訳配信で提供される。
// ═══════════════════════════════════════════════════════════
// shared/ レイヤーの候補登録と選択（3競技で完全に同一のコード）
// ═══════════════════════════════════════════════════════════
//
// 各競技プラグインは同じ内容の shared/ を自分のフォルダに持つが、実際に読み込まれるのは
// そのうち 1 つだけ。旧方式は「最初に読み込んだプラグインの shared/ が勝つ」だったため、
// 次の問題があった。
//
//   1. 1 競技だけ更新しても、古い shared/ を持つ競技が先に読まれると修正が反映されない
//   2. 新しい競技コードが、古い shared/ に無い関数を呼ぶと致命的エラーになりうる
//   3. Free 版の shared/ が選ばれると、Pro 版の大会・OBS・設定画面が丸ごと消える
//      （Pro 専用ファイルは //
// そこで「候補として名乗るだけ」と「選んで読み込む」を分離し、全プラグインが出そろって
// から選ぶ方式にした。選択ルールは Pro を優先し、同種なら世代番号が新しい方。
//
// 候補登録はプラグイン読み込み時（＝init より前）に行うため、翻訳関数・重い処理・
// 副作用のあるコードは一切入れないこと。
$sposcor_shared_dir = plugin_dir_path( __FILE__ ) . 'shared/';
if ( !isset( $GLOBALS['sposcor_shared_candidates'] ) ) {
    $GLOBALS['sposcor_shared_candidates'] = array();
}
if ( !isset( $GLOBALS['sposcor_shared_candidates'][$sposcor_shared_dir] ) ) {
    // 世代番号。version.php を持たない旧世代の shared/ は '0' 扱いになる。
    $sposcor_shared_gen = '0';
    if ( file_exists( $sposcor_shared_dir . 'version.php' ) ) {
        $sposcor_shared_gen_raw = (require $sposcor_shared_dir . 'version.php');
        if ( is_string( $sposcor_shared_gen_raw ) && '' !== $sposcor_shared_gen_raw ) {
            $sposcor_shared_gen = $sposcor_shared_gen_raw;
        }
        unset($sposcor_shared_gen_raw);
    }
    $GLOBALS['sposcor_shared_candidates'][$sposcor_shared_dir] = array(
        'dir'     => $sposcor_shared_dir,
        'version' => $sposcor_shared_gen,
        'is_pro'  => file_exists( $sposcor_shared_dir . 'settings.php' ),
    );
    unset($sposcor_shared_gen);
}
unset($sposcor_shared_dir);
if ( !function_exists( 'sposcor_select_shared_layer' ) ) {
    /**
     * 登録された候補から、実際に使う shared/ を 1 つ選ぶ。
     *
     * 副作用なし。結果は静的変数に保持するため、何度呼んでも安全。
     *
     * @return array|null 選ばれた候補（dir / version / is_pro）。候補が無ければ null。
     */
    function sposcor_select_shared_layer() {
        static $best = null;
        static $done = false;
        if ( $done ) {
            return $best;
        }
        $done = true;
        $candidates = ( isset( $GLOBALS['sposcor_shared_candidates'] ) ? (array) $GLOBALS['sposcor_shared_candidates'] : array() );
        foreach ( $candidates as $cand ) {
            if ( null === $best ) {
                $best = $cand;
                continue;
            }
            // ルール 1：Pro を優先する。Free の shared/ には Pro 専用ファイルが無いため、
            // Free が選ばれると Pro を購入したユーザーの機能が消える。
            if ( $cand['is_pro'] !== $best['is_pro'] ) {
                if ( $cand['is_pro'] ) {
                    $best = $cand;
                }
                continue;
            }
            // ルール 2：同種なら世代番号が新しい方を選ぶ。
            if ( version_compare( $cand['version'], $best['version'], '>' ) ) {
                $best = $cand;
            }
        }
        return $best;
    }

}
if ( !function_exists( 'sposcor_load_shared_layer' ) ) {
    /**
     * 選ばれた shared/ を読み込む。何度呼んでも実際の読み込みは 1 回だけ。
     *
     * B案 未対応の旧プラグインが先に SPOSCOR_SHARED_LOADED を立てていた場合は
     * 何もしない。混在期間でも壊れず、従来どおりの挙動になる。
     *
     * @return void
     */
    function sposcor_load_shared_layer() {
        if ( defined( 'SPOSCOR_SHARED_LOADED' ) ) {
            return;
        }
        $best = sposcor_select_shared_layer();
        if ( !$best ) {
            return;
        }
        define( 'SPOSCOR_SHARED_LOADED', $best['version'] );
        // 採用された shared/ の場所。他競技のフォルダを指すことがある。
        define( 'SPOSCOR_SHARED_DIR', $best['dir'] );
        // 無料：デザイン適用の土台（get_design 等）。Free 版のスコアカード描画も使う。
        require_once $best['dir'] . 'design-apply.php';
        // Pro：デザイン拡張（sposcor_pro_can・項目定義・design_* オーバーライド適用）。
        // 他の Pro ファイルが sposcor_pro_can を使うため、それらより先に読み込む。
        if ( file_exists( $best['dir'] . 'design-pro.php' ) ) {
            require_once $best['dir'] . 'design-pro.php';
        }
        // Pro：大会エンジン
        if ( file_exists( $best['dir'] . 'tournament.php' ) ) {
            require_once $best['dir'] . 'tournament.php';
        }
        // Pro：フル設定画面（テーマ＋色・サイズ＋プレビュー＋プリセット）
        if ( file_exists( $best['dir'] . 'settings.php' ) ) {
            require_once $best['dir'] . 'settings.php';
        }
        // Pro：OBS 配信ビュー。?obs=1 の横取り・[sposcor_live]・OBS設定タブ。
        if ( file_exists( $best['dir'] . 'obs-stream.php' ) ) {
            require_once $best['dir'] . 'obs-stream.php';
        }
    }

}
// ═══════════════════════════════════════════════════════════
// Table Tennis ヘルパー関数（旧 Core 共通API を Table Tennis 用に自前実装）
// ═══════════════════════════════════════════════════════════
// ── バグA対策：複数プラグイン／無料+有料の同時有効化で関数が二重定義されて
// Fatal error になるのを防ぐため、関数定義とフック登録の全体を function_exists で囲む。
if ( !function_exists( 'sposcor_table_tennis_safe_css' ) ) {
    /**
     * wp_kses() で残す CSS プロパティを足す（safe_style_css フィルタ）。
     *
     * @param array $props 許可されている CSS プロパティ。
     * @return array
     */
    function sposcor_table_tennis_safe_css(  $props  ) {
        return array_merge( (array) $props, array(
            'animation',
            'box-sizing',
            'font-variant-numeric',
            'text-overflow',
            'transition'
        ) );
    }

}
if ( !function_exists( 'sposcor_table_tennis_init' ) ) {
    /**
     * 出力時エスケープ（escaping late）で使う許可 HTML タグ・属性の一覧を返す。
     *
     * Core のヘルパーやスコアボードエンジンは組み立て済みのマークアップを返すため、
     * esc_html() では必要なタグまで除去されてしまう。そこで出力の直前に wp_kses() を
     * 通し、このホワイトリストで許可したタグ・属性だけを通す。
     *
     * @param string $context 'front'（フロント表示）または 'admin'（管理画面のフォーム）。
     * @return array wp_kses() に渡す許可リスト。
     */
    function sposcor_table_tennis_allowed_html(  $context = 'front'  ) {
        // 表示に使う CSS のうち、WordPress の許可リスト（safe_style_css）に無いもの
        // （ライブの点滅・長い名前の省略・幅の計算・数字の幅・ホバーの動き）を、この許可リストを初めて使うときに足す。
        if ( !has_filter( 'safe_style_css', 'sposcor_table_tennis_safe_css' ) ) {
            add_filter( 'safe_style_css', 'sposcor_table_tennis_safe_css' );
        }
        $common = array(
            'class'       => true,
            'id'          => true,
            'style'       => true,
            'title'       => true,
            'role'        => true,
            'aria-hidden' => true,
            'aria-label'  => true,
            'data-next'   => true,
            'data-total'  => true,
            'data-color'  => true,
            'data-empty'  => true,
        );
        if ( 'admin' === $context ) {
            // スコアボードの管理 UI が使う data 属性（Ajax 更新用）。
            $common['data-field'] = true;
            $common['data-nonce'] = true;
            $common['data-post-id'] = true;
            // ピリオドの追加／削除ボタン（Core の onclick を置き換えたもの）。
            $common['data-sposcor-table-tennis-unit'] = true;
        }
        $cell = array_merge( $common, array(
            'colspan' => true,
            'rowspan' => true,
            'scope'   => true,
        ) );
        $tags = array(
            'div'    => $common,
            'span'   => $common,
            'p'      => $common,
            'strong' => $common,
            'em'     => $common,
            'small'  => $common,
            'br'     => array(),
            'table'  => $common,
            'thead'  => $common,
            'tbody'  => $common,
            'tfoot'  => $common,
            'tr'     => $common,
            'th'     => $cell,
            'td'     => $cell,
            'img'    => array_merge( $common, array(
                'src'      => true,
                'alt'      => true,
                'width'    => true,
                'height'   => true,
                'loading'  => true,
                'decoding' => true,
            ) ),
            'a'      => array_merge( $common, array(
                'href'   => true,
                'target' => true,
                'rel'    => true,
            ) ),
            'svg'    => array(
                'viewbox'             => true,
                'preserveaspectratio' => true,
                'role'                => true,
                'style'               => true,
                'class'               => true,
                'xmlns'               => true,
            ),
            'rect'   => array(
                'x'      => true,
                'y'      => true,
                'width'  => true,
                'height' => true,
                'rx'     => true,
                'ry'     => true,
                'fill'   => true,
            ),
            'line'   => array(
                'x1'           => true,
                'y1'           => true,
                'x2'           => true,
                'y2'           => true,
                'stroke'       => true,
                'stroke-width' => true,
            ),
        );
        if ( 'admin' !== $context ) {
            return $tags;
        }
        $field = array_merge( $common, array(
            'type'         => true,
            'name'         => true,
            'value'        => true,
            'min'          => true,
            'max'          => true,
            'step'         => true,
            'maxlength'    => true,
            'placeholder'  => true,
            'inputmode'    => true,
            'autocomplete' => true,
            'checked'      => true,
            'selected'     => true,
            'disabled'     => true,
            'readonly'     => true,
        ) );
        return array_merge( $tags, array(
            'input'    => $field,
            'select'   => $field,
            'option'   => array_merge( $common, array(
                'value'    => true,
                'selected' => true,
            ) ),
            'textarea' => $field,
            'button'   => $field,
            'label'    => array_merge( $common, array(
                'for' => true,
            ) ),
        ) );
    }

    /**
     * Table Tennis の大会カスタム投稿タイプ名を返す。
     * 旧 sposcor_tournament_post_type_name() を Table Tennis 用に置換。
     *
     * @return string
     */
    function sposcor_table_tennis_tournament_post_type_name() {
        return 'sposcor_ttn_t';
    }

    /**
     * 登録済みの Table Tennis config を返す。
     *
     * 管理画面 CSS のスコープ生成など、$config が手元に無い文脈から参照するためのもの。
     *
     * @return array 見つからなければ空配列。
     */
    function sposcor_table_tennis_config() {
        global $sposcor_configs;
        if ( isset( $sposcor_configs['table_tennis'] ) && is_array( $sposcor_configs['table_tennis'] ) ) {
            return $sposcor_configs['table_tennis'];
        }
        return array();
    }

    /**
     * 管理画面用 CSS のセレクタを、この競技の編集画面だけに限定する。
     *
     * SPOSCOR は複数競技のプラグインが同時に有効化される前提だが、共通 UI のクラス名
     * （.bsc-highlight-row 等）は競技間で共有している。列構成など競技ごとに異なる値を
     * そのまま出力すると、後に出力された競技の定義が全競技に適用されてしまう。
     * どちらが後になるかはプラグインの読み込み順に依存するため、環境やバージョンで
     * 表示が変わるという不安定な状態になる（実際に Freemius SDK の更新で順序が変わり
     * パデルの 6 列レイアウトに野球の 5 列定義が適用される事象が発生した）。
     *
     * WordPress は投稿編集画面の <body> に post-type-{CPT名} クラスを付与するため、
     * それを前置してスコープを切れば、クラス名を競技ごとに分ける必要がない。
     * 競技が増えても、この関数を通すだけで衝突しない。
     *
     * @param string $css   セレクタ{宣言} の並び。@media ブロックも可。
     * @param array  $config 競技 config。
     * @return string スコープ付きの CSS。
     */
    function sposcor_table_tennis_scope_admin_css(  $css, array $config  ) {
        if ( !is_string( $css ) || '' === $css ) {
            return '';
        }
        if ( !function_exists( 'sposcor_post_type_name' ) || empty( $config ) ) {
            // config が取れない場合はスコープを付けない（従来どおりの挙動）。
            return $css;
        }
        $scope = 'body.post-type-' . sposcor_post_type_name( $config );
        // @media ブロックは中身だけを再帰的に処理する。
        $out = '';
        $offset = 0;
        while ( preg_match(
            '/@media[^{]*\\{/',
            $css,
            $m,
            PREG_OFFSET_CAPTURE,
            $offset
        ) ) {
            $at_start = $m[0][1];
            $open = $at_start + strlen( $m[0][0] );
            // 対応する閉じ括弧を探す
            $depth = 1;
            $i = $open;
            $len = strlen( $css );
            while ( $i < $len && $depth > 0 ) {
                if ( '{' === $css[$i] ) {
                    $depth++;
                } elseif ( '}' === $css[$i] ) {
                    $depth--;
                }
                $i++;
            }
            $inner = substr( $css, $open, $i - $open - 1 );
            $out .= sposcor_table_tennis_scope_admin_css_rules( substr( $css, $offset, $at_start - $offset ), $scope );
            $out .= $m[0][0] . sposcor_table_tennis_scope_admin_css_rules( $inner, $scope ) . '}';
            $offset = $i;
        }
        $out .= sposcor_table_tennis_scope_admin_css_rules( substr( $css, $offset ), $scope );
        return $out;
    }

    /**
     * @media を含まない CSS 断片の各セレクタにスコープを前置する。
     *
     * @param string $css   CSS 断片。
     * @param string $scope 前置するセレクタ。
     * @return string
     */
    function sposcor_table_tennis_scope_admin_css_rules(  $css, $scope  ) {
        if ( '' === trim( (string) $css ) ) {
            return (string) $css;
        }
        return preg_replace_callback( '/([^{}]+)\\{([^{}]*)\\}/', function ( $m ) use($scope) {
            $selectors = array_map( 'trim', explode( ',', $m[1] ) );
            $scoped = array();
            foreach ( $selectors as $sel ) {
                if ( '' === $sel ) {
                    continue;
                }
                $scoped[] = $scope . ' ' . $sel;
            }
            return implode( ',', $scoped ) . '{' . $m[2] . '}';
        }, $css );
    }

    /**
     * Table Tennis の Pro 機能可否判定。Freemius の can_use_premium_code() を利用。
     * 旧 sposcor_can() の Table Tennis 用実装。
     *
     * @param string $feature 判定する機能名（現状は用途区別なし・Pro なら全機能可）
     * @return bool
     */
    function sposcor_table_tennis_can(  $feature = ''  ) {
        if ( !function_exists( 'sposcor_table_tennis_fs' ) ) {
            return false;
        }
        $fs = sposcor_table_tennis_fs();
        return method_exists( $fs, 'can_use_premium_code' ) && $fs->can_use_premium_code();
    }

    function sposcor_table_tennis_version_flush() {
        $stored_ver = get_option( 'sposcor_table_tennis_version', '0' );
        $current_ver = ( defined( 'SPOSCOR_TABLE_TENNIS_VERSION' ) ? SPOSCOR_TABLE_TENNIS_VERSION : '1.0.0' );
        if ( version_compare( $stored_ver, $current_ver, '<' ) ) {
            flush_rewrite_rules();
            update_option( 'sposcor_table_tennis_version', $current_ver );
        }
    }

    /**
     * Core の案内を出す画面：プラグイン一覧と SPOSCOR の画面だけ（ガイドライン 11）。
     */
    function sposcor_table_tennis_notice_screen() {
        $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
        if ( !$screen ) {
            return false;
        }
        if ( in_array( $screen->id, array('plugins', 'plugins-network'), true ) ) {
            return true;
        }
        return is_string( $screen->post_type ) && strpos( $screen->post_type, 'sposcor' ) === 0 || strpos( (string) $screen->id, 'sposcor' ) !== false;
    }

    function sposcor_table_tennis_core_missing_notice() {
        if ( !current_user_can( 'install_plugins' ) ) {
            return;
        }
        if ( !sposcor_table_tennis_notice_screen() ) {
            return;
        }
        $core_slug = 'sposcor-core';
        $core_path = $core_slug . '/' . $core_slug . '.php';
        $is_installed = file_exists( WP_PLUGIN_DIR . '/' . $core_path );
        if ( $is_installed ) {
            $action_url = wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . urlencode( $core_path ) ), 'activate-plugin_' . $core_path );
            $action_label = __( 'Activate SPOSCOR Core', 'sposcor-table-tennis' );
        } else {
            $action_url = self_admin_url( 'plugin-install.php?s=sposcor-core&tab=search&type=term' );
            $action_label = __( 'Install SPOSCOR Core', 'sposcor-table-tennis' );
        }
        ?>
    <div class="notice notice-error is-dismissible">
        <p>
            <strong>Table Tennis SPOSCOR:</strong>
            <?php 
        echo esc_html__( 'This plugin requires the "SPOSCOR Core" plugin to function.', 'sposcor-table-tennis' );
        ?>
        </p>
        <p>
            <a href="<?php 
        echo esc_url( $action_url );
        ?>" class="button button-primary">
                <?php 
        echo esc_html( $action_label );
        ?>
            </a>
        </p>
    </div>
    <?php 
    }

    function sposcor_table_tennis_on_activation() {
        if ( !defined( 'SPOSCOR_CORE_LOADED' ) ) {
            return;
        }
        global $sposcor_configs;
        if ( !empty( $sposcor_configs ) ) {
            foreach ( $sposcor_configs as $config ) {
                if ( function_exists( 'sposcor_register_post_type' ) ) {
                    sposcor_register_post_type( $config );
                }
            }
        }
        flush_rewrite_rules();
    }

    function sposcor_table_tennis_on_deactivation() {
        flush_rewrite_rules();
    }

    function sposcor_table_tennis_init() {
        if ( !defined( 'SPOSCOR_CORE_LOADED' ) ) {
            add_action( 'admin_notices', 'sposcor_table_tennis_core_missing_notice' );
            return;
        }
        // Pro：同梱の翻訳を読み込む（config.php の翻訳済みラベルより前に）。Free 版には無いファイル。
        if ( file_exists( plugin_dir_path( __FILE__ ) . 'sports/table_tennis/i18n-pro.php' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/i18n-pro.php';
            sposcor_table_tennis_load_pro_translations();
        }
        $bsc_config_file = plugin_dir_path( __FILE__ ) . 'sports/table_tennis/config.php';
        if ( !is_file( $bsc_config_file ) ) {
            return;
        }
        $bsc_config = (include $bsc_config_file);
        if ( !is_array( $bsc_config ) ) {
            return;
        }
        $bsc_config['plugin_dir'] = plugin_dir_path( __FILE__ );
        $bsc_config['plugin_url'] = plugin_dir_url( __FILE__ );
        $bsc_config['bundled_core_version'] = ( defined( 'SPOSCOR_CORE_VERSION' ) ? SPOSCOR_CORE_VERSION : '1.0.0' );
        // Pro 版のときは Core の設定ページを無効化し、Table Tennis Pro のフル設定画面
        // （テーマ＋色・サイズ＋プレビュー＋プリセット）に置き換える。Free 版は Core の設定画面のまま。
        // フル設定画面（shared/settings.php）が同梱されているビルドでは、Core の簡易
        // 設定ページを無効化してフル設定画面に置き換える。無料版にはこのファイルが
        // 含まれないため、Core の設定画面がそのまま使われる（ライセンス判定は行わない）。
        //
        // 各競技のビルドはその競技のライセンス状況をそのまま反映するため、自分のフォルダを
        // 見るだけで競技ごとの正しい判定になる。他競技の Pro が shared/ を提供していても、
        // この競技が Free ビルドならフル設定画面は出さない。
        $bsc_config['hide_settings_page'] = file_exists( plugin_dir_path( __FILE__ ) . 'shared/settings.php' );
        sposcor_core_init( $bsc_config );
        // ── 共通（スポーツ非依存）レイヤー ──
        // 全競技の候補から最良の shared/ を1つ選んで読み込む（詳細は
        // sposcor_select_shared_layer() のコメントを参照）。
        sposcor_load_shared_layer();
        // ── 卓球固有ファイル（各プラグインが自前で読み込む） ──
        require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/meta-boxes.php';
        require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/shortcode-render.php';
        require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/standings-filter.php';
        require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/obs-filters.php';
        // Pro：OBS URL メタボックス（@fs_premium_only で Free 版からは除外されるため file_exists で保護）
        if ( file_exists( plugin_dir_path( __FILE__ ) . 'sports/table_tennis/obs-urls-meta-box-pro.php' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/obs-urls-meta-box-pro.php';
        }
        // Pro：大会エントリー（一括ペースト）。同じく Free 版からは除外される。
        if ( file_exists( plugin_dir_path( __FILE__ ) . 'sports/table_tennis/entries-pro.php' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/entries-pro.php';
        }
        // Pro：チーム管理（シーズンごとのメンバー表）。同じく Free 版からは除外される。
        if ( file_exists( plugin_dir_path( __FILE__ ) . 'sports/table_tennis/teams-pro.php' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/teams-pro.php';
        }
        // Pro：チームのシーズンスタッツ（エクセルなどで集計した表を貼るだけ）。同じく Free 版からは除外される。
        if ( file_exists( plugin_dir_path( __FILE__ ) . 'sports/table_tennis/season-stats-pro.php' ) ) {
            require_once plugin_dir_path( __FILE__ ) . 'sports/table_tennis/season-stats-pro.php';
        }
        add_action( 'init', 'sposcor_table_tennis_version_flush', 99 );
    }

    // ═══════════════════════════════════════════════════════════
    // フック登録
    // ═══════════════════════════════════════════════════════════
    // WP 6.7 以降、init より前に翻訳関数を呼ぶと _load_textdomain_just_in_time の
    // 「too early」通知が出る。sports/table_tennis/config.php は翻訳済みラベルを含む配列を
    // 返すため、読み込み自体を init まで遅らせる。Core 側の登録処理は did_action('init')
    // を見て分岐する作り（post-type.php）で、init:0 から呼んでも取りこぼしはない。
    // 3 競技でフックを揃えることで、shared/ の選択処理がどの競技から走っても同じ結果になる。
    add_action( 'init', 'sposcor_table_tennis_init', 0 );
    register_activation_hook( __FILE__, 'sposcor_table_tennis_on_activation' );
    register_deactivation_hook( __FILE__, 'sposcor_table_tennis_on_deactivation' );
}
// end if ( ! function_exists( 'sposcor_table_tennis_init' ) )