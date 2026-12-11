<?php
/**
 * Table Tennis SPOSCOR — 管理画面メタボックス（野球専用UI）
 * コアの共通処理 + 野球固有のフィールドを実装。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

// ─── メタボックス登録 ────────────────────────────────────────
// v5.14.0〜：10個のメタボックスを3個に統合
//   1. 試合データ（タブUI内包：試合情報・チーム・スコアボード・スタメン・表示設定）
//   2. OBS配信（配信URLのみ）
//   3. ショートコード
// 保存済み設定の section_order が「highlights 除外時代」の古い値だと、
// config でハイライトを復活させても Settings 一覧に出ない。保存データを一度だけ補正する。
add_action( 'admin_init', function() {
    $key   = 'sposcor_settings_table_tennis';
    $saved = get_option( $key, null );
    if ( ! is_array( $saved ) || empty( $saved['section_order'] ) || ! is_array( $saved['section_order'] ) ) {
        return; // 未保存 → デフォルト（highlights 含む）が使われるので補正不要
    }
    if ( in_array( 'highlights', $saved['section_order'], true ) ) {
        return; // 既に含まれている
    }
    $saved['section_order'][] = 'highlights';
    if ( ! isset( $saved['section_visible'] ) || ! is_array( $saved['section_visible'] ) ) {
        $saved['section_visible'] = array();
    }
    if ( ! isset( $saved['section_visible']['highlights'] ) ) {
        $saved['section_visible']['highlights'] = 1;
    }
    update_option( $key, $saved );
} );

add_action( 'add_meta_boxes', function() {
    global $sposcor_configs;
    $config    = $sposcor_configs['table_tennis'] ?? [];
    if ( empty($config) ) return;

    $post_type = sposcor_post_type_name( $config );
    $td        = $config['text_domain'];

    $boxes = [
        ['sposcor-match-data', __('Match Data', 'sposcor-table-tennis' ), 'sposcor_meta_match_data_table_tennis', 'high'],
        ['sposcor-shortcode',  __('Shortcode', 'sposcor-table-tennis' ), 'sposcor_table_tennis_meta_shortcode',      'high'],
    ];

    // v6.1.20：OBS URL メタボックスは Pro 機能（obs-urls-meta-box-pro.php に分離）
    if ( function_exists( 'sposcor_table_tennis_meta_obs_urls' ) ) {
        $boxes[] = ['sposcor-obs-stream', __( 'OBS Stream', 'sposcor-table-tennis' ), 'sposcor_table_tennis_meta_obs_urls', 'high'];
    }

    foreach ( $boxes as [$id, $label, $cb, $priority] ) {
        add_meta_box( $id, $label, $cb, $post_type, 'normal', $priority );
    }
});

// ─── 試合データメタボックス（タブUIラッパー） ─────────────────
// 各タブパネル内で既存のレンダリング関数を呼ぶ方式（既存関数は無変更）
function sposcor_meta_match_data_table_tennis( $post ) {
    $td = 'sposcor-table-tennis';

    // nonce を明示的に出力（既存の gameinfo / count 内 nonce と重複してもOK）
    wp_nonce_field( 'sposcor_save_table_tennis', 'sposcor_save_nonce' );

    // タブ定義（順序固定：試合情報 → チーム → スコアボード → スタメン → 表示設定）
    // ラベルは既存の翻訳キーを再利用（v5.14.0でMatch Dataのみ新規追加）
    $tabs = [
        'info'    => __('Game Info', 'sposcor-table-tennis' ),  // 試合情報
        'team'    => __('Player Settings', 'sposcor-table-tennis' ),  // 選手設定
        'score'   => __('Scoreboard', 'sposcor-table-tennis' ),  // スコアボード
        'display' => __('Display Settings', 'sposcor-table-tennis' ),  // 表示設定
    ];
    $default_tab = 'info';
    ?>
    <div class="sposcor-metabox-tabs">

        <div class="sposcor-tabs" role="tablist">
            <?php foreach ( $tabs as $key => $label ): ?>
                <button type="button"
                        class="sposcor-tab<?php echo esc_attr( $key === $default_tab ? ' active' : '' ); ?>"
                        data-tab="<?php echo esc_attr($key); ?>"
                        role="tab"><?php echo esc_html($label); ?></button>
            <?php endforeach; ?>
        </div>

        <?php
        // 各タブのアコーディオンヘッダー（SP時のみ表示）＋ パネル
        $render_panel = function( $key, $label, $renderer, $is_default ) use ( $post ) {
            $active = $is_default ? ' active' : '';
            ?>
            <div class="sposcor-acc-head<?php echo esc_attr( $active ); ?>" data-target="<?php echo esc_attr($key); ?>">
                <span><?php echo esc_html($label); ?></span>
                <span class="sposcor-acc-arrow">▾</span>
            </div>
            <div class="sposcor-tab-panel<?php echo esc_attr( $active ); ?>" data-panel="<?php echo esc_attr($key); ?>" role="tabpanel">
                <?php $renderer( $post ); ?>
            </div>
            <?php
        };

        // 試合情報
        $render_panel( 'info', $tabs['info'], 'sposcor_table_tennis_meta_gameinfo', true );

        // チーム
        $render_panel( 'team', $tabs['team'], 'sposcor_table_tennis_meta_teams', false );

        // スコアボード（Set エンジンの静的グリッド）
        ?>
        <div class="sposcor-acc-head" data-target="score">
            <span><?php echo esc_html($tabs['score']); ?></span>
            <span class="sposcor-acc-arrow">▾</span>
        </div>
        <div class="sposcor-tab-panel" data-panel="score" role="tabpanel">
            <div class="sposcor-section">
                <h4 class="sposcor-section-title"><?php echo esc_html__('Scoreboard', 'sposcor-table-tennis' ); ?></h4>
                <?php sposcor_table_tennis_meta_scoreboard( $post ); ?>
            </div>
        </div>
        <?php


        // 表示設定
        $render_panel( 'display', $tabs['display'], 'sposcor_table_tennis_meta_display', false );
        ?>

    </div>
    <?php
}

// ─── ショートコード表示 ───────────────────────────────────────

function sposcor_table_tennis_meta_shortcode( $post ) {
    $td  = 'sposcor-table-tennis';
    $id  = $post->ID;
    $sc1 = '[sposcor_scorecard id="' . $id . '" sport="table_tennis"]';
    // page= は廃止（Core 1.2.3）。結果カードの「詳細」は常にこの試合のページへ。
    $sc2 = '[sposcor_result id="' . $id . '" sport="table_tennis"]';
    ?>
    <p style="font-size:0.8125rem;color:#64748B;margin:0 0 12px;line-height:1.6;">
        <?php echo esc_html__( 'Copy this shortcode and paste it into a post or page to embed the scorecard.', 'sposcor-table-tennis' ); ?>
    </p>
    <div class="bsc-shortcode-wrap">
        <div class="bsc-shortcode-item">
            <div class="bsc-sc-label">📊 <?php echo esc_html__( 'Full Scorecard', 'sposcor-table-tennis' ); ?></div>
            <code onclick="navigator.clipboard&&navigator.clipboard.writeText(this.textContent).then(()=>{this.style.background='#D1FAE5';setTimeout(()=>this.style.background='',1200);})" title="<?php echo esc_attr__( 'Click to copy', 'sposcor-table-tennis' ); ?>">
                <?php echo esc_html($sc1); ?>
            </code>
            <p class="bsc-sc-note">📋 <?php echo esc_html__( 'Click to copy', 'sposcor-table-tennis' ); ?></p>
        </div>
        <div class="bsc-shortcode-item">
            <div class="bsc-sc-label">📦 <?php echo esc_html__( 'Compact Result (with link)', 'sposcor-table-tennis' ); ?></div>
            <code onclick="navigator.clipboard&&navigator.clipboard.writeText(this.textContent).then(()=>{this.style.background='#D1FAE5';setTimeout(()=>this.style.background='',1200);})" title="<?php echo esc_attr__( 'Click to copy', 'sposcor-table-tennis' ); ?>">
                <?php echo esc_html($sc2); ?>
            </code>
            <p class="bsc-sc-note">📋 <?php echo esc_html__( 'Click to copy', 'sposcor-table-tennis' ); ?></p>
        </div>
    </div>
    <?php
}

// ─── 試合ごとのセクション表示設定 ─────────────────────────────
function sposcor_table_tennis_meta_display( $post ) {
    global $sposcor_configs;
    $config   = $sposcor_configs['table_tennis'] ?? [];
    $td       = 'sposcor-table-tennis';
    $d        = sposcor_get_meta( $post->ID );

    // 試合固有の設定を取得（未設定なら設定ページのデフォルトを使用）
    $game_sections = isset( $d['game_sections'] ) ? (array) $d['game_sections'] : null;
    $game_order    = isset( $d['game_section_order'] ) ? (array) $d['game_section_order'] : null;

    // デフォルト（設定ページの値）
    $s          = sposcor_get_settings( $config );
    $def_order   = $s['section_order']   ?? sposcor_default_section_order( $config );
    $def_visible = $s['section_visible'] ?? array_fill_keys( sposcor_default_section_order( $config ), 1 );

    // 試合固有 or デフォルト
    $order   = $game_order   ?? $def_order;
    $visible = $game_sections ?? $def_visible;

    $sections = sposcor_all_sections( $config );
    // 保存済み順序に無い新セクション（highlights 等）を追記（表示漏れ防止）
    foreach ( array_keys( $sections ) as $sk ) {
        if ( ! in_array( $sk, (array) $order, true ) ) { $order[] = $sk; }
    }
    $use_custom = isset( $d['game_sections'] );
    ?>
    <p style="font-size:0.8125rem;color:#64748B;margin:0 0 12px;line-height:1.6;">
        <?php echo esc_html__('Configure display settings for this game only. Leave "Use default" to follow the global settings.', 'sposcor-table-tennis' ); ?>
    </p>

    <!-- デフォルト使用 or カスタム切替 -->
    <div style="display:flex;align-items:center;gap:16px;margin-bottom:14px;padding:10px 14px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:8px;">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.8125rem;font-weight:500;">
            <input type="radio" name="sposcor[game_display_mode]"
                   value="default"
                   id="bsc-display-default"
                   <?php echo esc_html( !$use_custom ? 'checked' : '' ); ?>
                   onchange="document.getElementById('bsc-display-custom-area').style.display='none'">
            <?php echo esc_html__('Use default (follow Settings page)', 'sposcor-table-tennis' ); ?>
        </label>
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-size:0.8125rem;font-weight:500;">
            <input type="radio" name="sposcor[game_display_mode]"
                   value="custom"
                   id="bsc-display-custom"
                   <?php echo esc_html( $use_custom ? 'checked' : '' ); ?>
                   onchange="document.getElementById('bsc-display-custom-area').style.display='block'">
            <?php echo esc_html__('Custom for this game', 'sposcor-table-tennis' ); ?>
        </label>
    </div>

    <!-- カスタム設定エリア -->
    <div id="bsc-display-custom-area" style="display:<?php echo esc_attr( $use_custom ? 'block' : 'none' ); ?>;">
        <p style="font-size:0.8125rem;color:#64748B;margin:0 0 10px;">
            <?php echo esc_html__('Drag to reorder. Check/uncheck to show/hide.', 'sposcor-table-tennis' ); ?>
        </p>
        <div id="bsc-game-section-list" style="display:flex;flex-direction:column;gap:6px;user-select:none;">
            <?php foreach ( $order as $sec_key ):
                if ( !isset($sections[$sec_key]) ) continue;
                $is_visible = $visible[$sec_key] ?? 1;
            ?>
            <div class="bsc-game-sortable"
                 draggable="true"
                 data-key="<?php echo esc_attr($sec_key); ?>"
                 style="display:flex;align-items:center;gap:10px;padding:10px 14px;background:#F8FAFC;border:1px solid #E2E8F0;border-radius:6px;cursor:grab;">
                <span style="color:#94A3B8;font-size:0.8125rem;pointer-events:none;">⠿</span>
                <input type="hidden" class="bsc-game-order-input" name="sposcor[game_section_order][]" value="<?php echo esc_attr($sec_key); ?>">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;flex:1;font-size:0.8125rem;">
                    <input type="checkbox" name="sposcor[game_sections][<?php echo esc_attr( $sec_key ); ?>]" value="1" <?php echo checked($is_visible,1,false); ?>>
                    <span><?php echo esc_html($sections[$sec_key]); ?></span>
                </label>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <?php
    // セクション順序ドラッグ&ドロップ JS（静的）
    static $bsc_section_dnd_added = false;
    if ( ! $bsc_section_dnd_added ) {
        $bsc_section_dnd_added = true;
        wp_add_inline_script( 'sposcor-core-admin',
            '(function(){'
            . 'var list = document.getElementById("bsc-game-section-list");'
            . 'if (!list) return;'
            . 'var dragging = null;'
            . 'list.addEventListener("dragstart", function(e){'
            .   'dragging = e.target.closest(".bsc-game-sortable");'
            .   'if (dragging) { dragging.style.opacity=".5"; e.dataTransfer.effectAllowed="move"; }'
            . '});'
            . 'list.addEventListener("dragend", function(){'
            .   'if (!dragging) return;'
            .   'dragging.style.opacity="1";'
            .   'list.querySelectorAll(".bsc-game-sortable").forEach(function(item){'
            .     'item.querySelector(".bsc-game-order-input").value = item.dataset.key;'
            .     'item.style.borderColor="#E2E8F0"; item.style.background="#F8FAFC";'
            .   '});'
            .   'dragging = null;'
            . '});'
            . 'list.addEventListener("dragover", function(e){'
            .   'e.preventDefault();'
            .   'var target = e.target.closest(".bsc-game-sortable");'
            .   'if (!target || target===dragging) return;'
            .   'list.querySelectorAll(".bsc-game-sortable").forEach(function(i){ i.style.borderColor="#E2E8F0"; i.style.background="#F8FAFC"; });'
            .   'target.style.borderColor="#1D4ED8"; target.style.background="#EFF6FF";'
            .   'var rect=target.getBoundingClientRect();'
            .   'e.clientY < rect.top+rect.height/2'
            .     '? list.insertBefore(dragging, target)'
            .     ': list.insertBefore(dragging, target.nextSibling);'
            . '});'
            . 'list.addEventListener("drop", function(e){ e.preventDefault(); });'
            . '})();'
        );
    }
    ?>
    <?php
}

// ─── 試合情報 ─────────────────────────────────────────────────
function sposcor_table_tennis_meta_gameinfo( $post ) {
    global $sposcor_configs;
    $config    = $sposcor_configs['table_tennis'] ?? [];
    $td        = 'sposcor-table-tennis';
    $post_type = sposcor_post_type_name($config);
    $d         = sposcor_get_meta($post->ID);
    wp_nonce_field('sposcor_save_table_tennis', 'sposcor_save_nonce');

    // URLパラメータから大会IDを自動セット（大会画面の「試合を追加」から来た場合）
    // 紐づく大会名を取得して表示用に準備
    $linked_tournament_name = '';
    $linked_tournament_id   = (int) get_post_meta($post->ID, '_sposcor_tournament_id', true);
    if ( $linked_tournament_id ) {
        $lt = get_post($linked_tournament_id);
        if ( $lt && $lt->post_status !== 'trash' ) {
            $linked_tournament_name = $lt->post_title;
        }
    }

    $statuses   = $config['statuses'] ?? [];
    $weathers   = sposcor_weather_map($config);
    $sb_orders  = [
        'h_top' => __( 'Home on top', 'sposcor-table-tennis' ),
        'v_top' => __('Visitor on top', 'sposcor-table-tennis' ),
    ];
    ?>
    <?php
    // 得点方式。大会に紐づく試合は「大会に従う」、単発の試合は「サイト設定に従う」。
    // 触らなければ上位に追随するので、これ自体がロックの役割を果たす。
    if ( function_exists( 'sposcor_scoring_has_variants' ) && sposcor_scoring_has_variants( $config ) ) :
        $sv_variants = sposcor_scoring_variants( $config );
        $sv_own      = sposcor_scoring_sanitize_key( $d['scoring_variant'] ?? '', $config );
        $sv_tid      = absint( $d['tournament_id'] ?? 0 );
        $sv_inherit  = sposcor_scoring_tournament_key( $sv_tid, $config );
        $sv_from     = $sv_tid
            ? esc_html__( 'Follow the tournament', 'sposcor-table-tennis' )
            : esc_html__( 'Follow the site setting', 'sposcor-table-tennis' );
        $sv_now      = $sv_variants[ $sv_inherit ]['label'] ?? $sv_inherit;

        // すでにスコアが入っている試合は、上位を変えても追随しない。
        $sv_has_score = false;
        foreach ( array( 'set_score_h', 'set_score_v' ) as $sv_k ) {
            foreach ( (array) ( $d[ $sv_k ] ?? array() ) as $sv_v ) {
                if ( intval( $sv_v ) > 0 ) { $sv_has_score = true; break 2; }
            }
        }
    ?>
    <div class="bsc-field" style="margin-bottom:14px;">
        <label><?php echo esc_html__( 'Scoring System', 'sposcor-table-tennis' ); ?></label>
        <select name="sposcor[scoring_variant]">
            <option value=""><?php
                /* translators: %s: name of the scoring system currently inherited */
                echo esc_html( sprintf( __( '%1$s (currently %2$s)', 'sposcor-table-tennis' ), $sv_from, $sv_now ) );
            ?></option>
            <?php foreach ( $sv_variants as $sv_key => $sv ) : ?>
                <option value="<?php echo esc_attr( $sv_key ); ?>" <?php selected( $sv_own, $sv_key ); ?>>
                    <?php echo esc_html( $sv['label'] ?? $sv_key ); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ( '' !== $sv_own && $sv_own !== $sv_inherit ) : ?>
            <p style="margin:8px 0 0;padding:9px 12px;background:#FCF9E8;border-left:4px solid #DBA617;border-radius:0 4px 4px 0;font-size:12px;line-height:1.6;color:#4A3D14;">
                <?php echo esc_html__( 'This match uses a different scoring system from the rest. Standings mix games from both, so keep it in step unless the rules for this match really differ.', 'sposcor-table-tennis' ); ?>
            </p>
        <?php elseif ( '' === $sv_own && $sv_has_score && $sv_tid ) : ?>
            <p style="margin:8px 0 0;padding:9px 12px;background:#EEF4FB;border-left:4px solid #2271B1;border-radius:0 4px 4px 0;font-size:12px;line-height:1.6;color:#1F3B57;">
                <?php echo esc_html__( 'Scores have been entered, so this match keeps its current scoring system even if the tournament changes. Pick one above to change it.', 'sposcor-table-tennis' ); ?>
            </p>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="bsc-grid-3">
        <div class="bsc-field">
            <label><?php echo esc_html__('Date', 'sposcor-table-tennis' ); ?></label>
            <input type="date" name="sposcor[game_date]" value="<?php echo esc_attr($d['game_date']??''); ?>">
        </div>
        <div class="bsc-field">
            <label><?php echo esc_html__('Start Time', 'sposcor-table-tennis' ); ?></label>
            <input type="time" name="sposcor[game_time]" value="<?php echo esc_attr($d['game_time']??'14:00'); ?>">
        </div>
        <div class="bsc-field">
            <label><?php echo esc_html__('Status', 'sposcor-table-tennis' ); ?></label>
            <select name="sposcor[status]">
                <?php foreach ($statuses as $v => $l): ?>
                <option value="<?php echo esc_attr($v); ?>" <?php echo selected($d['status']??'scheduled',$v,false); ?>><?php echo esc_html($l); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="bsc-field">
            <label><?php echo esc_html__('Venue', 'sposcor-table-tennis' ); ?></label>
            <input type="text" name="sposcor[venue]" value="<?php echo esc_attr($d['venue']??''); ?>" placeholder="<?php echo esc_attr__('e.g. Dodger Stadium', 'sposcor-table-tennis' ); ?>">
        </div>
        <div class="bsc-field">
            <label><?php echo esc_html__('Attendance', 'sposcor-table-tennis' ); ?></label>
            <input type="text" name="sposcor[attendance]" value="<?php echo esc_attr($d['attendance']??''); ?>">
        </div>
        <?php if ( $linked_tournament_name ) : ?>
        <div class="bsc-field">
            <label><?php echo esc_html__('Tournament', 'sposcor-table-tennis'); ?></label>
            <div style="display:flex;align-items:center;gap:8px;padding:8px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:6px;">
                <span style="font-size:0.8125rem;font-weight:600;color:#065F46;">🏆 <?php echo esc_html($linked_tournament_name); ?></span>
                <?php
                // Free 版では大会の投稿タイプが登録されないため get_edit_post_link() が null を返す。
                // null を esc_url() に渡すと PHP 8.1 以降で非推奨の警告が出るので、URL があるときだけリンクを出す（shared 1.14.0 と同時の修正）。
                $sposcor_t_edit_url = get_edit_post_link( $linked_tournament_id );
                if ( $sposcor_t_edit_url ) :
                ?>
                <a href="<?php echo esc_url( $sposcor_t_edit_url ); ?>"
                   style="font-size:0.75rem;color:#059669;margin-left:auto;"><?php echo esc_html__('Open Tournament →', 'sposcor-table-tennis'); ?></a>
                <?php endif; ?>
            </div>
        </div>
        <?php else : ?>
        <div class="bsc-field">
            <label><?php echo esc_html__('Season / Tournament Name', 'sposcor-table-tennis' ); ?></label>
            <input type="text" name="sposcor[series]" value="<?php echo esc_attr($d['series']??''); ?>" placeholder="<?php echo esc_attr__( 'e.g. 2026 Spring League', 'sposcor-table-tennis' ); ?>">
        </div>
        <?php endif; ?>


        <div class="bsc-field">
            <label><?php echo esc_html__('Scoreboard Row Order', 'sposcor-table-tennis' ); ?></label>
            <select name="sposcor[scoreboard_order]">
                <?php foreach ($sb_orders as $v => $l): ?>
                <option value="<?php echo esc_attr($v); ?>" <?php echo selected($d['scoreboard_order']??'h_top',$v,false); ?>><?php echo esc_html($l); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="bsc-field">
            <label><?php echo esc_html__('Weather', 'sposcor-table-tennis' ); ?></label>
            <select name="sposcor[weather]">
                <?php foreach ($weathers as $v => $l): ?>
                <option value="<?php echo esc_attr($v); ?>" <?php echo selected($d['weather']??'',$v,false); ?>><?php echo esc_html( $l ); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php
        // ─── 備考（大会連動 / 単独試合 両対応・v5.15.0〜） ───
        // 大会連動の試合は大会の matches[N][note] を優先、なければ試合meta
        $match_note = $d['match_note'] ?? '';
        $linked_tid_meta = (int) get_post_meta($post->ID, '_sposcor_tournament_id', true);
        if ( $linked_tid_meta ) {
            $td_link_meta = get_post_meta($linked_tid_meta, '_sposcor_tournament', true);
            if ( is_array($td_link_meta) && !empty($td_link_meta['matches']) ) {
                foreach ( $td_link_meta['matches'] as $mm_meta ) {
                    if ( intval($mm_meta['game_id'] ?? 0) === $post->ID ) {
                        if ( isset($mm_meta['note']) && $mm_meta['note'] !== '' ) {
                            $match_note = $mm_meta['note'];
                        }
                        break;
                    }
                }
            }
        }
        ?>
        <div class="bsc-field" style="grid-column:1/-1;">
            <label><?php echo esc_html__('Match Note', 'sposcor-table-tennis' ); ?></label>
            <input type="text" name="sposcor[match_note]" value="<?php echo esc_attr($match_note); ?>"
                   placeholder="<?php echo esc_attr__('e.g. MCM 30 min before, rain or shine', 'sposcor-table-tennis' ); ?>">
            <?php if ( $linked_tid_meta ): ?>
            <p style="margin:4px 0 0;font-size:0.75rem;color:#64748B;">
                <?php echo esc_html__('Note: This field syncs with the tournament match card.', 'sposcor-table-tennis' ); ?>
            </p>
            <?php endif; ?>
        </div>
    </div>
    <?php
    // 拡張用：Pro の機能（試合のリンクボタンなど）が試合情報タブの最後に欄を足す。
    do_action( 'sposcor_game_info_after', $post, $config );
}

// ─── チーム設定 ───────────────────────────────────────────────
function sposcor_table_tennis_meta_teams( $post ) {
    global $sposcor_configs;
    $config = $sposcor_configs['table_tennis'] ?? [];
    $td     = 'sposcor-table-tennis';
    $d      = sposcor_get_meta($post->ID);

    $team_colors = [
        // 基本色
        '#1E40AF', // 青
        '#DC2626', // 赤
        '#16A34A', // 緑
        '#D97706', // オレンジ
        '#7C3AED', // 紫
        '#0F766E', // ティール
        '#DB2777', // ピンク
        '#0E7490', // シアン
        // 拡張色
        '#1E3A8A', // 紺
        '#92400E', // 茶
        '#065F46', // 深緑
        '#701A75', // 深紫
        '#7F1D1D', // エンジ
        '#1C1917', // 黒
        '#374151', // チャコール
        '#6B7280', // グレー
        '#9CA3AF', // ライトグレー
        '#F59E0B', // 金
        '#FFFFFF', // 白
        '#0F172A', // 最深紺
    ];
    $emoji_presets = ['🏓','🏆','⭐','🔥','💪','🦁','🐯','🦅','🐻','🦊','🌊','⚡','🌟','🍀','🎯','🏅','👑'];

    $team_labels   = $config['teams']['labels'] ?? ['h'=>'Home','v'=>'Visitor'];

    foreach (['h','v'] as $key):
        // v6.0.5：チーム名 > 略称 > デフォルトラベル の優先順位で動的表示
        $entered_name = trim($d[$key.'_name'] ?? '');
        $entered_abbr = trim($d[$key.'_abbr'] ?? '');
        $label = $entered_name !== '' ? $entered_name : ( $entered_abbr !== '' ? $entered_abbr : ( $team_labels[$key] ?? $key ) );
        $cur_emoji = $d[$key.'_emoji'] ?? '🏓';
        $cur_logo  = $d[$key.'_logo_id'] ?? '';
        $logo_url  = $cur_logo ? wp_get_attachment_image_url($cur_logo,'thumbnail') : '';
    ?>
    <div class="bsc-team-block">
        <h4><?php echo esc_html( $key === 'h' ? __( 'Pair 1', 'sposcor-table-tennis' ) : __( 'Pair 2', 'sposcor-table-tennis' ) ); ?></h4>
        <?php
        // Pro：登録済みチームから選ぶ（sports/table_tennis/teams-pro.php）。Free 版では何も出ない。
        do_action( 'sposcor_table_tennis_team_picker', $key, $d );

        // ─── 選手（名前＋所属）: パデル＝ペア2名。players_per_side でループ ───
        $sposcor_pps     = intval( $config['players_per_side'] ?? 1 );
        $sposcor_players = isset( $d[$key.'_players'] ) ? (array) $d[$key.'_players'] : [];
        if ( $sposcor_pps >= 1 ) :
        ?>
        <div class="bsc-field" style="margin-top:12px;">
            <label><?php echo esc_html__( 'Players / Affiliation', 'sposcor-table-tennis' ); ?></label>
            <?php for ( $sposcor_pi = 0; $sposcor_pi < $sposcor_pps; $sposcor_pi++ ) :
                $sposcor_pn = $sposcor_players[$sposcor_pi]['name'] ?? '';
                $sposcor_pa = $sposcor_players[$sposcor_pi]['aff'] ?? '';
            ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:6px;">
                <input type="text" name="sposcor[<?php echo esc_attr( $key ); ?>_players][<?php echo intval( $sposcor_pi ); ?>][name]" value="<?php echo esc_attr( $sposcor_pn ); ?>" placeholder="<?php echo esc_attr( sprintf( /* translators: %d: player number */ __( 'Player %d', 'sposcor-table-tennis' ), $sposcor_pi + 1 ) ); ?>">
                <input type="text" name="sposcor[<?php echo esc_attr( $key ); ?>_players][<?php echo intval( $sposcor_pi ); ?>][aff]" value="<?php echo esc_attr( $sposcor_pa ); ?>" placeholder="<?php echo esc_attr__( 'Affiliation (optional)', 'sposcor-table-tennis' ); ?>">
            </div>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <!-- ロゴ：モノグラム / 絵文字 / 画像 -->
        <?php
        $cur_logo_type  = $d[$key.'_logo_type'] ?? ( $cur_logo ? 'image' : 'emoji' );
        // 旧データ互換：tablerはmonoにフォールバック
        if ( $cur_logo_type === 'tabler' || $cur_logo_type === 'mono' ) $cur_logo_type = 'emoji';
        $cur_abbr_val   = $d[$key.'_abbr'] ?? strtoupper(mb_substr($d[$key.'_name']??'',0,3));
        $cur_color_val  = $d[$key.'_color'] ?? ($key==='h'?'#1E40AF':'#F59E0B');
        $tabs = [
            'emoji' => __('Emoji','sposcor-table-tennis'),
            'image' => __('Upload','sposcor-table-tennis'),
        ];
        ?>
        <div class="bsc-field" style="margin-top:10px;">
            <?php $sposcor_show_logo = ! empty( $d[$key.'_show_logo'] ); // デフォルト非表示（スコアボード用） ?>
            <div style="display:flex;gap:40px;align-items:flex-start;flex-wrap:wrap;margin-bottom:10px;">
                <div>
                    <span style="display:block;font-weight:600;font-size:0.75rem;text-transform:uppercase;letter-spacing:.02em;color:#1d2327;margin:0;"><?php echo esc_html__('Team Logo / Icon', 'sposcor-table-tennis' ); ?></span>
                    <div style="display:flex;align-items:center;gap:6px;margin:6px 0 0;">
                        <input type="checkbox" id="sposcor-showlogo-<?php echo esc_attr( $key ); ?>" name="sposcor[<?php echo esc_attr( $key ); ?>_show_logo]" value="1" style="width:16px;height:16px;-webkit-appearance:checkbox;-moz-appearance:checkbox;appearance:checkbox;opacity:1;margin:0;flex-shrink:0;" <?php checked( $sposcor_show_logo ); ?>>
                        <label for="sposcor-showlogo-<?php echo esc_attr( $key ); ?>" style="font-weight:400;font-size:0.8125rem;cursor:pointer;margin:0;"><?php echo esc_html__( 'Show logo on scoreboard', 'sposcor-table-tennis' ); ?></label>
                    </div>
                </div>
                <div>
                    <span style="display:block;font-weight:600;font-size:0.75rem;text-transform:uppercase;letter-spacing:.02em;color:#1d2327;margin:0 0 6px;"><?php echo esc_html__('Team Color','sposcor-table-tennis'); ?></span>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <input type="color" name="sposcor[<?php echo esc_attr( $key ); ?>_color]" id="bsc-color-<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr($d[$key.'_color']??($key==='h'?'#1E40AF':'#F59E0B')); ?>" style="width:44px;height:44px;border-radius:6px;border:1px solid #ddd;cursor:pointer;padding:2px;">
                        <span id="bsc-color-hex-<?php echo esc_attr( $key ); ?>" style="font-size:0.8125rem;color:#6B7280;font-family:monospace;"><?php echo esc_attr($d[$key.'_color']??($key==='h'?'#1E40AF':'#F59E0B')); ?></span>
                    </div>
                </div>
            </div>
            <input type="hidden" name="sposcor[<?php echo esc_attr( $key ); ?>_logo_type]" id="bsc-logo-type-<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr($cur_logo_type); ?>">
            <input type="hidden" name="sposcor[<?php echo esc_attr( $key ); ?>_emoji]"      id="sposcor-emoji-val-<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr($cur_emoji); ?>">
            <input type="hidden" name="sposcor[<?php echo esc_attr( $key ); ?>_logo_id]"    id="sposcor-logo-id-<?php echo esc_attr( $key ); ?>"  value="<?php echo esc_attr($cur_logo); ?>">

            <!-- タブ -->
            <div class="bsc-logo-mode-tabs" id="bsc-tabs-<?php echo esc_attr( $key ); ?>">
                <?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
                <button type="button"
                        class="bsc-logo-tab <?php echo esc_attr( $cur_logo_type===$tab_key?'active':'' ); ?>"
                        id="bsc-tab-<?php echo esc_attr( $key ); ?>-<?php echo esc_attr( $tab_key ); ?>"
                        onclick="bscSwitchLogo('<?php echo esc_attr( $key ); ?>','<?php echo esc_attr( $tab_key ); ?>')">
                    <?php echo esc_html($tab_label); ?>
                </button>
                <?php endforeach; ?>
            </div>

            <!-- プレビュー共通エリア -->
            <div id="bsc-logo-preview-wrap-<?php echo esc_attr( $key ); ?>" style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
                <div id="bsc-logo-live-<?php echo esc_attr( $key ); ?>" style="width:52px;height:52px;border-radius:50%;background:<?php echo esc_attr($cur_color_val); ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;overflow:hidden;border:1px solid #E5E7EB;">
                    <?php if ($cur_logo_type==='image' && $logo_url): ?>
                        <img src="<?php echo esc_url($logo_url); ?>" style="width:100%;height:100%;object-fit:cover;">
                    <?php elseif ($cur_logo_type==='emoji'): ?>
                        <span style="font-size:24px;line-height:1;"><?php echo esc_html($cur_emoji); ?></span>
                    <?php else: ?>
                        <span style="font-size:14px;font-weight:700;color:<?php echo esc_attr( function_exists('sposcor_is_light_color') && sposcor_is_light_color($cur_color_val) ? '#333' : '#fff' ); ?>;"><?php echo esc_html(strtoupper(mb_substr($cur_abbr_val,0,3))); ?></span>
                    <?php endif; ?>
                </div>
                <div style="font-size:0.75rem;color:#9CA3AF;"><?php echo esc_html__('Preview','sposcor-table-tennis'); ?></div>
            </div>

            <!-- パネル：モノグラム -->
            <div id="bsc-panel-mono-<?php echo esc_attr( $key ); ?>" style="display:<?php echo esc_attr( $cur_logo_type==='mono'?'block':'none' ); ?>;">
                <p style="font-size:0.75rem;color:#6B7280;margin:0;"><?php echo esc_html__('The first 3 chars of abbreviation and team color form the logo automatically.', 'sposcor-table-tennis'); ?></p>
            </div>

            <!-- パネル：画像アップロード -->
            <div id="bsc-panel-image-<?php echo esc_attr( $key ); ?>" style="display:<?php echo esc_attr( $cur_logo_type==='image'?'block':'none' ); ?>;">
                <div id="sposcor-logo-preview-<?php echo esc_attr( $key ); ?>">
                    <?php if ($logo_url): ?>
                    <img src="<?php echo esc_url($logo_url); ?>" style="width:64px;height:64px;object-fit:contain;border-radius:50%;border:1px solid #ddd;">
                    <?php else: ?>
                    <div style="width:64px;height:64px;border-radius:50%;background:#f0f0f1;border:1px dashed #ccc;display:flex;align-items:center;justify-content:center;font-size:0.8125rem;color:#999;"><?php echo esc_html__('None', 'sposcor-table-tennis' ); ?></div>
                    <?php endif; ?>
                </div>
                <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;">
                    <button type="button" class="button button-small" onclick="bscOpenMedia('<?php echo esc_attr( $key ); ?>')">📁 <?php echo esc_html__('Select / Upload', 'sposcor-table-tennis' ); ?></button>
                    <button type="button" class="button button-small" onclick="bscRemoveLogo('<?php echo esc_attr( $key ); ?>')"
                            id="sposcor-logo-remove-<?php echo esc_attr( $key ); ?>"
                            style="<?php echo esc_attr( empty($logo_url)?'display:none;':'' ); ?>color:#DC2626;border-color:#FECACA;">
                        ✕ <?php echo esc_html__('Remove', 'sposcor-table-tennis' ); ?>
                    </button>
                </div>
            </div>

            <!-- パネル：絵文字 -->
            <div id="bsc-panel-emoji-<?php echo esc_attr( $key ); ?>" style="display:<?php echo esc_attr( $cur_logo_type==='emoji'?'block':'none' ); ?>;">
                <div style="display:flex;flex-wrap:wrap;gap:4px;max-width:320px;">
                    <?php foreach ($emoji_presets as $em): ?>
                    <span class="bsc-emoji-btn <?php echo esc_attr( $em===$cur_emoji?'active':'' ); ?>"
                          onclick="bscSelectEmoji('<?php echo esc_attr( $key ); ?>','<?php echo esc_attr($em); ?>')"
                          style="font-size:1.25rem;cursor:pointer;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:6px;border:2px solid <?php echo esc_attr( $em===$cur_emoji?'#2271b1':'transparent' ); ?>;">
                        <?php echo esc_html($em); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:8px;display:flex;align-items:center;gap:8px;">
                    <label style="font-size:0.8125rem;white-space:nowrap;"><?php echo esc_html__('Custom:', 'sposcor-table-tennis' ); ?></label>
                    <input type="text" id="sposcor-emoji-input-<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr($cur_emoji); ?>" maxlength="4" style="width:60px;font-size:1rem;text-align:center;" oninput="bscSelectEmoji('<?php echo esc_attr( $key ); ?>',this.value,true)">
                </div>
            </div>

        </div>
    </div>
    <?php endforeach; ?>
    <?php
    // ロゴタブ・絵文字グリッド用スタイル（静的）
    static $bsc_logo_css_added = false;
    if ( ! $bsc_logo_css_added ) {
        $bsc_logo_css_added = true;
        $bsc_logo_css =
            '.bsc-logo-mode-tabs{display:flex;gap:4px;margin-bottom:8px;}'
            . '.bsc-logo-tab{background:#f0f0f1;border:1px solid #dcdcde;border-radius:4px;padding:4px 12px;font-size:0.8125rem;cursor:pointer;}'
            . '.bsc-logo-tab.active{background:#2271b1;color:#fff;border-color:#2271b1;}'
            . '.bsc-emoji-grid{display:flex;flex-wrap:wrap;gap:4px;max-width:320px;}'
            . '.bsc-emoji-btn{font-size:0.8125rem;cursor:pointer;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border-radius:6px;border:2px solid transparent;}'
            . '.bsc-emoji-btn:hover,.bsc-emoji-btn.active{border-color:#2271b1;background:#f0f6fc;}'
        ;
        wp_add_inline_style(
            'sposcor-core-admin',
            sposcor_table_tennis_scope_admin_css( $bsc_logo_css, sposcor_table_tennis_config() )
        );
    }
    ?>
    <?php
    // チームロゴ JS（動的：__() を含むので ob_start で捕まえる）
    ob_start();
    ?>
    const bscMediaFrames={};

    // ─── v6.1.49：明暗判定ヘルパー（白い背景でも略称が見えるように）───
    function bscIsLightColor(hex) {
        hex = String(hex || '').replace('#','');
        if (hex.length === 3) hex = hex[0]+hex[0]+hex[1]+hex[1]+hex[2]+hex[2];
        if (hex.length !== 6) return false;
        var r = parseInt(hex.substr(0,2),16);
        var g = parseInt(hex.substr(2,2),16);
        var b = parseInt(hex.substr(4,2),16);
        var lum = (0.299*r + 0.587*g + 0.114*b) / 255;
        return lum > 0.6;
    }

    // カラースウォッチのクリックイベント（data属性方式）
    document.addEventListener('click', function(e) {
        var swatch = e.target.closest('.bsc-color-swatch');
        if (!swatch) return;
        var color = swatch.dataset.color;
        var team  = swatch.dataset.team;
        if (!color || !team) return;

        // カラー入力に反映
        var input = document.querySelector('[name="sposcor[' + team + '_color]"]');
        if (input) input.value = color;

        // v6.1.49：既存の bscUpdateLogoPreview(team) を呼んで統一処理
        bscUpdateLogoPreview(team);

        // active状態を更新
        var grid = swatch.closest('.bsc-color-grid');
        if (grid) {
            grid.querySelectorAll('.bsc-color-swatch').forEach(function(s) {
                s.classList.remove('active');
                var check = s.querySelector('.bsc-check');
                if (check) { check.style.display = 'none'; }
                s.style.border = s.dataset.color === '#FFFFFF' ? '2px solid #ddd' : '2px solid transparent';
            });
        }
        swatch.classList.add('active');
        var activeCheck = swatch.querySelector('.bsc-check');
        if (activeCheck) {
            var lightColors = ['#FFFFFF','#9CA3AF','#F59E0B'];
            activeCheck.style.color = lightColors.indexOf(color) >= 0 ? '#333' : '#fff';
            activeCheck.style.display = 'flex';
        }
    });

    // ─── ロゴモード切り替え ───────────────────────────────────
    var bscPanels = ['mono','emoji','image'];
    function bscSwitchLogo(team, mode) {
        bscPanels.forEach(function(p) {
            var el = document.getElementById('bsc-panel-'+p+'-'+team);
            if (el) el.style.display = (p === mode) ? 'block' : 'none';
            var tab = document.getElementById('bsc-tab-'+team+'-'+p);
            if (tab) {
                tab.classList.toggle('active', p === mode);
            }
        });
        document.getElementById('bsc-logo-type-'+team).value = mode;
        // 画像モード以外は logo_id をクリア
        if (mode !== 'image') {
            document.getElementById('sposcor-logo-id-'+team).value = '';
        }
        bscUpdateLogoPreview(team);
    }

    // ─── 絵文字選択 ───────────────────────────────────────────
    function bscSelectEmoji(team, emoji, fromInput) {
        if (!emoji) return;
        document.getElementById('sposcor-emoji-val-'+team).value = emoji;
        if (!fromInput) {
            var inp = document.getElementById('sposcor-emoji-input-'+team);
            if (inp) inp.value = emoji;
        }
        var panel = document.getElementById('bsc-panel-emoji-'+team);
        if (panel) {
            panel.querySelectorAll('.bsc-emoji-btn').forEach(function(b) {
                var active = b.textContent.trim() === emoji.trim();
                b.style.borderColor = active ? '#2271b1' : 'transparent';
            });
        }
        bscUpdateLogoPreview(team);
    }

    // ─── ライブプレビュー更新 ─────────────────────────────────
    function bscUpdateLogoPreview(team) {
        var liveEl = document.getElementById('bsc-logo-live-'+team);
        if (!liveEl) return;
        var mode    = document.getElementById('bsc-logo-type-'+team).value;
        var color   = document.querySelector('[name="sposcor['+team+'_color]"]');
        var abbrInp = document.querySelector('[name="sposcor['+team+'_abbr]"]');
        var abbr    = abbrInp ? abbrInp.value.slice(0,3).toUpperCase() : '';
        var bg      = color ? color.value : '#1E40AF';

        // v6.1.49：HEX 表示テキストも同時更新
        var hexLabel = document.getElementById('bsc-color-hex-'+team);
        if (hexLabel) hexLabel.textContent = bg;

        if (mode === 'mono') {
            liveEl.style.background = bg;
            // v6.1.49：背景の明暗で文字色を自動判定（白い背景でも略称が見えるように）
            var textColor = bscIsLightColor(bg) ? '#333' : '#fff';
            liveEl.innerHTML = '<span style="font-size:14px;font-weight:700;color:'+textColor+';letter-spacing:-0.5px;">'+abbr+'</span>';
        } else if (mode === 'emoji') {
            liveEl.style.background = 'transparent';
            var emoji = document.getElementById('sposcor-emoji-val-'+team).value;
            liveEl.innerHTML = '<span style="font-size:28px;">'+emoji+'</span>';
        } else if (mode === 'image') {
            // 画像モード：背景なし（透過PNG対応）
            liveEl.style.background = 'transparent';
            liveEl.style.border = '1px solid #E5E7EB';
            var previewImg = document.querySelector('#sposcor-logo-preview-'+team+' img');
            if (previewImg) {
                liveEl.innerHTML = '<img src="'+previewImg.src+'" style="width:100%;height:100%;object-fit:contain;border-radius:50%;">';
            } else {
                liveEl.innerHTML = '<span style="font-size:10px;color:#9CA3AF;">No image</span>';
            }
        }
        // 画像以外のモードはボーダーをリセット
        if (mode !== 'image') {
            liveEl.style.border = 'none';
        }
    }

    // 略称・カラー変更時もプレビューを更新
    document.addEventListener('input', function(e) {
        var m = (e.target.name||'').match(/sposcor\[([hv])_(?:abbr|color)\]/);
        if (m) bscUpdateLogoPreview(m[1]);
    });
    function bscOpenMedia(team){
        if(!bscMediaFrames[team]){
            bscMediaFrames[team]=wp.media({title:'<?php echo esc_js(__('Select Team Logo','sposcor-table-tennis')); ?>',button:{text:'<?php echo esc_js(__('Use this logo','sposcor-table-tennis')); ?>'},multiple:false,library:{type:'image'}});
            bscMediaFrames[team].on('select',function(){
                const att=bscMediaFrames[team].state().get('selection').first().toJSON();
                const url=att.sizes&&att.sizes.thumbnail?att.sizes.thumbnail.url:att.url;
                document.getElementById('sposcor-logo-id-'+team).value=att.id;
                document.getElementById('sposcor-logo-preview-'+team).innerHTML='<img src="'+url+'" style="width:64px;height:64px;object-fit:contain;border-radius:50%;border:1px solid #ddd;">';
                document.getElementById('sposcor-logo-remove-'+team).style.display='';
                // logo_typeをimageに更新
                var typeInp = document.getElementById('bsc-logo-type-'+team);
                if (typeInp) typeInp.value = 'image';
                bscSwitchLogo(team, 'image');
                bscUpdateLogoPreview(team);
            });
        }
        bscMediaFrames[team].open();
    }
    function bscRemoveLogo(team){
        document.getElementById('sposcor-logo-id-'+team).value='';
        document.getElementById('sposcor-logo-preview-'+team).innerHTML='<div style="width:64px;height:64px;border-radius:50%;background:#f0f0f1;border:1px dashed #ccc;display:flex;align-items:center;justify-content:center;font-size:0.8125rem;color:#999;"><?php echo esc_js(__('None','sposcor-table-tennis')); ?></div>';
        document.getElementById('sposcor-logo-remove-'+team).style.display='none';
        // logo_typeをmonoに戻す
        var typeInp = document.getElementById('bsc-logo-type-'+team);
        if (typeInp) typeInp.value = 'mono';
        bscSwitchLogo(team, 'mono');
        bscUpdateLogoPreview(team);
    }
    <?php
    $bsc_logo_js = ob_get_clean();
    wp_add_inline_script( 'sposcor-core-admin', $bsc_logo_js );
    ?>
    <?php
}

// ─── スコアボード ─────────────────────────────────────────────
// Set エンジンはセット数固定の静的グリッド（admin_scoreboard_fields）を返す。
// 対戦型のような ＋／− ユニットボタンや onclick は無いため、str_replace や
// 追加 JS は不要。エンジンの出力をそのまま wp_kses で通す。
function sposcor_table_tennis_meta_scoreboard( $post ) {
    global $sposcor_configs;
    $config = $sposcor_configs['table_tennis'] ?? [];
    $d      = sposcor_get_meta( $post->ID );
    $engine = sposcor_get_engine( $config );

    $html = method_exists( $engine, 'admin_scoreboard_fields' )
        ? $engine->admin_scoreboard_fields( $d, $config['text_domain'] ?? 'sposcor-table-tennis' )
        : '';
    echo wp_kses( $html, sposcor_table_tennis_allowed_html( 'admin' ) );

    // ※ 入力中の Games 再計算と − / ＋ ボタンは Core 1.1.0 の
    //    Set::admin_scoreboard_fields() が出力する（includes/rally-log.php と対）。
    //    以前はここに set_winner() を写した JS を置いていたが、Core にだけ
    //    score_cap を足したときに 30-29 が数えられない不具合が出たため、
    //    判定は Core の 1 箇所に集約した。ここに再実装しないこと。

    // ハイライト（得点場面の列挙）は廃止した。卓球では点数の並びだけを
    // 残しても情報にならないため、ハイライト枠は試合展開グラフに置き換えている。
    // 入力は上の − / ＋ がそのまま担うので、専用の入力欄は持たない。

    // 関連大会へのリンク（試合が大会に紐づくとき）
    $linked_tournament_id = absint( get_post_meta( $post->ID, '_sposcor_tournament_id', true ) );
    if ( $linked_tournament_id ) {
        $t_post = get_post( $linked_tournament_id );
        if ( $t_post ) {
            ?>
            <div style="display:flex;align-items:center;gap:8px;padding:10px 14px;margin-top:14px;background:#F0FDF4;border:1px solid #BBF7D0;border-radius:6px;">
                <span style="font-size:0.8125rem;font-weight:600;color:#065F46;">🏆 <?php echo esc_html( $t_post->post_title ); ?></span>
                <?php
                // Free 版では大会の投稿タイプが登録されないため get_edit_post_link() が null を返す。
                // null を esc_url() に渡すと PHP 8.1 以降で非推奨の警告が出るので、URL があるときだけリンクを出す（shared 1.14.0 と同時の修正）。
                $sposcor_t_edit_url = get_edit_post_link( $linked_tournament_id );
                if ( $sposcor_t_edit_url ) :
                ?>
                <a href="<?php echo esc_url( $sposcor_t_edit_url ); ?>"
                   style="font-size:0.8125rem;color:#059669;margin-left:auto;font-weight:600;text-decoration:none;"><?php echo esc_html__( 'Open Tournament →', 'sposcor-table-tennis' ); ?></a>
                <?php endif; ?>
            </div>
            <?php
        }
    }
}

// ─── データ保存 ───────────────────────────────────────────────
add_action( 'save_post', function( $post_id ) {
    // REST API・ゴミ箱移動・自動保存・AJAX時はスキップ
    if ( defined('REST_REQUEST') && REST_REQUEST ) return;
    if ( defined('DOING_AUTOSAVE') && DOING_AUTOSAVE ) return;
    if ( defined('DOING_AJAX') && DOING_AJAX ) return;
    if ( wp_is_post_revision( $post_id ) ) return;

    // nonceがない場合はスキップ（ゴミ箱移動・クイック編集等）
    if ( ! isset($_POST['sposcor_save_nonce']) ) return;
    if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sposcor_save_nonce'] ) ), 'sposcor_save_table_tennis' ) ) return;

    global $sposcor_configs;
    $config = $sposcor_configs['table_tennis'] ?? [];
    if ( empty($config) ) return;

    $post_type = sposcor_post_type_name($config);
    if ( get_post_type($post_id) !== $post_type ) return;
    if ( ! current_user_can('edit_post', $post_id) ) return;

    $raw  = isset( $_POST['sposcor'] ) ? map_deep( wp_unslash( $_POST['sposcor'] ), 'sanitize_text_field' ) : [];
    $safe = [];

    // 共通テキストフィールド
    $text_fields = [
        'game_date','game_time','status','venue','attendance','series','scoreboard_order','weather',
        'h_name','h_abbr','h_color','v_name','v_abbr','v_color',
        'match_note',
    ];
    foreach ($text_fields as $f) {
        $safe[$f] = isset($raw[$f]) ? sanitize_text_field($raw[$f]) : '';
    }

    // ロゴID・ロゴタイプ・絵文字
    $safe['h_logo_id']      = absint($raw['h_logo_id'] ?? 0);
    $safe['v_logo_id']      = absint($raw['v_logo_id'] ?? 0);
    $valid_logo_types = ['mono','emoji','image'];
    $safe['h_logo_type'] = in_array($raw['h_logo_type']??'', $valid_logo_types) ? $raw['h_logo_type'] : 'emoji';
    $safe['v_logo_type'] = in_array($raw['v_logo_type']??'', $valid_logo_types) ? $raw['v_logo_type'] : 'emoji';
    $safe['h_emoji']     = sanitize_text_field($raw['h_emoji'] ?? '');
    $safe['v_emoji']     = sanitize_text_field($raw['v_emoji'] ?? '');

    // 選手（名前＋所属）: players_per_side ぶんループ（将来 1/2 切替）
    $sposcor_pps = intval( $config['players_per_side'] ?? 1 );
    foreach ( ['h','v'] as $t ) {
        $safe[$t.'_players'] = [];
        $rawp = isset( $raw[$t.'_players'] ) ? (array) $raw[$t.'_players'] : [];
        for ( $i = 0; $i < $sposcor_pps; $i++ ) {
            $safe[$t.'_players'][$i] = [
                'name' => sanitize_text_field( $rawp[$i]['name'] ?? '' ),
                'aff'  => sanitize_text_field( $rawp[$i]['aff'] ?? '' ),
            ];
        }
    }

    // 略称は廃止。スコアボード後方互換のため選手1の名前から自動生成。ロゴ表示/非表示も保存。
    foreach ( ['h','v'] as $t ) {
        if ( empty( $safe[$t.'_abbr'] ) ) {
            $p1 = trim( $safe[$t.'_players'][0]['name'] ?? '' );
            $safe[$t.'_abbr'] = ( $p1 !== '' ) ? mb_substr( $p1, 0, 8 ) : '';
        }
        $safe[$t.'_show_logo'] = ! empty( $raw[$t.'_show_logo'] ) ? 1 : 0;
    }

    // 得点方式。'' は上位に従う。
    if ( function_exists( 'sposcor_scoring_sanitize_key' ) ) {
        $safe['scoring_variant'] = sposcor_scoring_sanitize_key( $raw['scoring_variant'] ?? '', $config );
        // スコアが入る前に、いま適用される方式を焼き付けておく。
        // これがあると、あとで大会の方式を変えても入力済みの試合が巻き込まれない。
        if ( '' === $safe['scoring_variant'] ) {
            $safe['scoring_variant_locked'] = sposcor_scoring_tournament_key(
                absint( $safe['tournament_id'] ?? 0 ), $config );
        }
    }

    // スコア（エンジン委譲）
    $engine = sposcor_get_engine($config);
    // ハイライト（得点場面の列挙）は廃止。ハイライト枠は試合展開グラフに置き換えた。
    // ラリー列の保存は Core の Set エンジンが行う（includes/rally-log.php）。
    // 旧データが残っている試合のために、キー自体は空配列で維持しておく。
    $safe['highlights'] = array();

    $safe   = array_merge($safe, $engine->sanitize($raw));


    // 試合ごとのセクション表示設定を保存
    $display_mode = sanitize_text_field( $raw['game_display_mode'] ?? 'default' );
    if ( $display_mode === 'custom' ) {
        // セクション順
        $safe['game_section_order'] = isset( $raw['game_section_order'] )
            ? array_map( 'sanitize_key', (array) $raw['game_section_order'] )
            : sposcor_default_section_order( $config );

        // セクション表示ON/OFF
        $all_keys = sposcor_default_section_order( $config );
        $safe['game_sections'] = [];
        foreach ( $all_keys as $k ) {
            $safe['game_sections'][$k] = isset( $raw['game_sections'][$k] ) ? 1 : 0;
        }
    } else {
        // デフォルト使用 → 試合固有設定を削除
        unset( $safe['game_sections'] );
        unset( $safe['game_section_order'] );
    }

    sposcor_save_meta($post_id, $safe);

    // ─── 試合保存後：大会データを同期 ────────────────────────
    $tournament_id = (int) get_post_meta($post_id, '_sposcor_tournament_id', true);
    if ( $tournament_id ) {
        $engine  = sposcor_get_engine($config);
        $h_total = method_exists($engine,'total_score') ? $engine->total_score($safe,'h') : 0;
        $v_total = method_exists($engine,'total_score') ? $engine->total_score($safe,'v') : 0;

        $t_data = get_post_meta($tournament_id, '_sposcor_tournament', true);
        if ( ! is_array($t_data) ) $t_data = [];

        $changed = false;

        // ─ 1. matchesのスコア・チームカラーを同期 ────────────
        $su_h = array_filter( array_merge( (array) ( $safe['set_score_h'] ?? [] ), (array) ( $safe['set_score_v'] ?? [] ) ), function ( $v ) { return intval( $v ) > 0; } );
        if ( !empty($t_data['matches']) ) {
            $h_color_m = sanitize_hex_color($safe['h_color'] ?? '') ?: '';
            $v_color_m = sanitize_hex_color($safe['v_color'] ?? '') ?: '';
            // 大会カードの上段に出る名前。パデルはチーム略称ではなくペア表記を使う。
            // （h_abbr は選手1名の8文字切り＝"Mateo Ru" になるため、そのままだと読めない）
            $h_abbr_m  = function_exists( 'sposcor_table_tennis_pair_label' ) ? sposcor_table_tennis_pair_label( $safe, 'h' ) : trim($safe['h_abbr'] ?? '');
            $v_abbr_m  = function_exists( 'sposcor_table_tennis_pair_label' ) ? sposcor_table_tennis_pair_label( $safe, 'v' ) : trim($safe['v_abbr'] ?? '');
            // 下段には所属を出す（選手の所属。両者同じなら1つ、違えば「/」で連結）
            $sposcor_ttn_aff = function( $side ) use ( $safe ) {
                $players = isset( $safe[$side.'_players'] ) ? (array) $safe[$side.'_players'] : array();
                $affs = array();
                foreach ( $players as $pl ) {
                    $a = trim( (string) ( $pl['aff'] ?? '' ) );
                    if ( $a !== '' && ! in_array( $a, $affs, true ) ) { $affs[] = $a; }
                }
                return implode( ' / ', $affs );
            };
            $h_name_m = $sposcor_ttn_aff( 'h' );
            $v_name_m = $sposcor_ttn_aff( 'v' );
            // 試合ステータス
            $status_m = $safe['status'] ?? '';
            // 日程・時刻・球場
            $date_m   = trim($safe['game_date'] ?? '');
            $time_m   = trim($safe['game_time'] ?? '');
            $venue_m  = trim($safe['venue'] ?? '');
            // 備考（match_note）— 試合詳細 → 大会への双方向連動（v5.15.0〜）
            $note_set = array_key_exists('match_note', $safe);
            $note_m   = $note_set ? trim($safe['match_note']) : '';
            foreach ( $t_data['matches'] as &$m ) {
                if ( absint($m['game_id'] ?? 0) === $post_id ) {
                    if ( count($su_h) >= 1 ) {
                        $m['h_score'] = $h_total;
                        $m['v_score'] = $v_total;
                    }
                    if ( $h_color_m ) $m['h_color'] = $h_color_m;
                    if ( $v_color_m ) $m['v_color'] = $v_color_m;
                    if ( $h_abbr_m )  $m['h_abbr']  = $h_abbr_m;
                    if ( $v_abbr_m )  $m['v_abbr']  = $v_abbr_m;
                    // 大会カードの名前（エントリー＝選手・ペア・クラブ）は書き換えない。
                    // 所属で上書きすると、同じクラブの選手が順位表で1つにまとまってしまうため。
                    // 所属は試合の選手データから表示するので、ここでは空のときだけ補う。
                    if ( '' === trim( (string) ( $m['h_name'] ?? '' ) ) ) $m['h_name'] = $h_name_m;
                    if ( '' === trim( (string) ( $m['v_name'] ?? '' ) ) ) $m['v_name'] = $v_name_m;
                    if ( $status_m && in_array($status_m, ['scheduled','live','final','postponed','cancelled'], true) ) {
                        $m['status'] = $status_m;
                    }
                    if ( $date_m  !== '' ) $m['date']  = $date_m;
                    if ( $time_m  !== '' ) $m['time']  = $time_m;
                    if ( $venue_m !== '' ) $m['venue'] = $venue_m;
                    // 備考：フィールドが送信されていれば必ず更新（空文字も意図的な消去として反映）
                    if ( $note_set ) $m['note'] = $note_m;
                    $changed = true;
                    break;
                }
            }
            unset($m);
        }

        // teams配列への逆同期は不要（試合は試合個別で管理）

        if ( $changed ) {
            update_post_meta($tournament_id, '_sposcor_tournament', $t_data);
        }
    }

});


// ─── Proアップグレードバナー（Freeプランのみ管理画面に表示） ───
// v6.1.12：Pro バナーをエディタ直下 → メタボックス最下部に変更
// 試合情報・チーム設定等の入力を済ませてから Pro 訴求が見えるよう、視線の流れに沿った配置に
add_action( 'add_meta_boxes', function() {
    global $sposcor_configs;
    $config = $sposcor_configs['table_tennis'] ?? [];
    if ( empty( $config ) ) return;
    $post_type = sposcor_post_type_name( $config );
    if ( sposcor_get_plan( $config ) !== 'free' ) return;

    add_meta_box(
        'sposcor-upgrade-banner-table-tennis',
        ' ', // タイトル空白（CSS で枠ごと非表示にしてバナーだけ見せる）
        function( $post ) use ( $config ) {
            $td = 'sposcor-table-tennis';
            $license_url = function_exists( 'sposcor_table_tennis_fs' )
                ? sposcor_table_tennis_fs()->get_upgrade_url()
                : admin_url( 'edit.php?post_type=' . sposcor_post_type_name( $config ) );
            ?>
            <div class="sposcor-upgrade-banner">
                <div>
                    <h3>⭐ <?php echo esc_html__('Table Tennis SPOSCOR Pro', 'sposcor-table-tennis' ); ?></h3>
                    <p><?php echo esc_html__('Unlimited tournaments, custom design, lineup bulk paste, OBS streaming view, and priority support.', 'sposcor-table-tennis' ); ?></p>
                    <div class="bsc-chips">
                        <span class="bsc-chip"><?php echo esc_html__( '🏆 Tournament', 'sposcor-table-tennis' ); ?></span>
                        <span class="bsc-chip"><?php echo esc_html__( '📊 Standings', 'sposcor-table-tennis' ); ?></span>
                        <span class="bsc-chip"><?php echo esc_html__( '📺 OBS Stream View', 'sposcor-table-tennis' ); ?></span>
                        <span class="bsc-chip"><?php echo esc_html__( '🎖️ Priority Support', 'sposcor-table-tennis' ); ?></span>
                    </div>
                </div>
                <a href="<?php echo esc_url($license_url); ?>" class="bsc-up-btn">
                    🚀 <?php echo esc_html__('Upgrade to Pro', 'sposcor-table-tennis' ); ?> →
                </a>
            </div>
            <?php
            static $bsc_banner_css_added = false;
            if ( ! $bsc_banner_css_added ) {
                $bsc_banner_css_added = true;
                wp_add_inline_style( 'sposcor-core-admin',
                    '#sposcor-upgrade-banner-table-tennis.postbox{border:none !important;background:transparent !important;box-shadow:none !important;margin-top:20px;}'
                    . '#sposcor-upgrade-banner-table-tennis.postbox > .postbox-header{display:none !important;}'
                    . '#sposcor-upgrade-banner-table-tennis.postbox > .inside{margin:0 !important;padding:0 !important;background:transparent !important;}'
                    . '#sposcor-upgrade-banner-table-tennis.postbox .handlediv{display:none !important;}'
                );
            }
            ?>
            <?php
        },
        $post_type,
        'normal',
        'low' // メタボックスエリアの最下部寄りに配置
    );
});


// === SPOSCOR フェーズ1 統一CSS（admin_print_styles版・確実に出力） ===
add_action( 'admin_print_styles', function() {
    global $sposcor_configs;
    if ( empty($sposcor_configs) ) return;

    // 現在の画面情報
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ( ! $screen ) return;
    // 投稿編集系画面のみ対象
    if ( $screen->base !== 'post' ) return;

    // SPOSCOR関連の投稿タイプかチェック
    $target_types = [];
    foreach ( $sposcor_configs as $config ) {
        $target_types[] = sposcor_post_type_name( $config );
    }
    // パデルの大会 CPT も対象に含める
    $target_types[] = sposcor_table_tennis_tournament_post_type_name();
    if ( ! in_array( $screen->post_type, $target_types, true ) ) return;
    ?>
    <?php
    static $bsc_unified_css_added = false;
    if ( ! $bsc_unified_css_added ) {
        $bsc_unified_css_added = true;
        wp_add_inline_style( 'sposcor-core-admin',
            '#poststuff [id^="sposcor-"].postbox{border:1px solid #c3c4c7 !important;border-radius:8px !important;overflow:hidden !important;box-shadow:none !important;}'
            . '#poststuff [id^="sposcor-"].postbox > .postbox-header{background:#E5E7EB !important;border-bottom:0.5px solid #E2E8F0 !important;}'
            . '#poststuff [id^="sposcor-"].postbox > .postbox-header .hndle,'
            . '#poststuff [id^="sposcor-"].postbox > .postbox-header h2.hndle{font-size:13px !important;font-weight:500 !important;color:#1E293B !important;padding:14px 18px !important;}'
            . '#poststuff [id^="sposcor-"].postbox .inside{padding:14px 18px !important;background:#ffffff !important;}'
            . '#poststuff [id^="sposcor-"].postbox .inside > h4{background:#F1F5F9 !important;color:#1E293B !important;font-size:13px !important;font-weight:500 !important;margin:14px -18px 12px !important;padding:8px 18px !important;border-top:0.5px solid #E2E8F0 !important;border-bottom:0.5px solid #E2E8F0 !important;}'
            . '#poststuff [id^="sposcor-"].postbox .inside > h4:first-child{margin-top:-14px !important;}'
        );
        // Highlights の装飾。
        // 指示書「最重要②」：メタボックス本体（<head>出力後）で wp_add_inline_style すると
        // 効かないため、admin_print_styles（=<head>内）で確実に出力する。
        $bsc_hl_css =
            // Highlights（パデル：period / time / team / type / player / assist の6列）
            '.bsc-highlight-row{display:grid;grid-template-columns:80px 70px 100px 1.4fr 1.4fr 36px;gap:8px;align-items:center;padding:8px 4px;border-bottom:1px solid #F3F4F6;}'
            . '.bsc-highlight-row:hover{background:#FAFBFC;}'
            . '.bsc-highlight-row input[type="text"],.bsc-highlight-row input[type="number"],.bsc-highlight-row select{width:100%;}'
            . '.bsc-hl-team-toggle{display:flex;gap:4px;}'
            . '.bsc-hl-team-toggle label{position:relative;cursor:pointer;flex:1;}'
            . '.bsc-hl-team-toggle input[type="radio"]{position:absolute;opacity:0;width:0;height:0;}'
            . '.bsc-hl-team-toggle span{display:flex;align-items:center;justify-content:center;width:100%;height:32px;font-size:0.75rem;font-weight:700;border-radius:4px;opacity:0.35;transition:opacity .15s;user-select:none;}'
            . '.bsc-hl-team-toggle input[type="radio"]:checked+span{opacity:1;}'
            . '.bsc-hl-team-toggle label:hover span{opacity:0.7;}'
            . '.bsc-remove-btn{background:transparent;border:1px solid #FCA5A5;color:#DC2626;border-radius:4px;width:28px;height:28px;font-size:14px;cursor:pointer;padding:0;display:flex;align-items:center;justify-content:center;}'
            . '.bsc-remove-btn:hover{background:#FEE2E2;}'
            . '@media(max-width:900px){.bsc-highlight-row{grid-template-columns:1fr 1fr 100px 36px;grid-template-areas:"period minute team rm" "type type type type" "player player player player";}'
            . '.bsc-highlight-row > .bsc-hl-period{grid-area:period;}'
            . '.bsc-highlight-row > .bsc-hl-minute{grid-area:minute;}'
            . '.bsc-highlight-row > .bsc-hl-team-toggle{grid-area:team;}'
            . '.bsc-highlight-row > .bsc-remove-btn{grid-area:rm;}'
            . '.bsc-highlight-row > .bsc-hl-type{grid-area:type;}'
            . '.bsc-highlight-row > .bsc-hl-player{grid-area:player;}}'
            // スタメンのキャプテン★（OFF=薄グレー / ON=オレンジ）。チェックボックス本体は隠す。
            . '.bsc-captain-star{display:inline-flex;align-items:center;justify-content:center;cursor:pointer;width:32px;height:32px;border-radius:4px;}'
            . '.bsc-captain-star:hover{background:#FEF3C7;}'
            . '.bsc-captain-star input[type="checkbox"]{position:absolute;opacity:0;width:0;height:0;}'
            . '.bsc-captain-star span{font-size:18px;line-height:1;color:#D1D5DB;transition:color .15s,transform .1s;user-select:none;}'
            . '.bsc-captain-star input[type="checkbox"]:checked+span{color:#D97706;}'
            . '.bsc-captain-star:hover span{transform:scale(1.15);}'
        ;
        wp_add_inline_style(
            'sposcor-core-admin',
            sposcor_table_tennis_scope_admin_css( $bsc_hl_css, sposcor_table_tennis_config() )
        );
    }
    ?>
    <?php
});


/* ══════════════════════════════════════════════════════════════════
 * 大会編集画面：セット型（パデル）向けの試合カード管理UI（B案・編集可＋書き戻し）
 *
 * shared/tournament.php の試合カードフォームは全競技共通で編集不可。そこで:
 *   1) 大会編集画面で各カード（.spt-match-card）の "Team Name / Abbr" 入力を « 隠し »
 *      （値は送信され続けるので既存の同期・他競技の挙動を壊さない）、
 *      代わりに紐づく試合(game)のペア（選手2名＋所属）を « 編集可能な入力欄 » で出す。
 *   2) 大会を保存すると、その入力を game の {h|v}_players へ « 書き戻す »（大会→試合）。
 *   3) モノグラム（Aa）ボタンは隠す（パデルは絵文字・画像の2択）。
 *
 * game→大会 は既存（表示はここで game を直読み／同期は game 保存時）。
 * 将来テニス・卓球はこの仕組みを流用（shared 昇格 or 各競技へ複製）する想定。
 * ══════════════════════════════════════════════════════════════════ */

/**
 * 大会カードの片側（h/v）が、紐づく game のどちら側に対応するかを返す。
 * sposcor_match_card_periods フィルタ／sposcor_table_tennis_tournament_pair_players と
 * « 完全に同一 » の突合ロジック（h_score で逆転を検知）。読み取りと書き戻しの向きを必ず揃える。
 *
 * @param array  $m         大会カード1件（game_id / h_score を含む）
 * @param array  $g         紐づく game のメタ（h_score を含む）
 * @param string $card_side 'h' | 'v'（大会カード側の左右）
 * @return string game 側の 'h' | 'v'
 */
if ( ! function_exists( 'sposcor_table_tennis_game_side_for_card' ) ) {
	function sposcor_table_tennis_game_side_for_card( array $m, array $g, string $card_side ) {
		$card_h = isset( $m['h_score'] ) && $m['h_score'] !== '' ? intval( $m['h_score'] ) : null;
		$game_h = isset( $g['h_score'] ) && $g['h_score'] !== '' ? intval( $g['h_score'] ) : null;
		$swap   = ( $card_h !== null && $game_h !== null && $card_h !== $game_h );
		if ( ! $swap ) { return $card_side; }
		return ( $card_side === 'h' ) ? 'v' : 'h';
	}
}

add_action( 'admin_enqueue_scripts', function() {
	if ( ! function_exists( 'sposcor_table_tennis_tournament_post_type_name' ) ) { return; }
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || $screen->base !== 'post' ) { return; }
	if ( $screen->post_type !== sposcor_table_tennis_tournament_post_type_name() ) { return; }

	// 編集中の大会 post ID（新規作成中は 0＝プレフィル無しで空フォームを出す）
	$post_id = 0;
	$sposcor_cur = get_post();
	if ( $sposcor_cur instanceof WP_Post && 'auto-draft' !== $sposcor_cur->post_status ) {
		$post_id = absint( $sposcor_cur->ID );
	}

	$config = function_exists( 'sposcor_table_tennis_config' ) ? sposcor_table_tennis_config() : array();
	$pps    = max( 1, intval( $config['players_per_side'] ?? 2 ) );

	$td      = $post_id ? get_post_meta( $post_id, '_sposcor_tournament', true ) : array();
	$matches = ( is_array( $td ) && ! empty( $td['matches'] ) ) ? (array) $td['matches'] : array();

	// data-index（= matches 配列の添字）→ { h:[{name,aff},...], v:[...] } でプレフィル。
	// game 連携があれば game のペア、無ければカード保存のペア
	// （sposcor_table_tennis_tournament_pair_players が両対応）。データ無しは JS 側で空フォーム。
	$norm = function( $arr ) use ( $pps ) {
		$out = array();
		for ( $i = 0; $i < $pps; $i++ ) {
			$out[ $i ] = array(
				'name' => (string) ( $arr[ $i ]['name'] ?? '' ),
				'aff'  => (string) ( $arr[ $i ]['aff'] ?? '' ),
			);
		}
		return $out;
	};
	$pairs = array();
	foreach ( $matches as $mi => $m ) {
		$m  = (array) $m;
		$ph = function_exists( 'sposcor_table_tennis_tournament_pair_players' ) ? sposcor_table_tennis_tournament_pair_players( $m, 'h' ) : array();
		$pv = function_exists( 'sposcor_table_tennis_tournament_pair_players' ) ? sposcor_table_tennis_tournament_pair_players( $m, 'v' ) : array();
		$hl = function_exists( 'sposcor_table_tennis_tournament_show_logo' ) ? sposcor_table_tennis_tournament_show_logo( $m, 'h' ) : ! empty( $m['h_show_logo'] );
		$vl = function_exists( 'sposcor_table_tennis_tournament_show_logo' ) ? sposcor_table_tennis_tournament_show_logo( $m, 'v' ) : ! empty( $m['v_show_logo'] );
		$pairs[ (string) $mi ] = array(
			'h'  => $norm( $ph ),
			'v'  => $norm( $pv ),
			'hl' => $hl ? 1 : 0,
			'vl' => $vl ? 1 : 0,
		);
	}

	$payload = array(
		'pairs' => $pairs,
		'pps'   => $pps,
		'nonce' => wp_create_nonce( 'sposcor_ttn_pair_save' ),
		'i18n'  => array(
			'label'    => __( 'Players / Affiliation', 'sposcor-table-tennis' ),
			'player'   => __( 'Player', 'sposcor-table-tennis' ),
			'aff'      => __( 'Affiliation (optional)', 'sposcor-table-tennis' ),
			'showLogo' => __( 'Show logo on scoreboard', 'sposcor-table-tennis' ),
			'pickEntry' => __( '— Select from entries (optional) —', 'sposcor-table-tennis' ),
		),
	);

	$handle = 'sposcor-table-tennis-tournament-admin';
	if ( ! wp_script_is( $handle, 'registered' ) ) {
		wp_register_script( $handle, '', array(), defined( 'SPOSCOR_TABLE_TENNIS_VERSION' ) ? SPOSCOR_TABLE_TENNIS_VERSION : '1.0.0', true );
	}
	wp_enqueue_script( $handle );

	$data_js = 'window.SPOSCOR_TTN_TEDIT = ' . wp_json_encode( $payload, JSON_HEX_TAG | JSON_HEX_AMP ) . ';';

	$transform_js = <<<'JS'
(function(){
	function build(mi, side, players, showLogo, pps, i18n){
		var wrap = document.createElement('div');
		wrap.className = 'sposcor-ttn-tpair-edit';
		wrap.style.cssText = 'flex:1;min-width:150px;';
		var lbl = document.createElement('div');
		lbl.style.cssText = 'font-size:0.7rem;color:#94A3B8;margin-bottom:4px;';
		lbl.textContent = i18n.label;
		wrap.appendChild(lbl);

		// エントリーから選ぶプルダウン（Pro の Entries セクションがある場合のみ）。
		// 選ぶと下の入力欄へ « 値をコピー » する。手入力はそのまま可能。
		var pick = document.createElement('select');
		pick.className = 'sposcor-ttn-entry-pick';
		pick.style.cssText = 'width:100%;margin-bottom:6px;font-size:0.8125rem;display:none;';
		wrap.appendChild(pick);

		var inputs = [];
		for (var i = 0; i < pps; i++) {
			var p = players[i] || { name:'', aff:'' };
			var row = document.createElement('div');
			row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:6px;';
			var nin = document.createElement('input');
			nin.type = 'text';
			nin.name = 'sposcor_ttn_pair[' + mi + '][' + side + '][' + i + '][name]';
			nin.value = p.name || '';
			nin.placeholder = i18n.player + ' ' + (i + 1);
			nin.className = 'sposcor-ttn-name';
			nin.style.cssText = 'width:100%;';
			var ain = document.createElement('input');
			ain.type = 'text';
			ain.name = 'sposcor_ttn_pair[' + mi + '][' + side + '][' + i + '][aff]';
			ain.value = p.aff || '';
			ain.placeholder = i18n.aff;
			ain.style.cssText = 'width:100%;';
			row.appendChild(nin);
			row.appendChild(ain);
			wrap.appendChild(row);
			inputs.push({ name:nin, aff:ain });
		}

		// プルダウンの中身を（再）構築する。Entries が更新されたら呼び直される。
		function fillPick(){
			var store = window.sposcorTableTennisEntries;
			var list  = (store && Array.isArray(store.data)) ? store.data : [];
			if (!list.length) { pick.style.display = 'none'; pick.innerHTML = ''; return; }
			pick.innerHTML = '';
			var o0 = document.createElement('option');
			o0.value = '';
			o0.textContent = i18n.pickEntry || '— Select from entries (optional) —';
			pick.appendChild(o0);
			list.forEach(function(entry, idx){
				var names = (entry.players || []).map(function(pl){ return pl.name; })
					.filter(function(n){ return n; }).join(' / ');
				if (!names) { return; }
				// チームから追加したエントリーはチーム名も出す（所属にチーム名が入っている）
				var teamName = (entry.team && entry.players && entry.players[0]) ? (entry.players[0].aff || '') : '';
				var o = document.createElement('option');
				o.value = String(idx);
				o.textContent = (idx + 1) + '. ' + names + (teamName ? ' (' + teamName + ')' : '');
				pick.appendChild(o);
			});
			pick.style.display = '';
		}

		pick.addEventListener('change', function(){
			var store = window.sposcorTableTennisEntries;
			var list  = (store && Array.isArray(store.data)) ? store.data : [];
			var idx   = pick.value === '' ? -1 : parseInt(pick.value, 10);
			if (idx < 0 || !list[idx]) { return; }
			var pls = list[idx].players || [];
			inputs.forEach(function(pair, i){
				var src = pls[i] || { name:'', aff:'' };
				pair.name.value = src.name || '';
				pair.aff.value  = src.aff  || '';
			});
			// Pro：チームから追加したエントリーなら、チームカラー・ロゴもカードへ（teams-pro.php が定義）
			if (typeof window.sposcorTableTennisEntryPicked === 'function') {
				try { window.sposcorTableTennisEntryPicked(list[idx], { mi: mi, side: side, showLogo: chk }); } catch (e) {}
			}
			// 選択後は「選ぶ」状態に戻す（値はコピー済み・以降は手で直せる）
			pick.value = '';
			// shared の隠しフィールド同期を促す
			if (inputs[0]) {
				inputs[0].name.dispatchEvent(new Event('input', { bubbles:true }));
			}
		});

		fillPick();
		// Entries セクション側から呼べるように登録しておく
		window.sposcorTableTennisEntries = window.sposcorTableTennisEntries || {};
		var refreshers = window.sposcorTableTennisEntries._refreshers = window.sposcorTableTennisEntries._refreshers || [];
		refreshers.push(fillPick);
		window.sposcorTableTennisEntries.refresh = function(){
			(window.sposcorTableTennisEntries._refreshers || []).forEach(function(fn){
				try { fn(); } catch(e) {}
			});
		};

		// 「Show logo on scoreboard」（試合と同じ項目）
		var lrow = document.createElement('label');
		lrow.style.cssText = 'display:inline-flex;align-items:center;gap:6px;font-size:0.75rem;color:#475569;cursor:pointer;margin-top:2px;';
		var chk = document.createElement('input');
		chk.type = 'checkbox';
		chk.name = 'sposcor_ttn_pair[' + mi + '][' + side + '_show_logo]';
		chk.value = '1';
		if (showLogo) { chk.checked = true; }
		chk.style.cssText = 'width:14px;height:14px;';
		lrow.appendChild(chk);
		lrow.appendChild(document.createTextNode(i18n.showLogo || 'Show logo on scoreboard'));
		wrap.appendChild(lrow);
		return wrap;
	}

	function ensureNonce(CFG){
		var form = document.getElementById('post');
		if (form && CFG.nonce && !document.getElementById('sposcor-ttn-pair-nonce')) {
			var n = document.createElement('input');
			n.type = 'hidden'; n.id = 'sposcor-ttn-pair-nonce';
			n.name = 'sposcor_ttn_pair_nonce'; n.value = CFG.nonce;
			form.appendChild(n);
		}
	}

	// ペア入力欄 → shared の隠し {side}_name / {side}_abbr を同期。
	// これをしないと h_name が空のまま送られ、shared がカードを「空」と見なして捨ててしまう。
	function syncGeneric(card, side, editor){
		var genericName = card.querySelector('input[name$="[' + side + '_name]"]');
		var genericAbbr = card.querySelector('input[name$="[' + side + '_abbr]"]');
		function apply(){
			var names = [];
			var nins = editor.querySelectorAll('input.sposcor-ttn-name');
			for (var k = 0; k < nins.length; k++) {
				var v = (nins[k].value || '').trim();
				if (v) { names.push(v); }
			}
			if (genericName) { genericName.value = names.join(' / '); }
			if (genericAbbr) { genericAbbr.value = names.length ? names[0].substring(0, 8) : ''; }
		}
		var nins = editor.querySelectorAll('input.sposcor-ttn-name');
		for (var k = 0; k < nins.length; k++) { nins[k].addEventListener('input', apply); }
		apply(); // 初期同期（プレフィル済みカード／空カードとも整合）
	}

	function transformCard(card, CFG){
		// モノグラム（Aa）ボタンを隠す（パデルは絵文字・画像のみ）
		var monoBtns = card.querySelectorAll('button[onclick*="mono"]');
		for (var b = 0; b < monoBtns.length; b++) { monoBtns[b].style.display = 'none'; }

		var mi = card.getAttribute('data-index');
		if (mi === null) { return; }
		// プレフィルは data-index で引く。無ければ空フォーム（game 未連携・新規カードでも編集可）
		var entry = (CFG.pairs || {})[mi] || { h: [], v: [], hl: 0, vl: 0 };

		var PPS = parseInt(CFG.pps, 10) || 2;
		var I18N = CFG.i18n || { label:'Players', player:'Player', aff:'Affiliation', showLogo:'Show logo on scoreboard' };

		['h', 'v'].forEach(function(side){
			var nameInput = card.querySelector('input[name$="[' + side + '_name]"]');
			if (!nameInput) { return; }
			var nameWrap = nameInput.parentNode;
			var teamBox  = nameWrap.parentNode;
			// すでに差し込み済みならスキップ（再描画で消えたときだけ入れ直す＝冪等）
			if (teamBox && teamBox.querySelector('.sposcor-ttn-tpair-edit')) { return; }
			var abbrInput = card.querySelector('input[name$="[' + side + '_abbr]"]');
			var showLogo  = (side === 'h') ? !!entry.hl : !!entry.vl;
			var editor    = build(mi, side, entry[side] || [], showLogo, PPS, I18N);
			nameWrap.insertAdjacentElement('beforebegin', editor);
			nameWrap.style.display = 'none';
			if (abbrInput && abbrInput.parentNode) { abbrInput.parentNode.style.display = 'none'; }
			syncGeneric(card, side, editor);
		});
	}

	function run(){
		try {
			var CFG = window.SPOSCOR_TTN_TEDIT || {};
			ensureNonce(CFG);
			var cards = document.querySelectorAll('.spt-match-card');
			for (var c = 0; c < cards.length; c++) { transformCard(cards[c], CFG); }
		} catch (e) {
			if (window.console && console.error) { console.error('[SPOSCOR TTN] tournament pair editor error:', e); }
		}
	}

	function boot(){
		run();
		var container = document.getElementById('spt-match-cards');
		if (container && window.MutationObserver) {
			var obs = new MutationObserver(function(){
				obs.disconnect();
				run();
				obs.observe(container, { childList:true, subtree:true });
			});
			obs.observe(container, { childList:true, subtree:true });
		}
		setTimeout(run, 300);
		setTimeout(run, 1200);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
JS;

	wp_add_inline_script( $handle, $data_js . "\n" . $transform_js );
}, 20 );

/**
 * 大会保存時：カードで入力したペアを保存する。
 *   1) 大会カード自身（_sposcor_tournament の matches[i][{h|v}_players]）に保存
 *      → game を作らない運用でも残り、フロント／管理画面に反映される（source of truth）。
 *   2) 紐づく game があれば game の {h|v}_players にも書き戻す（大会→試合）。
 *      game_id は « 保存後の最新メタ » から取得するので、「Create Game / Bulk Create Games」で
 *      同じ保存中に作られた game にもペアが入る（shared の生成は priority 10、本フックは 30）。
 * shared の保存・生成の後に走らせるため priority=30。
 */
add_action( 'save_post', function( $post_id ) {
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) { return; }
	if ( wp_is_post_revision( $post_id ) ) { return; }

	if ( ! function_exists( 'sposcor_table_tennis_tournament_post_type_name' ) ) { return; }
	if ( get_post_type( $post_id ) !== sposcor_table_tennis_tournament_post_type_name() ) { return; }
	if ( ! current_user_can( 'edit_post', $post_id ) ) { return; }

	// nonce（この機能専用）
	if ( ! isset( $_POST['sposcor_ttn_pair_nonce'] ) ) { return; }
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sposcor_ttn_pair_nonce'] ) ), 'sposcor_ttn_pair_save' ) ) { return; }
	if ( ! isset( $_POST['sposcor_ttn_pair'] ) || ! is_array( $_POST['sposcor_ttn_pair'] ) ) { return; }

	global $sposcor_configs;
	$config = $sposcor_configs['table_tennis'] ?? array();
	$pps    = max( 1, intval( $config['players_per_side'] ?? 2 ) );

	$raw_pairs = map_deep( wp_unslash( $_POST['sposcor_ttn_pair'] ), 'sanitize_text_field' );

	// shared の保存・game 生成の « 後 » の最新メタを読む（新規 game_id を拾うため）
	$td = get_post_meta( $post_id, '_sposcor_tournament', true );
	if ( ! is_array( $td ) ) { $td = array(); }
	if ( ! isset( $td['matches'] ) || ! is_array( $td['matches'] ) ) { $td['matches'] = array(); }
	$meta_changed = false;

	foreach ( (array) $raw_pairs as $mi => $sides ) {
		if ( ! is_array( $sides ) ) { continue; }

		// 送信ペアを side ごとに正規化（+ 空判定）
		$card_players = array();
		$has_name     = array();
		$show_logo    = array();
		foreach ( array( 'h', 'v' ) as $cs ) {
			$card_players[ $cs ] = array();
			$has_name[ $cs ]     = false;
			$show_logo[ $cs ]    = ! empty( $sides[ $cs . '_show_logo' ] ) ? 1 : 0;
			for ( $i = 0; $i < $pps; $i++ ) {
				$nm = sanitize_text_field( (string) ( $sides[ $cs ][ $i ]['name'] ?? '' ) );
				$af = sanitize_text_field( (string) ( $sides[ $cs ][ $i ]['aff'] ?? '' ) );
				$card_players[ $cs ][ $i ] = array( 'name' => $nm, 'aff' => $af );
				if ( $nm !== '' ) { $has_name[ $cs ] = true; }
			}
		}

		// ── 1) 大会カード自身に保存（全名が空の側は上書きしない＝誤消去防止）──
		if ( isset( $td['matches'][ $mi ] ) && is_array( $td['matches'][ $mi ] ) ) {
			foreach ( array( 'h', 'v' ) as $cs ) {
				// show_logo は破壊的でないので常に保存
				$td['matches'][ $mi ][ $cs . '_show_logo' ] = $show_logo[ $cs ];
				$meta_changed = true;
				if ( ! $has_name[ $cs ] ) { continue; }
				$td['matches'][ $mi ][ $cs . '_players' ] = $card_players[ $cs ];
				$p1 = trim( $card_players[ $cs ][0]['name'] ?? '' );
				if ( $p1 !== '' ) { $td['matches'][ $mi ][ $cs . '_abbr' ] = mb_substr( $p1, 0, 8 ); }
			}
		}

		// ── 2) game があれば game にも書き戻す（新規作成された game_id も最新メタから取得）──
		$gid = absint( $td['matches'][ $mi ]['game_id'] ?? 0 );
		if ( $gid && function_exists( 'sposcor_get_meta' ) && function_exists( 'sposcor_save_meta' ) ) {
			$g = sposcor_get_meta( $gid );
			if ( is_array( $g ) ) {
				$m_for_swap = array( 'h_score' => $td['matches'][ $mi ]['h_score'] ?? '' );
				$g_changed  = false;
				foreach ( array( 'h', 'v' ) as $cs ) {
					// show_logo は h→h で保存（sposcor_table_tennis_tournament_show_logo の読み取りに合わせる）
					$g[ $cs . '_show_logo' ] = $show_logo[ $cs ];
					$g_changed = true;
					if ( ! $has_name[ $cs ] ) { continue; }
					$game_side = function_exists( 'sposcor_table_tennis_game_side_for_card' )
						? sposcor_table_tennis_game_side_for_card( $m_for_swap, $g, $cs )
						: $cs;
					$g[ $game_side . '_players' ] = $card_players[ $cs ];
					$p1 = trim( $card_players[ $cs ][0]['name'] ?? '' );
					$g[ $game_side . '_abbr' ] = ( $p1 !== '' ) ? mb_substr( $p1, 0, 8 ) : '';
				}

				// カードの結果（取得ゲーム数）を試合へ引き継ぐ。
				//
				// 以前はここで set_score に 21-0 のような架空のゲーム別スコアを置いていた。
				// Set エンジンの total_score() が set_score からしか数えないため、
				// そうしないと試合側が 0-0 になってしまったからだが、実際には行われて
				// いない点数が順位表のマトリクスに表示されてしまう。
				//
				// Core 1.1.9 で total_score() が「ゲーム別スコアが 1 つも無ければ
				// h_score/v_score を使う」ようになったので、取得ゲーム数だけを渡せばよい。
				// 試合側でゲーム別スコアを 1 つでも入力すれば、以降はそちらから
				// 数え直されるので自動的に切り替わる。
				$game_has_sets = false;
				foreach ( array( 'set_score_h', 'set_score_v' ) as $sk ) {
					foreach ( (array) ( $g[ $sk ] ?? array() ) as $vv ) {
						if ( intval( $vv ) > 0 ) { $game_has_sets = true; break 2; }
					}
				}
				$card_h_sets = ( isset( $td['matches'][ $mi ]['h_score'] ) && $td['matches'][ $mi ]['h_score'] !== '' ) ? max( 0, intval( $td['matches'][ $mi ]['h_score'] ) ) : 0;
				$card_v_sets = ( isset( $td['matches'][ $mi ]['v_score'] ) && $td['matches'][ $mi ]['v_score'] !== '' ) ? max( 0, intval( $td['matches'][ $mi ]['v_score'] ) ) : 0;
				if ( ! $game_has_sets && ( $card_h_sets > 0 || $card_v_sets > 0 ) ) {
					if ( intval( $g['h_score'] ?? -1 ) !== $card_h_sets || intval( $g['v_score'] ?? -1 ) !== $card_v_sets ) {
						$g['h_score'] = $card_h_sets;
						$g['v_score'] = $card_v_sets;
						$g_changed    = true;
					}
				}

				if ( $g_changed ) { sposcor_save_meta( $gid, $g ); }
			}
		}
	}

	if ( $meta_changed ) {
		update_post_meta( $post_id, '_sposcor_tournament', $td );
	}
}, 30 );

/* ══════════════════════════════════════════════════════════════════
 * 大会編集画面：試合形式（得点方式）の選択欄
 *
 * 大会はふつう 1 つの形式（3 ゲーム・5 ゲーム・7 ゲームマッチなど）で行うので、大会で 1 回選べば
 * その大会の試合すべてに届くようにする。届ける仕組みは Core にある：
 *   sposcor_scoring_tournament_key() が _sposcor_tournament の scoring_variant を読む。
 * ここでは UI と保存だけを足す。shared/tournament.php は触らず、用意されている
 * sposcor_tournament_sections / sposcor_tournament_save_data に差し込む。
 *
 * すでにスコアが入っている試合は、大会の形式を変えても追随しない（Core の仕様）。
 * ══════════════════════════════════════════════════════════════════ */
add_action( 'sposcor_tournament_sections', function( $post, $config, $d ) {
    if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) {
        return;
    }
    if ( ! function_exists( 'sposcor_scoring_has_variants' ) || ! sposcor_scoring_has_variants( $config ) ) {
        return;
    }
    $variants = sposcor_scoring_variants( $config );
    $own      = sposcor_scoring_sanitize_key( is_array( $d ) ? ( $d['scoring_variant'] ?? '' ) : '', $config );
    $site     = sposcor_scoring_site_key( $config );
    $site_lbl = $variants[ $site ]['label'] ?? $site;
    ?>
    <div class="sposcor-section" style="margin-top:16px;">
        <h4 class="sposcor-section-title"><?php echo esc_html__( 'Match Format', 'sposcor-table-tennis' ); ?></h4>
        <div class="bsc-field">
            <label for="sposcor-ttn-t-format" class="screen-reader-text"><?php echo esc_html__( 'Match Format', 'sposcor-table-tennis' ); ?></label>
            <select name="sposcor_ttn_tournament_format" id="sposcor-ttn-t-format" style="max-width:100%;min-height:44px;">
                <option value=""><?php
                    /* translators: 1: where the format comes from (tournament or site setting), 2: name of the format currently in use */
                    echo esc_html( sprintf( __( '%1$s (currently %2$s)', 'sposcor-table-tennis' ), __( 'Follow the site setting', 'sposcor-table-tennis' ), $site_lbl ) );
                ?></option>
                <?php foreach ( $variants as $key => $v ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $own, $key ); ?>><?php echo esc_html( $v['label'] ?? $key ); ?></option>
                <?php endforeach; ?>
            </select>
            <p style="margin:6px 0 0;font-size:0.75rem;color:#64748B;line-height:1.6;">
                <?php echo esc_html__( 'Applies to every match in this tournament. Matches that already have scores keep the format they were played under.', 'sposcor-table-tennis' ); ?>
            </p>
        </div>
    </div>
    <?php
}, 5, 3 );

add_filter( 'sposcor_tournament_save_data', function( $safe, $raw, $post_id ) {
    global $sposcor_configs;
    $config = $sposcor_configs['table_tennis'] ?? array();
    if ( empty( $config ) || get_post_type( $post_id ) !== sposcor_table_tennis_tournament_post_type_name() ) {
        return $safe;
    }
    if ( ! function_exists( 'sposcor_scoring_sanitize_key' ) || ! is_array( $safe ) ) {
        return $safe;
    }
    // 大会の保存フォームから送られたときだけ読む（nonce と権限をここでも確認する）。
    if ( ! isset( $_POST['sposcor_tournament_nonce'] )
        || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sposcor_tournament_nonce'] ) ), 'sposcor_tournament_save' ) ) {
        return $safe;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return $safe;
    }
    $picked = isset( $_POST['sposcor_ttn_tournament_format'] ) ? sanitize_key( wp_unslash( $_POST['sposcor_ttn_tournament_format'] ) ) : '';
    $safe['scoring_variant'] = sposcor_scoring_sanitize_key( $picked, $config );
    return $safe;
}, 10, 3 );
