<?php

if ( ! function_exists( 'sposcor_table_tennis_pair_label' ) ) {
    function sposcor_table_tennis_pair_label( $data, $side ) {
        $pl = isset( $data[$side.'_players'] ) ? (array) $data[$side.'_players'] : array();
        $names = array();
        foreach ( $pl as $p ) { $n = trim( (string) ( $p['name'] ?? '' ) ); if ( $n !== '' ) { $names[] = $n; } }
        if ( $names ) { return implode( ' / ', $names ); }
        return ( $side === 'v' ) ? __( 'Pair 2', 'sposcor-table-tennis' ) : __( 'Pair 1', 'sposcor-table-tennis' );
    }
}
if ( ! function_exists( 'sposcor_table_tennis_highlights_front_html' ) ) {
    /**
     * ハイライト枠に「試合展開」を描く。
     *
     * 得点場面の列挙ではなく、Core が持つラリー列（1 ラリー 1 本）をゲームごとに並べる。
     * 中継のない草大会で、見られなかった人に点の取り合いのリズムを伝えるのが目的。
     *
     * 表示・非表示と並び順は Display Settings の highlights セクションがそのまま制御する。
     * ここでは「描けるものがあるか」だけを見る。数字を直接入力されたゲームは
     * Core 側の突き合わせで弾かれるので、そのゲームだけ静かに省かれる。
     *
     * @param array $data 試合メタ。
     * @param array $ds   デザイン設定。
     * @return string HTML。描けるものが無ければ空文字。
     */
    function sposcor_table_tennis_highlights_front_html( $data, $ds ) {
        global $sposcor_configs;
        $config = $sposcor_configs['table_tennis'] ?? array();

        if ( ! function_exists( 'sposcor_rally_log_valid_units' ) ) {
            return ''; // Core 1.1.0 未満
        }
        $units = sposcor_rally_log_valid_units( (array) $data, $config );
        if ( empty( $units ) ) { return ''; }

        $theme = $ds['theme_mode'] ?? 'light';
        $hL = sposcor_get_team_logo( (array) $data, 'h', $theme );
        $vL = sposcor_get_team_logo( (array) $data, 'v', $theme );

        $muted = $ds['text_muted']     ?? '#45577A';
        $sec   = $ds['text_secondary'] ?? '#8FA3BC';
        $prim  = $ds['text_primary']   ?? '#FFFFFF';

        // バーの幅を全ゲームでそろえるための目盛り数。
        // 最長のゲームに合わせ、短いゲームは左詰めで終わる。
        // 全ゲームが短い試合でもバーが太くなりすぎないよう、1 ゲームの
        // 取得点（21）に少し足した値を下限にしておく。
        $slots = 0;
        foreach ( $units as $seq ) {
            $slots = max( $slots, strlen( $seq ) );
        }
        $slots = max( $slots, intval( $config['score']['set_win_score'] ?? 21 ) + 3 );

        $out = '<div style="display:flex;flex-direction:column;gap:14px;">';

        // 凡例。どちらが上でどちらが下かは、これが無いと分からない。
        $out .= '<div style="font-size:11px;color:' . esc_attr( $muted ) . ';line-height:1.6;">'
            . '<span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:'
            . esc_attr( $hL['color'] ) . ';margin-right:5px;"></span>'
            . esc_html( sposcor_table_tennis_pair_label( $data, 'h' ) )
            . '<span style="margin:0 10px;">/</span>'
            . '<span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:'
            . esc_attr( $vL['color'] ) . ';margin-right:5px;"></span>'
            . esc_html( sposcor_table_tennis_pair_label( $data, 'v' ) )
            . '</div>';

        foreach ( $units as $i => $seq ) {
            $h = intval( $data['set_score_h'][ $i ] ?? 0 );
            $v = intval( $data['set_score_v'][ $i ] ?? 0 );
            $out .= '<div>'
                . '<div style="display:flex;justify-content:space-between;align-items:baseline;'
                . 'font-size:12px;color:' . esc_attr( $sec ) . ';margin-bottom:4px;">'
                . '<span>' . esc_html( sprintf( /* translators: %d: game number */ __( 'Game %d', 'sposcor-table-tennis' ), $i + 1 ) ) . '</span>'
                . '<span style="font-weight:700;color:' . esc_attr( $prim ) . ';font-variant-numeric:tabular-nums;">'
                . esc_html( $h . '-' . $v ) . '</span>'
                . '</div>'
                . sposcor_rally_log_chart_html( $seq, array(
                    'h_color'    => $hL['color'],
                    'v_color'    => $vL['color'],
                    'line_color' => $ds['card_bg'] ?? '#1E2B3E',
                    'height'     => 64,
                    'slots'      => $slots,
                ) )
                . '</div>';
        }
        return $out . '</div>';
    }
}
add_filter( 'sposcor_ajax_highlights_html', function( $html, $highlights, $data, $config, $ds ) {
    if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) { return $html; }
    return sposcor_table_tennis_highlights_front_html( $data, $ds );
}, 10, 5 );

/**
 * Table Tennis SPOSCOR — フロントエンド表示（パデル専用）
 * 共通ショートコード基盤から呼ばれる。
 * 関数名: sposcor_render_scorecard_{sport_id}
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Pro 版のカラー・サイズ カスタマイズを適用したデザイン配列を返す。
 * 審査版 Core の sposcor_get_design() はプリセット固定値のみ返すため、
 * Pro の場合のみ、保存済みの design_* 設定で上書きする（sposcor_design フィルタ経由）。
 * Free 版はプリセットのまま返す。得点表・順位表・大会すべてでこれを使う。
 */
/* デザイン適用は shared/design-apply.php の sposcor_pro_get_design() を直接使う。 */

/**
 * 野球スコアカードのフル表示
 * shortcode-base.php の sposcor_render_scorecard() から呼ばれる。
 */
if ( ! function_exists( 'sposcor_table_tennis_pair_players_html' ) ) {
    // ペアの選手名＋所属を縦積みで返す（A案）。空名はスキップ、所属は任意。
    function sposcor_table_tennis_pair_players_html( array $data, string $side, array $ds ) {
        $players = isset( $data[$side.'_players'] ) ? (array) $data[$side.'_players'] : [];
        $rows = '';
        foreach ( $players as $pl ) {
            $name = trim( $pl['name'] ?? '' );
            if ( $name === '' ) { continue; }
            $aff = trim( $pl['aff'] ?? '' );
            $rows .= '<div style="font-size:13px;line-height:1.4;color:' . esc_attr( $ds['text_primary'] ) . ';">' . esc_html( $name );
            if ( $aff !== '' ) {
                $rows .= '<span style="font-size:11px;color:' . esc_attr( $ds['text_muted'] ) . ';"> / ' . esc_html( $aff ) . '</span>';
            }
            $rows .= '</div>';
        }
        if ( $rows === '' ) { return ''; }
        return '<div class="sposcor-pair-players" style="margin-top:4px;text-align:center;width:100%;">' . $rows . '</div>';
    }
}

if ( ! function_exists( 'sposcor_table_tennis_header_names' ) ) {
    function sposcor_table_tennis_header_names( $data, $side, $ds, $align, $fallback_abbr ) {
        $players = isset($data[$side.'_players']) ? (array)$data[$side.'_players'] : array();
        $out = '<div style="min-width:0;text-align:'.$align.';">'; $printed=false;
        foreach ( $players as $pl ) {
            $nm = trim((string)($pl['name']??'')); if ($nm==='') continue;
            $af = trim((string)($pl['aff']??''));
            $out .= '<div style="font-size:19px;font-weight:600;line-height:1.25;color:'.esc_attr($ds['text_primary']).';">'.esc_html($nm).'</div>';
            if ($af!=='') { $out .= '<div style="font-size:12px;color:'.esc_attr($ds['text_secondary']).';margin-bottom:3px;line-height:1.2;">'.esc_html($af).'</div>'; }
            $printed=true;
        }
        if (!$printed) { $out .= '<div style="font-size:19px;font-weight:600;color:'.esc_attr($ds['text_primary']).';">'.esc_html($fallback_abbr).'</div>'; }
        return $out.'</div>';
    }
}
if ( ! function_exists( 'sposcor_table_tennis_dots' ) ) {
    function sposcor_table_tennis_dots( $id, $filled, $total, $color, $empty ) {
        $out = '<div id="'.esc_attr($id).'" data-color="'.esc_attr($color).'" data-empty="'.esc_attr($empty).'" data-total="'.esc_attr($total).'" style="display:flex;flex-direction:column;gap:6px;">';
        for ( $i=0; $i<$total; $i++ ) {
            $out .= '<span style="width:11px;height:11px;border-radius:50%;'.( $i<$filled ? 'background:'.esc_attr($color).';' : 'border:1.5px solid '.esc_attr($empty).';box-sizing:border-box;' ).'"></span>';
        }
        return $out.'</div>';
    }
}
/**
 * セット型共通ヘッダ（ロゴ外側・中央寄せ・縦●・中央スコア・タイブレーク）。
 * 選手数・所属・タイブレークは $data / live_state に応じて自動で出し分く（データ駆動）。
 * フル表示とコンパクト表示の両方から呼ぶ。将来テニス/卓球/バレーは shared へ昇格して再利用。
 */
if ( ! function_exists( 'sposcor_settype_header_html' ) ) {
    function sposcor_settype_header_html( $post_id, $data, $ds, $config, $engine, $hL, $vL ) {
        $ls = method_exists( $engine, 'live_state' )
            ? $engine->live_state( $data )
            : array( 'cur_set'=>0,'cur_h'=>0,'cur_v'=>0,'h_sets'=>0,'v_sets'=>0,'total_sets'=>intval($config['score']['unit_count']??3),'cur_tb_h'=>'','cur_tb_v'=>'' );
        $total_sets = intval( $ls['total_sets'] );
        // ドットは « 勝ちに必要なセット数 »（Best of 3 → 2、Best of 5 → 3）で表示する。
        $win_sets   = max( 1, (int) ceil( $total_sets / 2 ) );
        $dot_empty  = $ds['text_muted'] ?? '#45577A';
        $fs_score   = $ds['fs_main_score'] ?? '42px';
        $tb_h = (string) ( $ls['cur_tb_h'] ?? '' );
        $tb_v = (string) ( $ls['cur_tb_v'] ?? '' );
        // 中央の大きな数字：試合中だけ「いまのセットのゲーム数」、それ以外は「取ったセット数」。
        // （終了した試合で最終セットのゲーム数が出ると、試合の結果に見えてしまうため。配信用ビューと同じ規則）
        // 状態が Live のままでも、勝敗が決まっていれば（2 セット先取済み）「取ったセット数」を出す。
        // 試合後に状態を Final に変え忘れても、最終セットのゲーム数が結果に見えないようにする。
        $is_decided  = method_exists( $engine, 'match_winner' ) && '' !== (string) $engine->match_winner( $data );
        $is_live_now = ( ( $data['status'] ?? '' ) === 'live' ) && ! $is_decided;
        if ( $is_live_now ) {
            $main_h    = intval( $ls['cur_h'] );
            $main_v    = intval( $ls['cur_v'] );
            $tb_show   = ( $tb_h !== '' || $tb_v !== '' );
            $set_label = sprintf( /* translators: %d: game number */ __( 'Game %d', 'sposcor-table-tennis' ), intval( $ls['cur_set'] ) + 1 );
        } else {
            $main_h    = method_exists( $engine, 'total_score' ) ? intval( $engine->total_score( $data, 'h' ) ) : intval( $ls['h_sets'] );
            $main_v    = method_exists( $engine, 'total_score' ) ? intval( $engine->total_score( $data, 'v' ) ) : intval( $ls['v_sets'] );
            $tb_show   = false;
            $set_label = ( ( $data['status'] ?? '' ) === 'final' || $is_decided ) ? __( 'Games', 'sposcor-table-tennis' ) : '';
        }
        ob_start();
        ?>
            <div class="sposcor-teams-row" style="display:flex;align-items:center;justify-content:space-between;gap:10px;position:relative;">

                <div class="sposcor-side sposcor-side-h" style="display:flex;align-items:center;gap:12px;flex:1;min-width:0;justify-content:flex-end;">
                    <?php echo wp_kses( sposcor_table_tennis_header_names( $data, 'h', $ds, 'right', $hL['abbr'] ), sposcor_table_tennis_allowed_html() ); ?>
                    <div class="sposcor-side-logo" style="width:56px;flex-shrink:0;display:flex;justify-content:center;align-items:center;">
                        <?php if ( ! empty( $data['h_show_logo'] ) ) { echo wp_kses( sposcor_team_logo_html( $hL['url'], $hL['color'], $hL['emoji'], $hL['abbr'], '54px', $hL['logo_type'], $hL['abbr'] ), sposcor_table_tennis_allowed_html() ); } ?>
                    </div>
                </div>

                <div class="sposcor-center" style="display:flex;align-items:center;gap:12px;flex-shrink:0;">
                    <?php echo wp_kses( sposcor_table_tennis_dots( 'sposcor-dots-h-'.$post_id, intval($ls['h_sets']), $win_sets, $hL['color'], $dot_empty ), sposcor_table_tennis_allowed_html() ); ?>
                    <div style="text-align:center;">
                        <div style="display:flex;align-items:baseline;gap:8px;justify-content:center;">
                            <span class="sposcor-cur" id="sposcor-cur-h-<?php echo esc_attr($post_id); ?>" style="font-size:<?php echo esc_attr($fs_score); ?>;font-weight:700;<?php echo ! empty( $ds['score_italic'] ) ? 'font-style:italic;' : ''; ?>line-height:1;color:<?php echo esc_attr($ds['text_primary']); ?>;"><?php echo esc_html( $main_h ); ?></span>
                            <span style="font-size:15px;color:<?php echo esc_attr($ds['text_secondary']); ?>;">vs</span>
                            <span class="sposcor-cur" id="sposcor-cur-v-<?php echo esc_attr($post_id); ?>" style="font-size:<?php echo esc_attr($fs_score); ?>;font-weight:700;<?php echo ! empty( $ds['score_italic'] ) ? 'font-style:italic;' : ''; ?>line-height:1;color:<?php echo esc_attr($ds['text_primary']); ?>;"><?php echo esc_html( $main_v ); ?></span>
                        </div>
                        <div id="sposcor-tb-<?php echo esc_attr($post_id); ?>" style="font-size:15px;font-weight:600;color:<?php echo esc_attr($ds['text_secondary']); ?>;margin-top:4px;font-variant-numeric:tabular-nums;<?php echo $tb_show ? '' : 'display:none;'; ?>">(<?php echo esc_html($tb_h.'-'.$tb_v); ?>)</div>
                        <div id="sposcor-setlabel-<?php echo esc_attr($post_id); ?>" style="font-size:13px;color:<?php echo esc_attr($ds['text_secondary']); ?>;margin-top:6px;letter-spacing:.04em;"><?php echo esc_html( $set_label ); ?></div>
                    </div>
                    <?php echo wp_kses( sposcor_table_tennis_dots( 'sposcor-dots-v-'.$post_id, intval($ls['v_sets']), $win_sets, $vL['color'], $dot_empty ), sposcor_table_tennis_allowed_html() ); ?>
                </div>

                <div class="sposcor-side sposcor-side-v" style="display:flex;align-items:center;gap:12px;flex:1;min-width:0;justify-content:flex-start;">
                    <div class="sposcor-side-logo" style="width:56px;flex-shrink:0;display:flex;justify-content:center;align-items:center;">
                        <?php if ( ! empty( $data['v_show_logo'] ) ) { echo wp_kses( sposcor_team_logo_html( $vL['url'], $vL['color'], $vL['emoji'], $vL['abbr'], '54px', $vL['logo_type'], $vL['abbr'] ), sposcor_table_tennis_allowed_html() ); } ?>
                    </div>
                    <?php echo wp_kses( sposcor_table_tennis_header_names( $data, 'v', $ds, 'left', $vL['abbr'] ), sposcor_table_tennis_allowed_html() ); ?>
                </div>

            </div><!-- /チーム&スコア -->
        <?php
        return ob_get_clean();
    }
}

/**
 * コンパクト結果カード（[sposcor_result]）をパデル用に差し替え。
 * = セット型共通ヘッダ ＋ ステータス ＋ 日時/会場 ＋ View Details（ボタンは無し・他競技と一貫）。
 */
add_filter( 'sposcor_result_card_html', function( $html, $post_id, $page_id, $label, $config, $data, $ds, $engine, $hL, $vL ) {
    if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) { return $html; }
    // Pro のカラー・サイズ設定を反映（[sposcor_result] 経由だと既定 $ds が渡ってくるため再取得する）。
    if ( function_exists( 'sposcor_get_settings' ) && function_exists( 'sposcor_pro_get_design' ) ) {
        $ds = sposcor_pro_get_design( sposcor_get_settings( $config ), $config );
        $hL = sposcor_get_team_logo( $data, 'h', $ds['theme_mode'] ?? 'light' );
        $vL = sposcor_get_team_logo( $data, 'v', $ds['theme_mode'] ?? 'light' );
    }
    $header       = sposcor_settype_header_html( $post_id, $data, $ds, $config, $engine, $hL, $vL );
    $status       = $data['status'] ?? 'scheduled';
    $status_label = function_exists( 'sposcor_status_label' ) ? sposcor_status_label( $status, $config ) : '';
    $status_style = function_exists( 'sposcor_status_style' ) ? sposcor_status_style( $status ) : '';
    $series       = $data['series'] ?? '';
    $date         = $data['game_date'] ?? '';
    $venue        = $data['venue'] ?? '';
    $date_str     = $date ? date_i18n( 'Y/n/j', strtotime( $date ) ) : '';
    $link         = $page_id ? get_permalink( $page_id ) : get_permalink( $post_id );
    $meta_fs      = $ds['font_size_meta'] ?? '13px';
    $badge_base   = 'display:inline-flex;align-items:center;gap:5px;font-size:' . $meta_fs . ';font-weight:600;padding:2px 10px;border-radius:20px;';

    ob_start(); ?>
    <div class="sposcor-scorecard sposcor-result-card sposcor-outer" data-sposcor-live="1" data-post-id="<?php echo esc_attr( (int) $post_id ); ?>" style="font-family:<?php echo esc_attr( ! empty( $ds['font_family'] ) ? $ds['font_family'] : 'Arial,sans-serif' ); ?>!important;max-width:<?php echo esc_attr( $ds['max_width'] ); ?>;margin:16px auto;">
        <div style="background:<?php echo esc_attr( $ds['card_bg'] ); ?>!important;border:1px solid <?php echo esc_attr( $ds['card_border'] ); ?>;border-radius:<?php echo esc_attr( $ds['radius'] ); ?>;padding:<?php echo esc_attr( $ds['outer_card_padding_y'] ?? '16px' ); ?> <?php echo esc_attr( $ds['outer_card_padding_x'] ?? '20px' ); ?>;box-sizing:border-box;color:<?php echo esc_attr( $ds['text_primary'] ); ?>;">
            <?php echo wp_kses( $header, sposcor_table_tennis_allowed_html() ); ?>
            <div style="display:flex;align-items:center;justify-content:center;gap:10px;margin-top:12px;flex-wrap:wrap;">
                <?php if ( $series ) : ?><span style="font-size:<?php echo esc_attr( $meta_fs ); ?>;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>;"><?php echo esc_html( $series ); ?></span><?php endif; ?>
                <?php if ( $status_label ) : ?><span style="<?php echo esc_attr( $badge_base . $status_style ); ?>"><?php echo esc_html( $status_label ); ?></span><?php endif; ?>
            </div>
            <div style="border-top:0.5px solid <?php echo esc_attr( $ds['card_border'] ); ?>;margin-top:12px;padding-top:12px;display:flex;align-items:center;justify-content:center;gap:14px;flex-wrap:wrap;font-size:<?php echo esc_attr( $meta_fs ); ?>;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>;">
                <?php if ( $date_str ) : ?><span><?php echo esc_html( $date_str ); ?></span><?php endif; ?>
                <?php if ( $venue ) : ?><span>/</span><span><?php echo esc_html( $venue ); ?></span><?php endif; ?>
                <a href="<?php echo esc_url( $link ); ?>" style="color:<?php echo esc_attr( $ds['text_secondary'] ); ?>;border:1px solid <?php echo esc_attr( $ds['card_border'] ); ?>;border-radius:20px;padding:4px 14px;text-decoration:none;white-space:nowrap;"><?php echo esc_html( $label ); ?></a>
            </div>
            <?php
            // Powered by SPOSCOR（グローバル opt-in 設定 sposcor_show_credit を自己チェック）
            if ( function_exists( 'sposcor_credit_html' ) ) {
                echo wp_kses( sposcor_credit_html( $config ), sposcor_table_tennis_allowed_html() );
            }
            ?>
        </div>
    </div>
    <?php
    return ob_get_clean();
}, 10, 10 );



function sposcor_render_scorecard_table_tennis(
    int $post_id,
    array $data,
    array $s,
    array $ds,
    array $config
) {
    $ds     = sposcor_pro_get_design( $s, $config ); // Pro のカラー・サイズ設定を反映
    $td     = 'sposcor-table-tennis';
    $engine = sposcor_get_engine($config); // config の engine_type でエンジンを解決（セット型もそのまま）
    $hL     = sposcor_get_team_logo($data,'h',$ds['theme_mode']??'light');
    $vL     = sposcor_get_team_logo($data,'v',$ds['theme_mode']??'light');
    $hR     = $engine->total_score($data,'h');
    $vR     = $engine->total_score($data,'v');
    // [sposcor_result] から呼ばれたとき（Core 1.2.3 以降）：上部（チーム・スコア・試合情報・リンクボタン）と
    // 「詳細」ボタンを出す（更新ボタンはスコアカードと同じく出す）。スコア表・スタッツなどの欄は出さない。
    $is_result = ! empty( $config['sposcor_result_mode'] );

    $status       = $data['status'] ?? 'scheduled';
    $status_label = sposcor_status_label($status, $config);
    $status_style = sposcor_status_style($status);
    $date         = $data['game_date'] ?? '';
    $dateStr      = $date ? date_i18n(_x('Y/n/j (D)','date format','sposcor-table-tennis'), strtotime($date)) : '';
    $series       = $data['series'] ?? '';
    $venue        = $data['venue'] ?? '';
    $att          = $data['attendance'] ?? '';
    $weather      = '';
    $weather_map  = sposcor_weather_map($config);
    if ($data['weather']??'') $weather = $weather_map[$data['weather']] ?? '';

    // セクション設定（試合固有設定 > 設定ページのデフォルト）
    if ( isset($data['game_sections']) ) {
        // この試合はカスタム設定
        $section_order   = $data['game_section_order'] ?? sposcor_default_section_order( $config );
        $section_visible = $data['game_sections'];
    } else {
        // デフォルト（設定ページ）
        $section_order   = $s['section_order']   ?? sposcor_default_section_order( $config );
        $section_visible = $s['section_visible'] ?? array_fill_keys( sposcor_default_section_order( $config ), 1 );
    }
    // 保存済み順序に無い新セクション（highlights 等）を追記（未設定=表示ON）
    foreach ( array_keys( sposcor_all_sections( $config ) ) as $sk ) {
        if ( ! in_array( $sk, (array) $section_order, true ) ) { $section_order[] = $sk; }
    }

    // デザイン
    $font     = $ds['font_family'];
    $radius   = $ds['radius'];
    // 外側コンテナ：背景はouter_bg設定時のみ（paddingは内側の各セクションで適用）
    $outer_bg = $ds['outer_bg'] ? 'background:'.$ds['outer_bg'].'!important;padding:16px;border-radius:'.$radius.';' : '';

    // 投手データ（パデルにはないので常に空）
    $pitchers_h = [];
    $pitchers_v = [];
    $roles      = [];
    $win_name   = '';
    $loss_name  = '';
    $save_name  = '';

    // ラインナップ
    $lineup_h = isset($data['lineup_h']) ? (array)$data['lineup_h'] : [];
    $lineup_v = isset($data['lineup_v']) ? (array)$data['lineup_v'] : [];

    // ハイライト
    $highlights   = isset($data['highlights']) ? (array)$data['highlights'] : [];
    $h_types      = $config['highlight_types'] ?? [];

    ob_start(); ?>
    <div class="sposcor-scorecard sposcor-outer" id="sposcor-<?php echo esc_attr( $post_id ); ?>"
         data-post-id="<?php echo esc_attr( $post_id ); ?>"
         data-ajax="<?php echo esc_attr( admin_url('admin-ajax.php') ); ?>"
         data-nonce="<?php echo esc_attr( wp_create_nonce('sposcor_live_score_' . $post_id) ); ?>"
         style="font-family:<?php echo esc_attr( $font ); ?> !important;max-width:<?php echo esc_attr( $ds['max_width'] ); ?>;margin:24px auto;color:<?php echo esc_attr( $ds['text_primary'] ); ?>;<?php echo esc_attr( $outer_bg ); ?>">
        <?php
        if ( function_exists( 'sposcor_responsive_width_css' ) ) {
            // 実体は wp_add_inline_style()。戻り値は常に空文字なので出力しない。
            sposcor_responsive_width_css();
        }
        ?>

        <!-- ─── 更新ボタン（カード外上・右寄せ） ─────── -->
        <div style="text-align:right;margin-bottom:6px;line-height:1;">
            <span id="sposcor-last-update-<?php echo esc_attr( $post_id ); ?>"
                  style="font-size:13px !important;color:#94A3B8 !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;margin-right:4px;"></span>
            <span id="sposcor-btn-manual-<?php echo esc_attr( $post_id ); ?>"
                  style="display:inline-block;font-size:13px !important;color:#374151 !important;background:#F8FAFC !important;border:1px solid #E2E8F0 !important;border-radius:14px !important;padding:3px 10px !important;cursor:pointer !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;margin-right:4px;user-select:none;">
                🔄 <?php echo esc_html__('Manual Refresh', 'sposcor-table-tennis'); ?>
            </span>
            <span id="sposcor-btn-auto-<?php echo esc_attr( $post_id ); ?>"
                  style="display:inline-block;font-size:13px !important;color:#374151 !important;background:#F8FAFC !important;border:1px solid #E2E8F0 !important;border-radius:14px !important;padding:3px 10px !important;cursor:pointer !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;user-select:none;">
                <span id="sposcor-auto-icon-<?php echo esc_attr( $post_id ); ?>" style="font-size:13px !important;">⏸</span>
                <span id="sposcor-auto-label-<?php echo esc_attr( $post_id ); ?>" style="font-size:13px !important;"><?php echo esc_html__('Auto-refresh OFF', 'sposcor-table-tennis'); ?></span>
            </span>
        </div>

        <!-- ─── 統合カード（1枚の面・内部は薄線区切り） ─── -->
        <div style="background:<?php echo esc_attr( $ds['card_bg'] ); ?>!important;border:1px solid <?php echo esc_attr( $ds['card_border'] ); ?>;border-radius:<?php echo esc_attr( $radius ); ?>;overflow:hidden;margin-bottom:12px;box-sizing:border-box;">

        <?php
        // 背景画像（Pro・shared 1.15.0）。黒い層を重ね、スコア部分の文字は白にする。
        $sposcor_hero_bg = function_exists( 'sposcor_pro_bg_css_for' ) ? sposcor_pro_bg_css_for( $ds, 'hero', array( $post_id, (int) get_post_meta( $post_id, '_sposcor_tournament_id', true ) ) ) : '';
        $sp_h            = ( '' !== $sposcor_hero_bg && function_exists( 'sposcor_pro_bg_text_colors' ) ) ? sposcor_pro_bg_text_colors( $ds ) : $ds;
        ?>
        <!-- ─── メインスコア（ヘッダー） ─────────────────────── -->
        <div class="sposcor-score-header" style="background:<?php echo esc_attr( $ds['score_bg'] ); ?>!important;<?php echo esc_attr( $sposcor_hero_bg ); ?>padding:<?php echo esc_attr( $ds['outer_card_padding_y'] ?? '16px' ); ?> <?php echo esc_attr( $ds['outer_card_padding_x'] ?? '20px' ); ?>;box-sizing:border-box;">

            <!-- チーム＆スコア -->
            <?php echo wp_kses( sposcor_settype_header_html( $post_id, $data, $sp_h, $config, $engine, $hL, $vL ), sposcor_table_tennis_allowed_html() ); ?>

            <!-- ─── 得点直下の情報（シリーズ名・ステータス） -->
            <?php if ($series || $status): ?>
            <div style="display:flex;align-items:center;justify-content:center;gap:10px;margin-top:12px;flex-wrap:wrap;">
                <?php if ($series): ?>
                <span style="font-size:14px;color:<?php echo esc_attr( $sp_h['text_secondary'] ); ?>;"><?php echo esc_html( $series ); ?></span>
                <?php endif; ?>
                <?php if ($status): ?>
                <span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;padding:2px 10px;border-radius:20px;<?php echo esc_attr( $status_style ); ?>"><?php if ($status === 'live'): ?><span style="display:inline-block;width:7px;height:7px;border-radius:50%;background:currentColor;animation:sposcor-blink 1s infinite;"></span><?php endif; ?><?php echo esc_html($status_label); ?></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- ─── 備考欄（大会連動 or 試合meta から取得、値がある時のみ表示） -->
            <?php
            $match_note = '';
            $linked_tid = intval( get_post_meta($post_id, '_sposcor_tournament_id', true) );
            if ( $linked_tid ) {
                $td_link = get_post_meta($linked_tid, '_sposcor_tournament', true);
                if ( is_array($td_link) && !empty($td_link['matches']) ) {
                    foreach ( $td_link['matches'] as $mm ) {
                        if ( intval($mm['game_id'] ?? 0) === intval($post_id) ) {
                            $match_note = trim($mm['note'] ?? '');
                            break;
                        }
                    }
                }
            }
            // v5.15.0：大会から取得できなかった場合、試合meta（match_note）から取得
            if ( $match_note === '' ) {
                $match_note = trim($data['match_note'] ?? '');
            }
            if ( $match_note ): ?>
            <div style="text-align:center;margin-top:8px;font-size:11px;color:<?php echo esc_attr( $sp_h['text_secondary'] ); ?>;line-height:1.5;">
                <?php echo esc_html($match_note); ?>
            </div>
            <?php endif; ?>

            <!-- ─── 枠内下部の試合情報（入力された項目のみ表示） -->
            <?php
            $date        = $data['game_date'] ?? '';
            $game_time   = $data['game_time'] ?? '';
            $venue       = $data['venue']      ?? '';
            $att         = $data['attendance'] ?? '';
            $weather_key = $data['weather']    ?? '';
            $weather_map = sposcor_weather_map($config);
            $weather_str = $weather_key ? ($weather_map[$weather_key] ?? '') : '';
            $dateStr     = $date ? date_i18n(_x('Y/n/j (D)','date format','sposcor-table-tennis'), strtotime($date)) : '';
            $has_gameinfo = $dateStr || $game_time || $venue || $att || $weather_str;
            ?>
            <?php if ($has_gameinfo): ?>
            <div style="margin-top:12px;padding-top:10px;border-top:1px solid <?php echo esc_attr( $sp_h['card_border'] ); ?>;text-align:center;font-size:0;">
                <?php
                $info_items = [];
                if ($dateStr || $game_time) {
                    $dt = trim($dateStr . ($dateStr && $game_time ? ' ' : '') . esc_html(sposcor_table_tennis_format_time($game_time)));
                    $info_items[] = $dt;
                }
                if ($venue)       $info_items[] = esc_html($venue);
                if ($weather_str) {
                    $clean_weather = preg_replace('/^[\x{1F300}-\x{1F6FF}\x{2600}-\x{27BF}\x{FE0F}\s]+/u', '', $weather_str);
                    if ($clean_weather !== '') $info_items[] = $clean_weather;
                }
                if ($att) $info_items[] = esc_html($att) . ' ' . esc_html__('people', 'sposcor-table-tennis');
                ?>
                <div style="display:flex;justify-content:center;align-items:center;flex-wrap:wrap;gap:0 12px;font-size:14px;color:<?php echo esc_attr( $sp_h['text_secondary'] ); ?>;line-height:2;">
                    <?php foreach ($info_items as $i => $item): ?>
                        <?php if ($i > 0): ?><span style="opacity:0.5;">/</span><?php endif; ?>
                        <span><?php echo esc_html( $item ); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php
            // 拡張用：Pro の機能（リンクボタンなど）が、試合情報（日付・会場）のすぐ下に足す。
            do_action( 'sposcor_scorecard_header_after', $post_id, $data, $sp_h, $config );
            // 結果モードのときだけ「詳細」ボタン（試合ページへのリンク）を出す。
            if ( $is_result && function_exists( 'sposcor_result_detail_button_html' ) ) {
                echo wp_kses( sposcor_result_detail_button_html( $config, $sp_h ), sposcor_table_tennis_allowed_html() );
            }
            ?>

        </div><!-- /メインスコア（ヘッダー） -->



        <?php if ( ! $is_result ) : foreach ($section_order as $sec):
            // 明示的に 0 または '0' の場合のみスキップ（未設定はデフォルト表示）
            if (isset($section_visible[$sec]) && (int)$section_visible[$sec] === 0) continue;
            switch ($sec):

                // ── スコアボード ──────────────────────────────────
                case 'scoreboard': ?>
                <div id="sposcor-scoreboard-wrap-<?php echo esc_attr( $post_id ); ?>"
                     style="background:<?php echo esc_attr( $ds['card_bg'] ); ?>!important;border-top:0.5px solid <?php echo esc_attr( $ds['card_border'] ); ?>;padding:<?php echo esc_attr( $ds['outer_card_padding_y'] ?? '16px' ); ?> <?php echo esc_attr( $ds['outer_card_padding_x'] ?? '20px' ); ?>;">
                    <?php echo wp_kses( sposcor_section_title( __( 'Scoreboard', 'sposcor-table-tennis' ), $ds ), sposcor_table_tennis_allowed_html() );?>
                    <div class="sposcor-scoreboard-inner" id="sposcor-scoreboard-inner-<?php echo esc_attr( $post_id ); ?>">
                        <?php echo wp_kses( $engine->render_scoreboard( $data, $ds ), sposcor_table_tennis_allowed_html() );?>
                    </div>
                </div>
                <?php break;

                // ── ハイライト（Set/ポイント/ペア） ──────────────
                case 'highlights':
                    $ttn_hl_html = sposcor_table_tennis_highlights_front_html( $data, $ds );
                    if ( $ttn_hl_html === '' ) { break; }
                    ?>
                    <div style="background:<?php echo esc_attr( $ds['card_bg'] ); ?>!important;border-top:0.5px solid <?php echo esc_attr( $ds['card_border'] ); ?>;padding:<?php echo esc_attr( $ds['outer_card_padding_y'] ?? '16px' ); ?> <?php echo esc_attr( $ds['outer_card_padding_x'] ?? '20px' ); ?>;">
                        <?php echo wp_kses( sposcor_section_title( __( 'Match Flow', 'sposcor-table-tennis' ), $ds ), sposcor_table_tennis_allowed_html() );?>
                        <div id="sposcor-highlights-inner-<?php echo esc_attr( $post_id ); ?>">
                            <?php echo wp_kses( $ttn_hl_html, sposcor_table_tennis_allowed_html() );?>
                        </div>
                    </div>
                    <?php break;

            endswitch;
        endforeach; endif; ?>

        </div><!-- /統合カード -->

        <?php echo wp_kses( sposcor_credit_html( $config ), sposcor_table_tennis_allowed_html() );?>

    <!-- ─── リアルタイム更新 JS ───────────────────────────── -->
    <?php
    ob_start();
    ?>
    (function(){
        var POST_ID  = <?php echo esc_html( (int)$post_id ); ?>;
        var AJAX_URL = '<?php echo esc_js( admin_url('admin-ajax.php') ); ?>';
        var NONCE    = '<?php echo esc_js( wp_create_nonce('sposcor_live_score_' . $post_id) ); ?>';
        var INTERVAL = 30000;
        // ライブ中の試合は、ボタンを押さなくても自動更新を ON にして始める（スコアカード・結果カードとも）。
        var AUTO_START = <?php echo ( 'live' === ( $data['status'] ?? '' ) ) ? 'true' : 'false'; ?>;
        var autoTimer = null;
        var autoOn    = false;
        var SET_LABEL  = '<?php echo esc_js( /* translators: %d: game number */ __( 'Game %d', 'sposcor-table-tennis' ) ); ?>';
        var SETS_LABEL = '<?php echo esc_js( __( 'Games', 'sposcor-table-tennis' ) ); ?>';

        function fetchScore() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', AJAX_URL + '?action=sposcor_live_score&post_id=' + POST_ID + '&nonce=' + NONCE + '&_=' + Date.now(), true);
            xhr.onload = function() {
                if (xhr.status !== 200) return;
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (!res.success) return;
                    var d = res.data;
                    var elH = document.getElementById('sposcor-score-h-' + POST_ID);
                    var elV = document.getElementById('sposcor-score-v-' + POST_ID);
                    if (elH && elH.textContent.trim() !== String(d.h_score)) {
                        elH.textContent = d.h_score;
                    }
                    if (elV && elV.textContent.trim() !== String(d.v_score)) {
                        elV.textContent = d.v_score;
                    }
                    // ── ライブ：中央のゲーム数・Set・獲得● を反映 ──
                    if (d.live) {
                        var ch = document.getElementById('sposcor-cur-h-' + POST_ID);
                        var cv = document.getElementById('sposcor-cur-v-' + POST_ID);
                        var sl = document.getElementById('sposcor-setlabel-' + POST_ID);
                        var tb = document.getElementById('sposcor-tb-' + POST_ID);
                        // 試合中だけ「いまのセットのゲーム数」、それ以外は「取ったセット数」（PHP 側と同じ規則）
                        // 状態が Live のままでも、勝敗が決まっていれば取ったセット数を出す。
                        var winSets = Math.ceil((parseInt(d.live.total_sets, 10) || 3) / 2);
                        var decided = (parseInt(d.live.h_sets, 10) || 0) >= winSets || (parseInt(d.live.v_sets, 10) || 0) >= winSets;
                        if (d.status === 'live' && !decided) {
                            if (ch) ch.textContent = d.live.cur_h;
                            if (cv) cv.textContent = d.live.cur_v;
                            if (sl) sl.textContent = SET_LABEL.replace('%d', parseInt(d.live.cur_set, 10) + 1);
                            if (tb) {
                                var th = (d.live.cur_tb_h == null ? '' : String(d.live.cur_tb_h));
                                var tv = (d.live.cur_tb_v == null ? '' : String(d.live.cur_tb_v));
                                if (th !== '' || tv !== '') { tb.textContent = '(' + th + '-' + tv + ')'; tb.style.display = ''; }
                                else { tb.style.display = 'none'; }
                            }
                        } else {
                            if (ch) ch.textContent = d.h_score;
                            if (cv) cv.textContent = d.v_score;
                            if (sl) sl.textContent = (d.status === 'final' || decided) ? SETS_LABEL : '';
                            if (tb) tb.style.display = 'none';
                        }
                        ['h','v'].forEach(function(side){
                            var box = document.getElementById('sposcor-dots-' + side + '-' + POST_ID);
                            if (!box) return;
                            var total  = parseInt(box.getAttribute('data-total'), 10) || 3;
                            var filled = parseInt(d.live[side + '_sets'], 10) || 0;
                            var color  = box.getAttribute('data-color') || '#888';
                            var empty  = box.getAttribute('data-empty') || '#45577A';
                            var html = '';
                            for (var i=0; i<total; i++) {
                                html += '<span style="width:11px;height:11px;border-radius:50%;' + (i<filled ? 'background:'+color+';' : 'border:1.5px solid '+empty+';box-sizing:border-box;') + '"></span>';
                            }
                            box.innerHTML = html;
                        });
                    }
                    var elInn = document.getElementById('sposcor-inning-' + POST_ID);
                    if (elInn) {
                        if (d.inning_label) {
                            elInn.textContent = d.inning_label;
                            elInn.style.display = '';
                        } else {
                            elInn.style.display = 'none';
                        }
                    }

                    // スコアボード差し替え
                    var elSb = document.getElementById('sposcor-scoreboard-inner-' + POST_ID);
                    if (elSb && d.scoreboard) {
                        elSb.innerHTML = d.scoreboard;
                    }
                    // ハイライト差し替え
                    var elHl = document.getElementById('sposcor-highlights-inner-' + POST_ID);
                    if (elHl && d.highlights !== undefined) {
                        elHl.innerHTML = d.highlights;
                    }
                    var elLast = document.getElementById('sposcor-last-update-' + POST_ID);
                    if (elLast) {
                        var now = new Date();
                        elLast.textContent = now.getHours() + ':' + String(now.getMinutes()).padStart(2,'0') + ' <?php echo esc_js(__('Updated', 'sposcor-table-tennis')); ?>';
                    }
                } catch(e) { console.error('SPOSCOR update error:', e); }
            };
            xhr.onerror = function() { console.error('SPOSCOR: Ajax request failed'); };
            xhr.send();
        }

        // v5.17.0-alpha4: 得点更新時のフラッシュ演出は廃止（テキスト更新のみ）

        // グローバル（window）に置くと、1ページに複数のスコアカードがある場合や
        // 他競技のカードが同居する場合に最後の定義で上書きされ、pid 判定で弾かれて
        // 何も起きなくなる。クロージャ内のローカル関数として定義する。
        function toggleAuto() {
            autoOn = !autoOn;
            var icon  = document.getElementById('sposcor-auto-icon-' + POST_ID);
            var label = document.getElementById('sposcor-auto-label-' + POST_ID);
            var btn   = document.getElementById('sposcor-btn-auto-' + POST_ID);
            if (autoOn) {
                autoTimer = setInterval(fetchScore, INTERVAL);
                fetchScore();
                if (icon)  icon.textContent  = '▶';
                if (label) label.textContent = '<?php echo esc_js(__('Auto-refresh ON', 'sposcor-table-tennis')); ?>';
                if (btn) {
                    btn.setAttribute('style', btn.getAttribute('style').replace(/background:[^!]+!important/,'background:#EFF6FF !important').replace(/color:[^!]+!important/,'color:#1D4ED8 !important').replace(/border:[^!]+!important/,'border:1px solid #1D4ED8 !important'));
                }
            } else {
                clearInterval(autoTimer);
                if (icon)  icon.textContent  = '⏸';
                if (label) label.textContent = '<?php echo esc_js(__('Auto-refresh OFF', 'sposcor-table-tennis')); ?>';
                if (btn) {
                    btn.setAttribute('style', btn.getAttribute('style').replace(/background:[^!]+!important/,'background:#F8FAFC !important').replace(/color:[^!]+!important/,'color:#374151 !important').replace(/border:[^!]+!important/,'border:1px solid #E2E8F0 !important'));
                }
            }
        }

        // ボタンのクリックは document への委譲で受ける。
        // このインラインスクリプトの実行タイミング（DOM 構築前／後）に依存せず、
        // かつ 1ページに複数のスコアカードがあっても POST_ID で正しく振り分けられる。
        document.addEventListener('click', function(e){
            var t = e.target;
            if (!t || !t.closest) return;
            if (t.closest('#sposcor-btn-manual-' + POST_ID)) {
                e.preventDefault();
                fetchScore();
                return;
            }
            if (t.closest('#sposcor-btn-auto-' + POST_ID)) {
                e.preventDefault();
                toggleAuto();
            }
        }, false);

        if (AUTO_START) {
            toggleAuto();
        }
    })();
    <?php
    // Core のダミーハンドルに相乗りすると Core 側の登録・出力タイミングに依存し、
    // JS が出力されないことがある。自前ハンドルを登録して確実に出力する。
    $sposcor_table_tennis_fe_js = ob_get_clean();
    if ( ! wp_script_is( 'sposcor-table-tennis-frontend', 'registered' ) ) {
        wp_register_script(
            'sposcor-table-tennis-frontend',
            '',
            array(),
            defined( 'SPOSCOR_BASKETBALL_VERSION' ) ? SPOSCOR_BASKETBALL_VERSION : '1.0.0',
            true
        );
    }
    wp_enqueue_script( 'sposcor-table-tennis-frontend' );
    wp_add_inline_script( 'sposcor-table-tennis-frontend', $sposcor_table_tennis_fe_js );
    ?>

<?php
// ── インライン編集スクリプト（ログイン時のみ出力） ────────────
if ( is_user_logged_in() ) :
    // CSS（静的）
    sposcor_table_tennis_front_css(
        '.sposcor-team-abbr[contenteditable="true"],'
        . '.sposcor-team-name[contenteditable="true"]{cursor:text;border-radius:4px;padding:2px 4px;margin:-2px -4px;transition:background .15s,outline .15s;outline:2px solid transparent;display:inline-block;min-width:40px;}'
        . '.sposcor-team-abbr[contenteditable="true"]:hover,'
        . '.sposcor-team-name[contenteditable="true"]:hover{background:rgba(29,78,216,.07);outline-color:rgba(29,78,216,.3);}'
        . '.sposcor-team-abbr[contenteditable="true"]:focus,'
        . '.sposcor-team-name[contenteditable="true"]:focus{background:rgba(29,78,216,.1);outline-color:#1D4ED8;}'
        . '.sposcor-inline-saved{background:rgba(5,150,105,.15) !important;outline-color:#059669 !important;}'
    );
    // JS（動的：admin_url を PHP から挿入）
    ob_start();
    ?>
(function(){
    var ajax = '<?php echo esc_html( admin_url('admin-ajax.php') ); ?>';
    var els  = document.querySelectorAll('[contenteditable][data-field][data-post-id]');

    els.forEach(function(el) {
        var orig = el.textContent.trim();

        el.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); el.blur(); }
            if (e.key === 'Escape') { el.textContent = orig; el.blur(); }
        });

        el.addEventListener('blur', function() {
            var val = el.textContent.trim();
            if (val === orig) return;

            var fd = new FormData();
            fd.append('action',   'sposcor_inline_edit');
            fd.append('post_id',  el.dataset.postId);
            fd.append('field',    el.dataset.field);
            fd.append('value',    val);
            fd.append('nonce',    el.dataset.nonce);

            fetch(ajax, { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(res) {
                    if (res.success) {
                        orig = val;
                        el.classList.add('sposcor-inline-saved');
                        setTimeout(function(){ el.classList.remove('sposcor-inline-saved'); }, 1500);
                    } else {
                        el.textContent = orig;
                        console.warn('SPOSCOR inline edit failed:', res);
                    }
                })
                .catch(function(){ el.textContent = orig; });
        });
    });
})();
    <?php
    // Core のダミーハンドルに相乗りすると Core 側の登録・出力タイミングに依存し、
    // JS が出力されないことがある。自前ハンドルを登録して確実に出力する。
    $sposcor_table_tennis_fe_js = ob_get_clean();
    if ( ! wp_script_is( 'sposcor-table-tennis-frontend', 'registered' ) ) {
        wp_register_script(
            'sposcor-table-tennis-frontend',
            '',
            array(),
            defined( 'SPOSCOR_BASKETBALL_VERSION' ) ? SPOSCOR_BASKETBALL_VERSION : '1.0.0',
            true
        );
    }
    wp_enqueue_script( 'sposcor-table-tennis-frontend' );
    wp_add_inline_script( 'sposcor-table-tennis-frontend', $sposcor_table_tennis_fe_js );
endif; ?>

    </div>
    <?php
    return ob_get_clean();
}


/**
 * 大会・リーグの試合カードにセット別スコア（6-4 等）を供給する。
 * shared/tournament.php は触らず、このフィルタだけで対応（試合カード仕様書 ①）。
 * パデルはセットスコアを set_score_h/v に持つため、game_id の試合postから補完する。
 */
add_filter( 'sposcor_match_card_periods', function( $default, $m, $config ) {
    if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) { return $default; }

    $units_h = isset( $m['score_units_h'] ) ? (array) $m['score_units_h'] : array();
    $units_v = isset( $m['score_units_v'] ) ? (array) $m['score_units_v'] : array();
    $tb_h = array(); $tb_v = array();

    // 対戦カードにゲーム数が無ければ、紐づく試合post（game_id）の set_score / set_tb から補完
    $has = false;
    foreach ( array_merge( $units_h, $units_v ) as $vv ) {
        if ( $vv !== '' && $vv !== null ) { $has = true; break; }
    }
    if ( ! $has ) {
        $gid = intval( $m['game_id'] ?? 0 );
        if ( $gid && function_exists( 'sposcor_get_meta' ) ) {
            $g = sposcor_get_meta( $gid );
            if ( is_array( $g ) ) {
                $g_sh = (array) ( $g['set_score_h'] ?? array() );
                $g_sv = (array) ( $g['set_score_v'] ?? array() );
                $g_th = (array) ( $g['set_tb_h'] ?? array() );
                $g_tv = (array) ( $g['set_tb_v'] ?? array() );
                // 試合postとカードで h/v が逆のことがある（取得セット数で突合して入替）
                $card_h = isset( $m['h_score'] ) ? intval( $m['h_score'] ) : null;
                $game_h = isset( $g['h_score'] ) ? intval( $g['h_score'] ) : null;
                if ( $card_h !== null && $game_h !== null && $card_h !== $game_h ) {
                    $units_h = $g_sv; $units_v = $g_sh; $tb_h = $g_tv; $tb_v = $g_th;
                } else {
                    $units_h = $g_sh; $units_v = $g_sv; $tb_h = $g_th; $tb_v = $g_tv;
                }
            }
        }
    }

    // 値が入っている最大セット数
    $count = 0;
    $n = max( count( $units_h ), count( $units_v ) );
    for ( $i = 0; $i < $n; $i++ ) {
        $hv = $units_h[ $i ] ?? ''; $vv = $units_v[ $i ] ?? '';
        if ( ( $hv !== '' && $hv !== null ) || ( $vv !== '' && $vv !== null ) ) { $count = $i + 1; }
    }
    // 末尾の「まだ行われていないセット」（0-0 でタイブレークも無い）は出さない。
    // ストレート勝ち（6-4 6-3）の試合で、第 3 セットが「0 0」と並ぶのを防ぐ。
    while ( $count > 0 ) {
        $i = $count - 1;
        $played = intval( $units_h[ $i ] ?? 0 ) > 0 || intval( $units_v[ $i ] ?? 0 ) > 0
            || ( isset( $tb_h[ $i ] ) && (string) $tb_h[ $i ] !== '' ) || ( isset( $tb_v[ $i ] ) && (string) $tb_v[ $i ] !== '' );
        if ( $played ) { break; }
        $count--;
    }
    if ( $count < 1 ) { return $default; }

    $unit_labels = $config['score']['unit_labels'] ?? array( '1', '2', '3' );
    $labels = array(); $h = array(); $v = array();
    for ( $i = 0; $i < $count; $i++ ) {
        $labels[] = $unit_labels[ $i ] ?? ( 'S' . ( $i + 1 ) );
        // タイブレークがあるセットは "6(5)" 形式（表示専用・スコアボードと同じ）
        $sh = (string) intval( $units_h[ $i ] ?? 0 );
        $sv = (string) intval( $units_v[ $i ] ?? 0 );
        $th = isset( $tb_h[ $i ] ) ? (string) $tb_h[ $i ] : '';
        $tv = isset( $tb_v[ $i ] ) ? (string) $tb_v[ $i ] : '';
        $h[] = ( $th !== '' ) ? $sh . '(' . $th . ')' : $sh;
        $v[] = ( $tv !== '' ) ? $sv . '(' . $tv . ')' : $sv;
    }
    return array( 'labels' => $labels, 'h' => $h, 'v' => $v );
}, 10, 3 );


/* ══════════════════════════════════════════════════════════════════
 * 大会表：パデル専用の描画差し替え（試合カード仕様書 ⑥）
 * 大会（[sposcor_tournament]）の試合カードを、試合ページのスコアボードと同じ
 * 「行頭ロゴ ＋ 選手2名2段 ＋ 所属 ＋ セット別（タイブレーク括弧）＋ 取得セット数」で描く。
 * shared/tournament.php は触らず、sposcor_table_tennis_render_tournament() で丸ごと差し替える。
 * ══════════════════════════════════════════════════════════════════ */
if ( ! function_exists( 'sposcor_table_tennis_tournament_pair_players' ) ) {
    /**
     * 大会カードの片側（h/v）の選手配列 [ ['name'=>, 'aff'=>], ... ] を返す。
     * game_id の試合post の {side}_players を読む。試合postとカードで h/v が逆のことが
     * あるため、sposcor_match_card_periods フィルタと同じく h_score で突合して入替える
     * （選手名の列とセットスコアの列の向きを必ず一致させる）。
     * game_id が無い／選手が空なら空配列を返し、呼び出し側は abbr/name にフォールバックする。
     *
     * @param array  $m    大会カード1件分のデータ
     * @param string $side 'h' | 'v'（大会カード側の左右）
     * @return array<int,array{name:string,aff:string}>
     */
    function sposcor_table_tennis_tournament_pair_players( array $m, string $side ) {
        // 正規化ヘルパ
        $normalize = function( $players ) {
            $out = array();
            foreach ( (array) $players as $pl ) {
                $nm = trim( (string) ( $pl['name'] ?? '' ) );
                if ( $nm === '' ) { continue; }
                $out[] = array( 'name' => $nm, 'aff' => trim( (string) ( $pl['aff'] ?? '' ) ) );
            }
            return $out;
        };

        // ① game 連携があれば game の選手を優先（h/v 突合つき）
        $gid = intval( $m['game_id'] ?? 0 );
        if ( $gid && function_exists( 'sposcor_get_meta' ) ) {
            $g = sposcor_get_meta( $gid );
            if ( is_array( $g ) ) {
                // periods フィルタと同一の突合ロジック（h_score で逆転を検知）
                $card_h = isset( $m['h_score'] ) ? intval( $m['h_score'] ) : null;
                $game_h = isset( $g['h_score'] ) ? intval( $g['h_score'] ) : null;
                $swap   = ( $card_h !== null && $game_h !== null && $card_h !== $game_h );

                $game_side = $swap ? ( $side === 'h' ? 'v' : 'h' ) : $side;
                $out       = $normalize( $g[ $game_side . '_players' ] ?? array() );
                if ( ! empty( $out ) ) { return $out; }
            }
        }

        // ② フォールバック：カード自身に保存されたペア（game 未連携カード用）
        return $normalize( $m[ $side . '_players' ] ?? array() );
    }
}

if ( ! function_exists( 'sposcor_table_tennis_tournament_show_logo' ) ) {
    /**
     * 大会カード片側の「Show logo on scoreboard」を返す。
     * game 連携があれば game の {side}_show_logo、無ければカード保存の {side}_show_logo。
     * ロゴ情報と同じく h→h で読む（このコンテキストでは h/v 入替しない既存挙動に合わせる）。
     *
     * @param array  $m
     * @param string $side 'h' | 'v'
     * @return bool
     */
    function sposcor_table_tennis_tournament_show_logo( array $m, string $side ) {
        $gid = intval( $m['game_id'] ?? 0 );
        if ( $gid && function_exists( 'sposcor_get_meta' ) ) {
            $g = sposcor_get_meta( $gid );
            if ( is_array( $g ) ) { return ! empty( $g[ $side . '_show_logo' ] ); }
        }
        return ! empty( $m[ $side . '_show_logo' ] );
    }
}

if ( ! function_exists( 'sposcor_table_tennis_render_tournament' ) ) {
/**
 * Table Tennis-specific tournament renderer.
 *
 * shared/sposcor_pro_render_tournament() の完全なクローン。$render_side だけを
 * 「行頭ロゴ ＋ 選手2名2段 ＋ 所属」（試合ページのスコアボードと同じ体裁）に差し替える。
 * shared/ は一切変更しない（版 negotiation で table_tennis の shared は無視されるため）。
 * ディスパッチャ（shared/tournament.php の 224-225 / 362-363 行）が
 * sposcor_{sport_id}_render_tournament を優先的に呼ぶ仕組みを利用する。
 *
 * @param int   $tournament_id 大会 post ID
 * @param array $config        競技 config
 * @param bool  $inner_only    Ajax 用（マーカー間の中身だけ返す）
 * @return string
 */
function sposcor_table_tennis_render_tournament( int $tournament_id, array $config, bool $inner_only = false ) {
    // inner_only モードはAjax用：DOMから #sposcor-tournament-inner-{ID} の中身を切り出して返す
    $tournament = get_post($tournament_id);
    if ( !$tournament ) return '<p class="sposcor-error">Tournament not found.</p>';

    $t_post_type = sposcor_pro_tournament_post_type_name( $config );
    if ( $tournament->post_type !== $t_post_type ) return '<p class="sposcor-error">Tournament not found.</p>';
    // 公開ステータスチェック（下書き・ゴミ箱は表示しない）
    if ( $tournament->post_status !== 'publish' ) {
        return '<p class="sposcor-notice">' . esc_html__('This tournament has not been published yet.', 'sposcor-table-tennis') . '</p>';
    }

    $s   = sposcor_get_settings($config);
    $ds  = sposcor_pro_get_design($s, $config);
    $td  = get_post_meta($tournament_id, '_sposcor_tournament', true);
    $td  = is_array($td) ? $td : [];

    $matches    = $td['matches'] ?? [];
    $engine     = sposcor_get_engine($config);
    $t_nonce    = wp_create_nonce('sposcor_tournament_refresh_' . $tournament_id);
    $t_ajax     = admin_url('admin-ajax.php');

    // matchesをラウンド別に整理
    $rounds_raw = [];
    foreach ( $matches as $m ) {
        $r_raw = $m['round'] ?? 0;
        $r     = ( $r_raw === 'third' || intval($r_raw) === 99 ) ? 99 : intval($r_raw);
        $r     = $r > 0 ? $r : 1;
        $rounds_raw[$r][] = $m;
    }
    ksort($rounds_raw);

    // 3位決定戦を決勝の直前に配置
    $rounds = [];
    $third  = $rounds_raw[99] ?? null;
    unset($rounds_raw[99]);
    $reg_keys = array_values(array_keys($rounds_raw));
    $rc       = count($reg_keys);
    foreach ( $reg_keys as $i => $k ) {
        if ( $third && $i === $rc - 1 ) $rounds[99] = $third;
        $rounds[$k] = $rounds_raw[$k];
    }
    if ( $third && empty($rounds) ) $rounds[99] = $third;

    // ─── ラウンドラベル固定マッピング ────────────────────────────
    // バックエンドのround番号と完全一致させる
    // 1〜6=○回戦、10=準々決勝、20=準決勝、30=決勝、99=3位決定戦
    $round_names = [
        1  => __('Round 1', 'sposcor-table-tennis'),
        2  => __('Round 2', 'sposcor-table-tennis'),
        3  => __('Round 3', 'sposcor-table-tennis'),
        4  => __('Round 4', 'sposcor-table-tennis'),
        5  => __('Round 5', 'sposcor-table-tennis'),
        6  => __('Round 6', 'sposcor-table-tennis'),
        10 => __('Quarterfinals', 'sposcor-table-tennis'),
        20 => __('Semifinals', 'sposcor-table-tennis'),
        30 => __('Final Round', 'sposcor-table-tennis'),
        99 => __('3rd Place Match', 'sposcor-table-tennis'),
    ];
    // ─── 横並び（strip）：試合を日付順に横一列で並べる ─────────────
    // 大会の「カードの並べ方」で選ぶか、ショートコードの layout="strip" で指定する。
    // ラウンドごとの区切りはやめて 1 列にし、トーナメントではラウンド名をカードの中に出す。
    // 「次の試合」（試合中 → 今日以降の予定 → 予定 → 最後の試合 の順で最初のもの）に印を付ける。
    $t_layout       = $GLOBALS['sposcor_t_layout_override'][ $tournament_id ] ?? ( $td['match_layout'] ?? 'list' );
    $is_strip       = ( 'strip' === $t_layout );
    $strip_override = isset( $GLOBALS['sposcor_t_layout_override'][ $tournament_id ] );
    // 同じ大会を 1 ページに 2 回置いても（例：横並び＋通常の一覧）、更新ボタンと更新先が混ざらないよう、
    // 2 回目以降は画面上の要素の ID に番号を付ける（例：sposcor-t-btn-manual-157-2）。
    // Ajax の応答は 1 回だけ描画するので、いつも番号なし（#sposcor-tournament-inner-{ID} を切り出せる）。
    static $sposcor_t_render_count = array();
    $sposcor_t_render_count[ $tournament_id ] = ( $sposcor_t_render_count[ $tournament_id ] ?? 0 ) + 1;
    $t_uid = (string) $tournament_id . ( $sposcor_t_render_count[ $tournament_id ] > 1 ? '-' . $sposcor_t_render_count[ $tournament_id ] : '' );
    $strip_next_idx = -1;
    if ( $is_strip && ! empty( $rounds ) ) {
        $strip_is_tour = ( ( $td['format'] ?? 'league' ) === 'tournament' );
        $strip_flat    = [];
        $strip_seq     = 0;
        foreach ( $rounds as $strip_rn => $strip_rms ) {
            foreach ( $strip_rms as $strip_m ) {
                $strip_m['_strip_round'] = $strip_is_tour
                    ? ( 99 === $strip_rn ? __( '3rd Place Match', 'sposcor-table-tennis' ) : ( $round_names[ $strip_rn ] ?? '' ) )
                    : '';
                $strip_m['_strip_seq'] = $strip_seq++;
                $strip_flat[]          = $strip_m;
            }
        }
        usort( $strip_flat, function ( $a, $b ) {
            $da = (string) ( $a['date'] ?? '' );
            $db = (string) ( $b['date'] ?? '' );
            if ( '' === $da && '' !== $db ) return 1;
            if ( '' !== $da && '' === $db ) return -1;
            $c = strcmp( $da . ' ' . ( $a['time'] ?? '' ), $db . ' ' . ( $b['time'] ?? '' ) );
            return 0 !== $c ? $c : ( $a['_strip_seq'] <=> $b['_strip_seq'] );
        } );
        $strip_today = current_time( 'Y-m-d' );
        $first_live  = -1;
        $first_up    = -1;
        $first_sched = -1;
        foreach ( $strip_flat as $strip_i => $strip_m ) {
            $st = $strip_m['status'] ?? 'scheduled';
            $sg = absint( $strip_m['game_id'] ?? 0 );
            if ( ( ! isset( $strip_m['h_score'] ) || '' === $strip_m['h_score'] || null === $strip_m['h_score'] ) && $sg ) {
                $sgd = sposcor_get_meta( $sg );
                $st  = is_array( $sgd ) ? ( $sgd['status'] ?? 'scheduled' ) : $st;
            }
            if ( 'live' === $st && $first_live < 0 ) $first_live = $strip_i;
            if ( 'scheduled' === $st ) {
                if ( $first_sched < 0 ) $first_sched = $strip_i;
                $sd = (string) ( $strip_m['date'] ?? '' );
                if ( $first_up < 0 && '' !== $sd && $sd >= $strip_today ) $first_up = $strip_i;
            }
        }
        if ( $first_live >= 0 )       $strip_next_idx = $first_live;
        elseif ( $first_up >= 0 )     $strip_next_idx = $first_up;
        elseif ( $first_sched >= 0 )  $strip_next_idx = $first_sched;
        else                          $strip_next_idx = count( $strip_flat ) - 1;
        $rounds = [ 1 => $strip_flat ];
        if ( function_exists( 'sposcor_shared_enqueue_strip_js' ) ) {
            sposcor_shared_enqueue_strip_js();
        }
    }
    // 「次の試合」の枠と印の色。暗いテーマでも見えるよう、本文の文字色を使う。
    // テーマによっては 'inherit' が入るので、色の値でなければ currentColor にする。
    $strip_accent = sanitize_hex_color( (string) ( $ds['text_primary'] ?? '' ) ) ?: 'currentColor';

    // 上記以外のround番号（旧データ互換）は○回戦で表示
    // $r_label取得時に $round_names[$round_num] ?? ($round_num . '回戦') で対応

    // 試合詳細と同じパターン：outer_bgがあれば外側に背景＋パディング＋枠線
    $radius_t = $ds['radius'] ?? '14px';
    $outer_t  = !empty($ds['outer_bg']) ? 'background:' . $ds['outer_bg'] . '!important;padding:16px;border-radius:' . $radius_t . ';' : '';

    ob_start(); ?>
    <!-- v1.14.35：スマホでピリオドセル幅を縮小（OT 含む試合カードのはみ出し防止）-->
    <?php ob_start(); ?>
    @keyframes sposcor-blink{0%,100%{opacity:1;}50%{opacity:0.3;}}
    @media (max-width:480px) {
        .sposcor-pc-num, .sposcor-pc-label { width:16px!important; font-size:10px!important; }
        .sposcor-pc-num.sposcor-pc-wide, .sposcor-pc-label.sposcor-pc-wide { width:30px!important; }
        .sposcor-pc-row { gap:4px!important; padding:0!important; }
    }
    <?php sposcor_table_tennis_front_css( ob_get_clean() ); ?>
    <div class="sposcor-outer" style="font-family:-apple-system,sans-serif;max-width:<?php echo esc_attr( $ds['max_width'] ); ?>;margin:16px auto;<?php echo esc_attr( $outer_t ); ?>">
        <?php sposcor_responsive_width_css(); // Adds the responsive width CSS with wp_add_inline_style(); returns nothing. ?>
        <!-- 更新ボタン -->
        <div style="text-align:right;margin-bottom:6px;line-height:1;font-family:-apple-system,sans-serif;">
            <span id="sposcor-t-last-update-<?php echo esc_attr( $t_uid ); ?>"
                  style="font-size:13px !important;color:#94A3B8 !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;margin-right:4px;"></span>
            <span id="sposcor-t-btn-manual-<?php echo esc_attr( $t_uid ); ?>"
                  style="display:inline-block;font-size:13px !important;color:#374151 !important;background:#F8FAFC !important;border:1px solid #E2E8F0 !important;border-radius:14px !important;padding:3px 10px !important;cursor:pointer !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;margin-right:4px;user-select:none;">
                🔄 <?php echo esc_html__('Manual refresh', 'sposcor-table-tennis'); ?>
            </span>
            <span id="sposcor-t-btn-auto-<?php echo esc_attr( $t_uid ); ?>"
                  style="display:inline-block;font-size:13px !important;color:#374151 !important;background:#F8FAFC !important;border:1px solid #E2E8F0 !important;border-radius:14px !important;padding:3px 10px !important;cursor:pointer !important;font-family:-apple-system,sans-serif !important;vertical-align:middle;user-select:none;">
                <span id="sposcor-t-auto-icon-<?php echo esc_attr( $t_uid ); ?>" style="font-size:13px !important;">⏸</span>
                <span id="sposcor-t-auto-label-<?php echo esc_attr( $t_uid ); ?>" style="font-size:13px !important;"><?php echo esc_html__('Auto-refresh OFF', 'sposcor-table-tennis'); ?></span>
            </span>
        </div>

        <!-- 枠内コンテンツ -->
        <?php if (($td['match_layout'] ?? 'list') === 'grid'): ?>
        <?php ob_start(); ?>@media(max-width:640px){.sposcor-t-<?php echo esc_html( $tournament_id ); ?>{grid-template-columns:1fr!important;}}<?php sposcor_table_tennis_front_css( ob_get_clean() ); ?>
        <?php endif; ?>
        <div id="sposcor-tournament-inner-<?php echo esc_attr( $t_uid ); ?>"
             style="background:<?php echo esc_attr( $ds['card_bg'] ); ?>!important;border:1px solid <?php echo esc_attr( $ds['card_border'] ); ?>;border-radius:<?php echo esc_attr( $ds['radius'] ); ?>;padding:<?php echo esc_attr( $ds['outer_card_padding_y'] ?? '16px' ); ?> <?php echo esc_attr( $ds['outer_card_padding_x'] ?? '20px' ); ?>;">
<!--SPOSCOR_T_INNER_START-->
        <?php echo wp_kses( sposcor_shared_t_header_html( $tournament_id, $tournament, $td, $ds, array( 'count_type' => 'matches', 'count' => count( $matches ), 'margin' => '16px' ) ), sposcor_table_tennis_allowed_html() ); ?>

        <?php if ( empty($matches) ) : ?>
        <p style="color:<?php echo esc_attr( $ds['text_muted'] ); ?>;font-size:16px;"><?php echo esc_html__('No matches registered yet.', 'sposcor-table-tennis'); ?></p>

        <?php else : ?>
        <!-- ─── 縦積みラウンド別表示 ─── -->
        <?php
        $t_format_front = $td['format'] ?? 'league';
        $all_round_keys = array_keys($rounds);
        $last_round_key = end($all_round_keys);

        // v1.10.0/v1.13.0：OBS設定の show_venue を対戦カードの venue 表示にも適用
        // v1.13.0：sport_id 別の設定を取得
        $tcard_sport_id = $config['sport_id'] ?? '';
        $tcard_obs_settings = function_exists( 'sposcor_get_obs_settings' )
            ? sposcor_get_obs_settings( $tcard_sport_id )
            : get_option( 'sposcor_obs_settings', [] );
        $tcard_show_venue = ! isset( $tcard_obs_settings['show_venue'] ) || ! empty( $tcard_obs_settings['show_venue'] );

        foreach ( $rounds as $round_num => $round_matches ) :
            $is_third = ($round_num === 99);
            $is_final = ($round_num === 30);  // 30=決勝の固定番号
            $first_m  = reset($round_matches);
            // ラベルは自動計算を優先（保存されたround_labelは参照しない）
            $r_label = $round_names[$round_num] ?? ($round_num . __( 'Round', 'sposcor-table-tennis' ));
            if ( $is_third ) $r_label = __('3rd Place Match', 'sposcor-table-tennis');

            $col_color = $ds['text_secondary'];
        ?>
        <!-- ラウンドヘッダー（トーナメントのみ） -->
        <?php if ( $t_format_front === 'tournament' && ! $is_strip ) : ?>
        <div style="padding:10px 4px 4px;font-size:11px;font-weight:600;color:<?php echo esc_attr( $col_color ); ?>;letter-spacing:.08em;text-transform:uppercase;">
            <?php echo esc_html($r_label); ?>
        </div>
        <?php else : ?>
        <div style="margin-top:4px;"></div>
        <?php endif; ?>

        <!-- その回の試合一覧 -->
        <?php
        // リーグ戦：全試合が「force_list」対象なし
        $force_list  = ($t_format_front === 'tournament') && ($is_final || $is_third);
        // グリッド表示：「⊞ 2 Columns」の設定どおり 2 列で固定する。
        // auto-fit だと画面が広いほど 3 列・4 列と増えてしまい、設定名と挙動が食い違う。
        // 狭い端末ではメディアクエリ（max-width:640px）が 1 カラムに落とす。
        $grid_cols   = (!$force_list && ($td['match_layout'] ?? 'list') === 'grid') ? 'repeat(2,minmax(0,1fr))' : '1fr';
        ?>
        <?php if ( $is_strip ) : ?>
        <div class="sposcor-t-strip" data-tid="<?php echo esc_attr( $tournament_id ); ?>" role="list" style="display:flex;gap:10px;overflow-x:auto;overscroll-behavior-x:contain;scroll-snap-type:x proximity;-webkit-overflow-scrolling:touch;padding:2px 2px 10px;align-items:stretch;">
        <?php else : ?>
        <div class="sposcor-t-<?php echo esc_attr( $tournament_id ); ?>" style="display:grid;gap:8px;grid-template-columns:<?php echo esc_attr( $grid_cols ); ?>;grid-auto-rows:1fr;align-items:stretch;padding:0;">
        <?php endif; ?>
        <?php foreach ( $round_matches as $strip_i => $m ) :
            $h_name  = $m['h_name'] ?? '';
            $v_name  = $m['v_name'] ?? '';
            $h_abbr  = $m['h_abbr'] ?? $h_name;
            $v_abbr  = $m['v_abbr'] ?? $v_name;
            $h_color = $m['h_color'] ?? '#1D4ED8';
            $v_color = $m['v_color'] ?? '#DC2626';
            $h_emoji        = $m['h_emoji']        ?? '';
            $v_emoji        = $m['v_emoji']        ?? '';

            // game_idがあれば試合投稿の最新ロゴ情報を直接参照（大会カードと試合の差異を解消）
            $game_id_logo = absint($m['game_id'] ?? 0);
            if ( $game_id_logo ) {
                $gd_logo = sposcor_get_meta($game_id_logo);
                $m['h_logo_type'] = $gd_logo['h_logo_type'] ?? $m['h_logo_type'] ?? 'mono';
                $m['v_logo_type'] = $gd_logo['v_logo_type'] ?? $m['v_logo_type'] ?? 'mono';
                $m['h_logo_id']   = isset($gd_logo['h_logo_id']) ? $gd_logo['h_logo_id'] : ($m['h_logo_id'] ?? 0);
                $m['v_logo_id']   = isset($gd_logo['v_logo_id']) ? $gd_logo['v_logo_id'] : ($m['v_logo_id'] ?? 0);
                $m['h_emoji']     = $gd_logo['h_emoji'] ?? $m['h_emoji'] ?? '';
                $m['v_emoji']     = $gd_logo['v_emoji'] ?? $m['v_emoji'] ?? '';
            }

            $h_logo_id     = absint($m['h_logo_id'] ?? 0);
            $v_logo_id     = absint($m['v_logo_id'] ?? 0);
            $h_logo_url    = $h_logo_id ? wp_get_attachment_image_url($h_logo_id,'thumbnail') : '';
            $v_logo_url    = $v_logo_id ? wp_get_attachment_image_url($v_logo_id,'thumbnail') : '';
            $h_logo_type = $m['h_logo_type'] ?? ( $h_logo_url ? 'image' : ( !empty($m['h_emoji']) ? 'emoji' : 'mono' ) );
            $v_logo_type = $m['v_logo_type'] ?? ( $v_logo_url ? 'image' : ( !empty($m['v_emoji']) ? 'emoji' : 'mono' ) );
            if ( $h_logo_type === 'tabler' ) $h_logo_type = 'mono';
            if ( $v_logo_type === 'tabler' ) $v_logo_type = 'mono';
            // パデル：「Show logo on scoreboard」を大会カードに連動。
            // game 連携があれば game、無ければカード保存の値（sposcor_table_tennis_tournament_show_logo が両対応）。
            $h_show_logo = function_exists( 'sposcor_table_tennis_tournament_show_logo' ) ? sposcor_table_tennis_tournament_show_logo( $m, 'h' ) : ! empty( $m['h_show_logo'] );
            $v_show_logo = function_exists( 'sposcor_table_tennis_tournament_show_logo' ) ? sposcor_table_tennis_tournament_show_logo( $m, 'v' ) : ! empty( $m['v_show_logo'] );
            $h_emoji = $m['h_emoji'] ?? '';
            $v_emoji = $m['v_emoji'] ?? '';
            $h_score = $m['h_score'] ?? null;
            $v_score = $m['v_score'] ?? null;
            $status  = $m['status'] ?? 'scheduled';
            $date    = $m['date']   ?? '';
            $time    = $m['time']   ?? '';
            $venue   = $m['venue']  ?? '';
            $game_id = absint($m['game_id'] ?? 0);

            // スコア：matchesのスコアを優先
            // game_idから取得するのはstatusがscheduled以外の時のみ
            // （予定の試合に古い試合スコアが混入しないようにする）
            if ( ($h_score === null || $h_score === '') && $game_id ) {
                $gd         = sposcor_get_meta($game_id);
                $gd_status  = $gd['status'] ?? 'scheduled';
                // scheduled（予定）でない場合のみスコアを取得
                if ( $gd_status !== 'scheduled' ) {
                    $h_score = method_exists($engine,'total_score') ? $engine->total_score($gd,'h') : 0;
                    $v_score = method_exists($engine,'total_score') ? $engine->total_score($gd,'v') : 0;
                }
                $status = $gd_status;
            }

            $has_score = ($h_score !== null && $h_score !== '');
            $is_done   = ($status === 'final');     // 終了試合のみ勝敗確定
            $is_live   = ($status === 'live');       // ライブ中（勝敗未確定）
            // ライブ中の試合が1つでもあれば、大会表示の自動更新を最初から ON にする（shared 1.13.2 と同じ）。
            if ( $is_live ) {
                $sposcor_t_any_live = true;
            }

            // ── 勝敗判定（終了試合のみ） ──
            $hs = intval($h_score); $vs = intval($v_score);
            $h_win = $is_done && $has_score && $hs > $vs;
            $v_win = $is_done && $has_score && $vs > $hs;
            $is_draw = $is_done && $has_score && $hs === $vs;

            // ── 不戦勝・シード ──
            // walkover_winner: 'h'|'v'|'' （不戦勝の勝者）
            // is_bye: シード（相手なしで次へ）
            $walkover = $m['walkover'] ?? '';   // 'h' or 'v' or ''
            // 試合の編集画面で Walkover が選ばれていれば、その試合の不戦勝として扱う（shared 1.13.2 と同じ）。
            $game_forfeit = '';
            if ( '' === $walkover && $game_id ) {
                $game_forfeit = (string) get_post_meta( $game_id, '_sposcor_forfeit', true );
                if ( 'h' === $game_forfeit ) {
                    $walkover = 'v';
                } elseif ( 'v' === $game_forfeit ) {
                    $walkover = 'h';
                } else {
                    $game_forfeit = '';
                }
            }
            $is_bye   = !empty($m['is_bye']);
            if ( $walkover === 'h' ) { $h_win = true; $v_win = false; $is_draw = false; }
            if ( $walkover === 'v' ) { $v_win = true; $h_win = false; $is_draw = false; }

            // ── 2列レイアウトか ──
            $is_grid = (($td['match_layout'] ?? 'list') === 'grid') && !$force_list;

            // チームカラー補正
            $h_color_adj = sposcor_adjust_team_color($h_color, $ds['theme_mode'] ?? 'light');
            $v_color_adj = sposcor_adjust_team_color($v_color, $ds['theme_mode'] ?? 'light');
            $h_light = sposcor_is_light_color($h_color_adj);
            $v_light = sposcor_is_light_color($v_color_adj);

            // ロゴ（675〜680行目で既に定義済み・ここは削除）
        ?>
        <?php
            // 詳細URL
            $game_url = '';
            if ( $game_id ) {
                $g_post = get_post($game_id);
                if ( $g_post && $g_post->post_status === 'publish' ) {
                    $g_tid = intval(get_post_meta($game_id, '_sposcor_tournament_id', true));
                    if ( $g_tid === $tournament_id ) {
                        $game_url = get_permalink($game_id);
                    }
                }
            }
            if ( !empty($m['url']) ) $game_url = $m['url'];

            // 背景画像（shared 1.15.0）：黒い層を重ね、このカードの文字は白にする。
            // $ds をカードごとに差し替えるので、元の値を取っておいてループ後に戻す。
            if ( ! isset( $sposcor_ds_base ) ) $sposcor_ds_base = $ds;
            $ds = $sposcor_ds_base;
            $sposcor_card_bg = function_exists( 'sposcor_pro_bg_css_for' ) ? sposcor_pro_bg_css_for( $ds, 'card', array( $game_id, $tournament_id ) ) : '';
            if ( '' !== $sposcor_card_bg && function_exists( 'sposcor_pro_bg_text_colors' ) ) $ds = sposcor_pro_bg_text_colors( $ds );

            // ステータスバッジ定義
            $status_badges = [
                'scheduled' => [__('Scheduled', 'sposcor-table-tennis'),   '#DBEAFE','#1E40AF'],
                'live'      => [__('Live', 'sposcor-table-tennis'), '#FEE2E2','#991B1B'],
                'final'     => [__('Final', 'sposcor-table-tennis'),   '#D1FAE5','#065F46'],
                'postponed' => [__('Postponed', 'sposcor-table-tennis'),   '#FEF3C7','#92400E'],
                'cancelled' => [__('Cancelled', 'sposcor-table-tennis'),   '#E5E7EB','#6B7280'],
            ];
            list($badge_label, $badge_bg, $badge_fg) = $status_badges[$status] ?? [__('Scheduled', 'sposcor-table-tennis'),'#DBEAFE','#1E40AF'];
            // 不戦勝バッジ上書き
            // リーグ戦は競技の言い方（卓球は W.O.）、トーナメントは今までどおり「不戦勝」（shared 1.13.5 と同じ）。
            $ff_card_terms = ( 'tournament' !== $t_format_front && function_exists( 'sposcor_shared_forfeit_terms' ) ) ? sposcor_shared_forfeit_terms( $config ) : null;
            if ( $walkover ) { $badge_label = $ff_card_terms ? $ff_card_terms['badge'] : __('Walkover', 'sposcor-table-tennis'); $badge_bg = '#FAEEDA'; $badge_fg = '#854F0B'; }

            // v1.3.0：sport-aware な期間ラベル取得
            // v1.3.4：本来の仕様に戻す。game_id があり、かつライブ中の場合のみ期間ラベルを表示。
            //         対戦カードのみ（game_id=0）では非表示が正しい挙動。
            $inning_label = '';
            if ( $is_live && $game_id ) {
                $g_data = sposcor_get_meta( $game_id );
                if ( is_array( $g_data ) && ! empty( $g_data ) ) {
                    $sport_id = $config['sport_id'] ?? '';

                    // baseball / 不明 の場合、最初に baseball ロジックで初期化
                    // v1.14.72：Generic Match ('match') は除外（野球イニング表示を出さない）
                    if ( in_array( $sport_id, [ 'baseball', '', 'unknown' ], true )
                         && function_exists( 'sposcor_guess_current_inning' ) ) {
                        $units_h = (array) ( $g_data['score_units_h'] ?? [] );
                        $units_v = (array) ( $g_data['score_units_v'] ?? [] );
                        list( $inn_num, $inn_half ) = sposcor_guess_current_inning( $units_h, $units_v );
                        if ( $inn_num > 0 ) {
                            $half_short   = ( $inn_half === 'bottom' ) ? 'bot' : 'top';
                            $inning_label = sposcor_inning_label( $inn_num, $half_short );
                        }
                    }

                    // フィルタを通して各スポーツに上書きの機会を与える
                    $filtered = apply_filters(
                        'sposcor_tournament_period_label',
                        $inning_label,
                        $g_data,
                        $config
                    );
                    if ( is_string( $filtered ) ) {
                        $inning_label = $filtered;
                    }
                }
            }

            // 1チーム分の行を出力するクロージャ（v1.8.0：ピリオド数字 + PK 括弧対応）
            // セット欄の幅：タイブレーク「7(5)」があるカードは広くする（狭いと括弧の途中で折り返す）。
            // 値は下でセット別スコアを取得したあとに決まるので、参照で受ける。
            $pc_wide = false;
            $render_side = function($abbr, $name, $logo_url, $color, $emoji, $logo_type, $score, $is_win, $is_lose, $extra_mark = '', $period_values = [], $pk_value = null, $players = [], $show_logo = true, $any_logo = true) use ($ds, &$pc_wide) {
                $nm_color  = $is_lose ? $ds['text_muted'] : $ds['text_primary'];
                $nm_weight = $is_win ? '700' : '400';
                $logo_op   = $is_lose ? '0.5' : '1';
                $sub_color = $is_lose ? $ds['text_muted'] : $ds['text_secondary'];
                ob_start();
                ?>
                <div style="display:flex;align-items:center;gap:8px;padding:3px 0;min-width:0;">
                    <?php if ( $any_logo ): // どちらかが show_logo ON のときだけロゴ列を確保（スコアボードと同じ挙動・頭揃え） ?>
                    <span style="width:30px;flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;opacity:<?php echo esc_attr( $logo_op ); ?>;">
                    <?php
                    // パデル：モノグラムは出さない（絵文字・画像の2択のみ）。
                    // show_logo が ON かつ実体（画像/絵文字）があるときだけ描画。無ければ空欄（頭揃えは維持）。
                    if ( $show_logo && ( ( $logo_type === 'image' && $logo_url ) || ( $logo_type === 'emoji' && $emoji !== '' ) ) ) {
                        echo wp_kses( sposcor_team_logo_html( $logo_url, $color, $emoji, $abbr, '30px', $logo_type, $abbr ), sposcor_table_tennis_allowed_html() );
                    }
                    ?>
                    </span>
                    <?php endif; ?>
                    <span style="display:flex;flex-direction:column;min-width:0;flex:1;">
                        <?php if ( ! empty( $players ) ): // パデル：選手2名2段＋所属（スコアボードと同じ体裁） ?>
                        <?php foreach ( $players as $ppi => $pp ): ?>
                        <span style="font-size:13px!important;font-weight:<?php echo esc_attr( $nm_weight ); ?>!important;color:<?php echo esc_attr( $nm_color ); ?>!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3!important;"><?php echo esc_html( $pp['name'] ); ?><?php if ( $is_win && $ppi === 0 && ! $extra_mark ): ?> <span style="color:<?php echo esc_attr( $ds['score_run_color'] ?? '#0F6E56' ); ?>!important;font-size:11px!important;">▲</span><?php endif; ?><?php if ( $extra_mark && $ppi === 0 ): ?> <span style="font-size:10px!important;padding:1px 6px;border-radius:10px;background:#FAEEDA!important;color:#854F0B!important;"><?php echo esc_html( $extra_mark ); ?> ▲</span><?php endif; ?></span>
                        <?php if ( $pp['aff'] !== '' ): ?>
                        <span style="font-size:11px!important;color:<?php echo esc_attr( $ds['text_muted'] ); ?>!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.2!important;"><?php echo esc_html( $pp['aff'] ); ?></span>
                        <?php endif; ?>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <?php if ($abbr && $abbr !== $name): ?>
                        <span style="font-size:13px!important;font-weight:<?php echo esc_attr( $nm_weight ); ?>!important;color:<?php echo esc_attr( $nm_color ); ?>!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;line-height:1.3!important;"><?php echo esc_html($abbr); ?><?php if ($is_win && !$extra_mark): ?> <span style="color:<?php echo esc_attr( $ds['score_run_color'] ?? '#0F6E56' ); ?>!important;font-size:11px!important;">▲</span><?php endif; ?><?php if ($extra_mark): ?> <span style="font-size:10px!important;padding:1px 6px;border-radius:10px;background:#FAEEDA!important;color:#854F0B!important;"><?php echo esc_html($extra_mark); ?> ▲</span><?php endif; ?></span>
                        <?php endif; ?>
                        <span style="font-size:12px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;white-space:normal;word-break:break-word;line-height:1.3!important;"><?php echo esc_html($name); ?></span>
                        <?php endif; // players ?>
                    </span>
                    <?php if ( ! empty( $period_values ) ): ?>
                    <span class="sposcor-pc-row" style="display:flex;gap:4px;flex-shrink:0;align-items:center;padding:0 3px;">
                        <?php foreach ( $period_values as $pv ):
                            // "7(5)" は数字と括弧（タイブレーク）に分け、括弧は小さく出す
                            $pv_main = (string) $pv; $pv_tb = '';
                            $pv_pos  = strpos( $pv_main, '(' );
                            if ( false !== $pv_pos ) { $pv_tb = substr( $pv_main, $pv_pos ); $pv_main = substr( $pv_main, 0, $pv_pos ); }
                            ?>
                        <span class="sposcor-pc-num<?php echo $pc_wide ? ' sposcor-pc-wide' : ''; ?>" style="font-size:12px!important;color:<?php echo esc_attr( $sub_color ); ?>!important;font-weight:500;font-variant-numeric:tabular-nums;width:<?php echo $pc_wide ? '34' : '22'; ?>px;text-align:center;line-height:1;flex-shrink:0;white-space:nowrap;"><?php echo esc_html( $pv_main ); ?><?php if ( '' !== $pv_tb ) : ?><span style="font-size:0.75em;opacity:.8;"><?php echo esc_html( $pv_tb ); ?></span><?php endif; ?></span>
                        <?php endforeach; ?>
                    </span>
                    <?php endif; ?>
                    <?php
                    // 数字スコアは大きく、文字（棄権・—）は小さく
                    $score_is_num = is_numeric($score);
                    $score_size = $score_is_num ? '20px' : '12px';
                    ?>
                    <span style="font-size:<?php echo esc_attr( $score_size ); ?>;font-weight:<?php echo esc_attr( $is_win ? '700' : '500' ); ?>;<?php echo ( $score_is_num && ! empty( $ds['score_italic'] ) ) ? 'font-style:italic;' : ''; ?>color:<?php echo esc_attr( $is_lose ? $ds['text_muted'] : $ds['text_primary'] ); ?>;min-width:38px;text-align:right;flex-shrink:0;line-height:1;">
                        <?php echo esc_html( $score ); ?><?php if ( $pk_value !== null ): ?><span style="font-size:11px;color:<?php echo esc_attr( $sub_color ); ?>;font-weight:600;margin-left:1px;">(<?php echo esc_html($pk_value); ?>)</span><?php endif; ?>
                    </span>
                </div>
                <?php
                return ob_get_clean();
            };

            // スコア表示文字列
            $ff_loser_txt = $ff_card_terms ? $ff_card_terms['loser_score'] : __('Forfeit', 'sposcor-table-tennis');
            $h_score_disp = $has_score ? intval($h_score) : ( $walkover === 'h' ? '—' : ( $walkover === 'v' ? $ff_loser_txt : '—' ) );
            $v_score_disp = $has_score ? intval($v_score) : ( $walkover === 'v' ? '—' : ( $walkover === 'h' ? $ff_loser_txt : '—' ) );
            if ( !$has_score && !$walkover && $status==='scheduled' ) { $h_score_disp = '—'; $v_score_disp = '—'; }

            // 引き分けマーク
            $h_mark = $is_draw ? esc_html__('D', 'sposcor-table-tennis') : '';
            $v_mark = $is_draw ? esc_html__('D', 'sposcor-table-tennis') : '';
        ?>
        <?php
        // カード全体を試合ページへのリンクにする（「More ›」はそのまま残し、その範囲をカード全体に広げる）。
        if ( $game_url && function_exists( 'sposcor_shared_card_link_css' ) ) {
            sposcor_shared_card_link_css();
        }
        ?>
        <div class="sposcor-t-card<?php echo $game_url ? ' sposcor-t-card--link' : ''; ?>" style="position:relative;background:<?php echo esc_attr( $ds['match_card_bg'] ?? $ds['card_bg'] ); ?>!important;<?php echo esc_attr( $sposcor_card_bg ); ?>padding:<?php echo esc_attr( $ds['match_card_padding_y'] ?? '15px' ); ?> <?php echo esc_attr( $ds['match_card_padding_x'] ?? '20px' ); ?>;border-radius:<?php echo esc_attr( $ds['match_card_radius'] ?? '8px' ); ?>;display:flex;flex-direction:column;height:100%;box-sizing:border-box;<?php
            if ( $is_strip ) {
                $strip_is_next = ( $strip_i === $strip_next_idx );
                echo 'flex:0 0 auto;width:min(calc(100% - 2.75rem),16.5rem);scroll-snap-align:start;';
                if ( $strip_is_next ) {
                    echo 'box-shadow:inset 0 0 0 2px ' . esc_attr( $strip_accent ) . ';';
                }
            }
            ?>"<?php if ( $is_strip ) : ?> role="listitem"<?php if ( $strip_i === $strip_next_idx ) : ?> data-next="1"<?php endif; ?><?php endif; ?>>
            <!-- 1段目：ステータスバッジ + 詳細リンク -->
            <div style="display:flex;align-items:center;gap:8px;padding:2px 0 4px;">
                <span style="font-size:11px!important;padding:2px 8px;border-radius:20px;background:<?php echo esc_attr( $badge_bg ); ?>!important;color:<?php echo esc_attr( $badge_fg ); ?>!important;white-space:nowrap;display:inline-flex;align-items:center;gap:4px;line-height:1.4;">
                    <?php if ($status === 'live'): ?><span style="animation:sposcor-blink 1s infinite;font-size:8px;line-height:1;">●</span><?php endif; ?><?php echo esc_html($badge_label); ?>
                </span>
                <?php if ( $is_strip && $strip_i === $strip_next_idx && 'scheduled' === $status ) : ?>
                <span style="font-size:11px!important;padding:2px 8px;border-radius:20px;border:1px solid <?php echo esc_attr( $strip_accent ); ?>;color:<?php echo esc_attr( $strip_accent ); ?>!important;white-space:nowrap;line-height:1.4;"><?php echo esc_html__( 'Next match', 'sposcor-table-tennis' ); ?></span>
                <?php endif; ?>
                <?php if ( $is_strip && ! empty( $m['_strip_round'] ) ) : ?>
                <span style="font-size:11px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;white-space:nowrap;line-height:1.4;overflow:hidden;text-overflow:ellipsis;min-width:0;"><?php echo esc_html( $m['_strip_round'] ); ?></span>
                <?php endif; ?>
                <?php if ($is_live && $inning_label): ?>
                <span style="font-size:11px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;font-weight:500;white-space:nowrap;line-height:1.4;"><?php echo esc_html($inning_label); ?></span>
                <?php endif; ?>
                <?php if ($game_url): ?>
                <a class="sposcor-t-more" href="<?php echo esc_url($game_url); ?>" style="margin-left:auto;font-size:12px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;text-decoration:none;white-space:nowrap;opacity:0.7;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.7'"><?php echo esc_html__('More ›', 'sposcor-table-tennis'); ?></a>
                <?php endif; ?>
            </div>
            <!-- 2段目：日付時刻 + 会場名（v1.13.18：OBS 設定と独立、$venue があれば常に表示） -->
            <?php $disp_venue = $venue; ?>
            <?php if ($date || $disp_venue): ?>
            <div style="padding:0 0 8px;font-size:12px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;line-height:1.4;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <?php if ($date): ?><span style="font-size:inherit!important;white-space:nowrap;"><?php
                    // 日付と時刻は試合ページと同じ書式で出す（日付はサイトの言語、時刻はサイトの時刻形式）
                    $date_ts   = strtotime( (string) $date );
                    $date_disp = $date_ts ? date_i18n( _x( 'Y/n/j (D)', 'date format', 'sposcor-table-tennis' ), $date_ts ) : $date;
                    echo esc_html( $date_disp . ( $time ? ' ' . sposcor_table_tennis_format_time( $time ) : '' ) );
                    ?></span><?php endif; ?>
                <?php if ($date && $disp_venue): ?><span style="font-size:inherit!important;opacity:0.5;" aria-hidden="true">/</span><?php endif; ?>
                <?php if ($disp_venue): ?><span style="font-size:inherit!important;overflow:hidden;text-overflow:ellipsis;"><?php echo esc_html($disp_venue); ?></span><?php endif; ?>
            </div>
            <?php else: ?>
            <div style="padding-bottom:4px;"></div>
            <?php endif; ?>

            <!-- 対戦（縦二段） -->
            <?php
            // v1.8.0：構造化データを取得（ピリオドラベル + 各チーム数字 + PK）
            // 各スポーツプラグインが sposcor_match_card_periods フィルタにフックして自身のデータを返す。
            // 戻り値の形式：[ 'labels' => ['1H','2H','ET1','ET2'], 'h' => [1,1,0,0], 'v' => [1,1,0,0], 'pk' => ['h'=>6,'v'=>5] ]
            // 横並び（strip）のカードは幅が狭いので、ピリオドごとの数字は出さず合計だけにする。
            $periods_data = ( $is_bye || $is_strip ) ? null : apply_filters( 'sposcor_match_card_periods', null, $m, $config );
            $p_labels = []; $p_h = []; $p_v = []; $p_pk_h = null; $p_pk_v = null;
            if ( is_array( $periods_data ) ) {
                $p_labels = isset( $periods_data['labels'] ) ? (array) $periods_data['labels'] : [];
                $p_h      = isset( $periods_data['h'] )      ? (array) $periods_data['h']      : [];
                $p_v      = isset( $periods_data['v'] )      ? (array) $periods_data['v']      : [];
                if ( ! empty( $periods_data['pk'] ) && is_array( $periods_data['pk'] ) ) {
                    $pkh = $periods_data['pk']['h'] ?? null;
                    $pkv = $periods_data['pk']['v'] ?? null;
                    if ( $pkh !== null && $pkv !== null && ( intval($pkh) > 0 || intval($pkv) > 0 ) ) {
                        $p_pk_h = intval( $pkh );
                        $p_pk_v = intval( $pkv );
                    }
                }
            }
            // タイブレーク（括弧つきの値）が 1 つでもあれば、このカードのセット欄を広くする
            foreach ( array_merge( $p_h, $p_v ) as $pc_val ) {
                if ( false !== strpos( (string) $pc_val, '(' ) ) { $pc_wide = true; break; }
            }
            ?>
            <?php
            // パデル：選手2名＋所属を game_id の試合postから取得（periods と同じ h/v 突合で入替）
            $pair_h = function_exists( 'sposcor_table_tennis_tournament_pair_players' ) ? sposcor_table_tennis_tournament_pair_players( $m, 'h' ) : array();
            $pair_v = function_exists( 'sposcor_table_tennis_tournament_pair_players' ) ? sposcor_table_tennis_tournament_pair_players( $m, 'v' ) : array();
            // ロゴ列を確保するか（スコアボードと同じく、どちらかが show_logo ON のときだけ）
            $any_logo_card = ! empty( $h_show_logo ) || ! empty( $v_show_logo );
            ?>
            <?php if ($is_bye): ?>
                <?php echo wp_kses( $render_side($h_abbr, $h_name, $h_logo_url, $h_color_adj, $h_emoji, $h_logo_type, '', true, false, __('BYE', 'sposcor-table-tennis'), [], null, $pair_h, $h_show_logo, $any_logo_card), sposcor_table_tennis_allowed_html() ); ?>
                <div style="font-size:12px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;padding:4px 0 2px;">↑ BYE</div>
            <?php else: ?>
                <?php echo wp_kses( $render_side($h_abbr, $h_name, $h_logo_url, $h_color_adj, $h_emoji, $h_logo_type, $h_score_disp, $h_win, $v_win || ($walkover==='v'), '', $p_h, $p_pk_h, $pair_h, $h_show_logo, $any_logo_card), sposcor_table_tennis_allowed_html() ); ?>
                
                <?php echo wp_kses( $render_side($v_abbr, $v_name, $v_logo_url, $v_color_adj, $v_emoji, $v_logo_type, $v_score_disp, $v_win, $h_win || ($walkover==='h'), '', $p_v, $p_pk_v, $pair_v, $v_show_logo, $any_logo_card), sposcor_table_tennis_allowed_html() ); ?>
            <?php endif; ?>

            <?php if ( ! empty( $p_labels ) ): ?>
            <!-- ピリオドラベル行（チーム行の下に表示・列幅はチーム行と完全一致）
                 上側に置くと、ピリオドなし試合カード（BYE/シード戦/野球など）と並んだとき
                 高さがズレるため、横並び時に揃うよう下側に配置。 -->
            <div class="sposcor-pc-label-row" style="display:flex;align-items:center;gap:8px;padding:2px 0 0;">
                <span style="width:30px;flex-shrink:0;"></span>
                <span style="flex:1;min-width:0;"></span>
                <span class="sposcor-pc-row" style="display:flex;gap:4px;flex-shrink:0;align-items:center;padding:0 3px;">
                    <?php foreach ( $p_labels as $pl ): ?>
                    <span class="sposcor-pc-label<?php echo $pc_wide ? ' sposcor-pc-wide' : ''; ?>" style="font-size:9px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;font-weight:500;width:<?php echo $pc_wide ? '34' : '22'; ?>px;text-align:center;opacity:0.75;line-height:1;letter-spacing:0.02em;flex-shrink:0;"><?php echo esc_html($pl); ?></span>
                    <?php endforeach; ?>
                </span>
                <span style="min-width:38px;flex-shrink:0;"></span>
            </div>
            <?php endif; ?>

            <?php
            // ─── 補助スコア行フック（後方互換：旧仕様の sposcor_render_periods_html）
            // 新フィルタ sposcor_match_card_periods が何も返さなかった場合のみ実行
            if ( ! $is_bye && ! $is_strip && empty( $p_labels ) && function_exists('sposcor_render_periods_html') ) {
                $periods_html = sposcor_render_periods_html($m, $ds);
                if ( $periods_html !== '' ) {
                    echo wp_kses( $periods_html, sposcor_table_tennis_allowed_html() );
                }
            }
            ?>

            <!-- 備考欄（値がある時のみ表示） -->
            <?php $note = trim($m['note'] ?? ''); if ($note): ?>
            <div style="margin-top:8px;padding:0;background:transparent;font-size:12px!important;color:<?php echo esc_attr( $ds['text_secondary'] ); ?>!important;line-height:1.5;">
                <?php echo esc_html($note); ?>
            </div>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php
        // 背景画像でカードごとに差し替えた $ds を元に戻す（shared 1.15.0）。
        if ( isset( $sposcor_ds_base ) ) { $ds = $sposcor_ds_base; unset( $sposcor_ds_base ); }
        ?>

        <?php ob_start(); ?>
        @keyframes sposcor-blink { 0%,100%{opacity:1;} 50%{opacity:0.3;} }
        <?php sposcor_table_tennis_front_css( ob_get_clean() ); ?>

        <?php endif; ?>
        <?php
        // 大会のリンクボタン（Pro・shared/links.php）。試合カードの下にまとめて出す。
        // 枠の中に置くので、自動更新（inner_only）でも一緒に描き直される。
        if ( function_exists( 'sposcor_links_tournament_html' ) ) {
            echo wp_kses( sposcor_links_tournament_html( $tournament_id, $config, $ds ), sposcor_table_tennis_allowed_html() );
        }
        ?>
<!--SPOSCOR_T_INNER_END-->
        </div><!-- /inner -->
    </div>

    <?php // v5.16.1〜：大会画面にもクレジット表示（Free / Invited プランで表示） ?>
    <?php echo wp_kses( sposcor_credit_html( $config ), sposcor_table_tennis_allowed_html() ); ?>

    <?php ob_start(); ?>
    // 他のJSエラーの影響を受けないよう、関数登録を最初に確実に行う
    (function(){
        try {
        var TID_T   = <?php echo esc_html( (int)$tournament_id ); ?>;
        // 描画時点で競技は確定している。投稿タイプからの逆引きに頼らず明示的に渡す。
        var SPORT_T = '<?php echo esc_js( $config['sport_id'] ?? '' ); ?>';
        var NONCE_T = '<?php echo esc_js($t_nonce); ?>';
        // 画面上の要素 ID（同じ大会を 2 回置いたときは「157-2」のように番号付き）
        var UID_T   = '<?php echo esc_js( $t_uid ); ?>';
        // 横並び（layout="strip"）で表示したときは、更新後も横並びで返してもらう。
        // ※ esc_js() は & を &amp; に変えるので、& は JS 側で付ける（以前はここで layout が届かず、更新すると全試合の一覧に戻っていた）。
        var LAYOUT_T = '<?php echo esc_js( $strip_override ? 'strip' : '' ); ?>';
        // header="hide" で置いたときは、更新後もヘッダーなしで返してもらう。
        var HEADER_T = '<?php echo esc_js( sposcor_shared_t_header_hidden( $tournament_id ) ? 'hide' : '' ); ?>';
        var AJAX_T  = '<?php echo esc_js($t_ajax); ?>';
        var INTERVAL_T = 30000;
        // ライブ中の試合があるときは、ボタンを押さなくても自動更新を ON にして始める。
        var AUTO_START_T = <?php echo ! empty( $sposcor_t_any_live ) ? 'true' : 'false'; ?>;
        var autoTimer_T = null;
        var autoOn_T = false;

        function fetchTournament() {
            var xhr = new XMLHttpRequest();
            var url = AJAX_T + '?action=sposcor_tournament_html&tournament_id=' + TID_T + '&sport=' + encodeURIComponent(SPORT_T) + '&nonce=' + NONCE_T + (LAYOUT_T ? '&layout=' + LAYOUT_T : '') + (HEADER_T ? '&header=' + HEADER_T : '') + '&_=' + Date.now();
            console.log('[SPOSCOR T] fetch start:', url);
            xhr.open('GET', url, true);
            xhr.onload = function() {
                console.log('[SPOSCOR T] xhr.status=', xhr.status, 'responseLen=', xhr.responseText.length);
                if (xhr.status !== 200) {
                    console.error('[SPOSCOR T] HTTP error', xhr.status, xhr.responseText.substring(0, 500));
                    return;
                }
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (!res.success) {
                        console.error('[SPOSCOR T] response not success:', res);
                        return;
                    }
                    console.log('[SPOSCOR T] htmlLen=', (res.data && res.data.html ? res.data.html.length : 0));
                    var wrap = document.getElementById('sposcor-tournament-inner-' + UID_T);
                    if (wrap) {
                        // 横並び（strip）は中身を入れ替えると横の位置が 0 に戻り、少し後に元の位置へ戻るため一瞬ガタつく。
                        // 入れ替える前の位置を覚えておき、入れ替えた直後（画面に描かれる前）に戻す。
                        var keepX = [], oldStrips = wrap.querySelectorAll('.sposcor-t-strip'), si;
                        for (si = 0; si < oldStrips.length; si++) keepX.push(oldStrips[si].scrollLeft);
                        wrap.innerHTML = res.data.html;
                        var newStrips = wrap.querySelectorAll('.sposcor-t-strip');
                        for (si = 0; si < newStrips.length && si < keepX.length; si++) newStrips[si].scrollLeft = keepX[si];
                        console.log('[SPOSCOR T] DOM updated');
                    } else {
                        console.error('[SPOSCOR T] wrap element not found: sposcor-tournament-inner-' + TID_T);
                    }
                    var elLast = document.getElementById('sposcor-t-last-update-' + UID_T);
                    if (elLast) {
                        var now = new Date();
                        elLast.textContent = now.getHours() + ':' + String(now.getMinutes()).padStart(2,'0') + ' <?php echo esc_js(__('Updated', 'sposcor-table-tennis')); ?>';
                    }
                } catch(e) {
                    console.error('[SPOSCOR T] JSON parse error:', e, xhr.responseText.substring(0, 500));
                }
            };
            xhr.onerror = function() {
                console.error('[SPOSCOR T] xhr.onerror', xhr.status);
            };
            xhr.send();
        }

        // ローカル関数：このクロージャ内の autoOn_T を操作
        function localToggleAuto() {
            autoOn_T = !autoOn_T;
            var icon = document.getElementById('sposcor-t-auto-icon-' + UID_T);
            var lbl  = document.getElementById('sposcor-t-auto-label-' + UID_T);
            var btn  = document.getElementById('sposcor-t-btn-auto-' + UID_T);
            if (autoOn_T) {
                autoTimer_T = setInterval(fetchTournament, INTERVAL_T);
                fetchTournament();
                if (icon) icon.textContent = '▶';
                if (lbl)  lbl.textContent = '<?php echo esc_js( __('Auto-refresh ON', 'sposcor-table-tennis') ); ?>';
                if (btn)  btn.style.background = '#EFF6FF';
            } else {
                clearInterval(autoTimer_T);
                if (icon) icon.textContent = '⏸';
                if (lbl)  lbl.textContent = '<?php echo esc_js( __('Auto-refresh OFF', 'sposcor-table-tennis') ); ?>';
                if (btn)  btn.style.background = '#F8FAFC';
            }
        }

        // window登録（互換用、複数大会あると上書きされるが下位互換のため残す）
        window['sposcorTournamentManualUpdate'] = function(tid) {
            if (tid !== TID_T) return;
            fetchTournament();
        };

        // チャットボットなど他プラグインのイベント干渉を避けるため、addEventListenerで登録
        // クロージャ内のローカル関数を直接呼ぶことで、複数大会ある時の上書き問題を回避
        var btnManualT = document.getElementById('sposcor-t-btn-manual-' + UID_T);
        if (btnManualT) {
            btnManualT.addEventListener('click', function(e){
                e.stopPropagation();
                fetchTournament();
            }, true);
        }
        var btnAutoT = document.getElementById('sposcor-t-btn-auto-' + UID_T);
        if (btnAutoT) {
            btnAutoT.addEventListener('click', function(e){
                e.stopPropagation();
                localToggleAuto();
            }, true);
        }
        console.log('[SPOSCOR T] handlers registered for TID=', TID_T);
        if (AUTO_START_T) {
            localToggleAuto();
        }
        window['sposcorTournamentToggleAuto'] = function(tid) {
            if (tid !== TID_T) return;
            localToggleAuto();
        };
        } catch(e) {
            console.error('[SPOSCOR T] init error:', e);
        }
    })();
    <?php
    // Core のダミーハンドル（sposcor-core-frontend）に相乗りすると、その登録・出力
    // タイミングに依存して JS が出力されないことがある。shared 用のハンドルを
    // 自分で登録・enqueue して確実に footer へ出す。
    // ※ shared/ は全競技で同一内容にする必要があるため、競技名を含まない中立な
    //   ハンドル名とバージョン（Core のもの）を使う。
    $sposcor_shared_js = ob_get_clean();
    if ( ! wp_script_is( 'sposcor-shared-frontend', 'registered' ) ) {
        wp_register_script(
            'sposcor-shared-frontend',
            '',
            array(),
            defined( 'SPOSCOR_CORE_VERSION' ) ? SPOSCOR_CORE_VERSION : '1.0.0',
            true
        );
    }
    wp_enqueue_script( 'sposcor-shared-frontend' );
    wp_add_inline_script( 'sposcor-shared-frontend', $sposcor_shared_js );
    ?>
    <?php
    $full_html = ob_get_clean();

    // inner_onlyモードなら、マーカーコメント間の中身を抽出
    if ( $inner_only ) {
        $start = strpos( $full_html, '<!--SPOSCOR_T_INNER_START-->' );
        $end   = strpos( $full_html, '<!--SPOSCOR_T_INNER_END-->' );
        if ( $start !== false && $end !== false && $end > $start ) {
            $start += strlen('<!--SPOSCOR_T_INNER_START-->');
            return substr( $full_html, $start, $end - $start );
        }
        // 抽出失敗時は全体を返す（フォールバック）
        return $full_html;
    }

    return $full_html;
}
} // function_exists sposcor_table_tennis_render_tournament

if ( ! function_exists( 'sposcor_table_tennis_format_time' ) ) {
/**
 * 試合の時刻を、サイトの時刻形式（設定 → 一般 → 時刻形式）で整形する。
 * Core の sposcor_format_time() があればそれを使う。
 */
function sposcor_table_tennis_format_time( $time ) {
	if ( function_exists( 'sposcor_format_time' ) ) {
		return sposcor_format_time( $time );
	}
	// Core 1.2.0 より前：同じ処理をここで行う。
	$time = trim( (string) $time );
	if ( '' === $time || ! preg_match( '/^(\d{1,2}):(\d{2})$/', $time, $m ) || (int) $m[1] > 23 || (int) $m[2] > 59 ) {
		return $time;
	}
	$format = (string) get_option( 'time_format' );
	$format = (string) apply_filters( 'sposcor_time_format', '' !== $format ? $format : 'H:i' );
	return (string) wp_date( $format, gmmktime( (int) $m[1], (int) $m[2], 0, 1, 1, 2000 ), new DateTimeZone( 'UTC' ) );
}
}

if ( ! function_exists( 'sposcor_table_tennis_front_css' ) ) {
/**
 * ショートコードの中から CSS を確実に出力する。
 *
 * 本文の描画中に wp_add_inline_style( 'sposcor-core-style', … ) を呼んでも、CSS はページに出ない。
 * クラシックテーマでは <head> の出力が終わったあとで、ブロックテーマでは本体のスタイルが
 * まだ登録されていない時点で呼ばれるため。
 * そこで、src を持たない専用のハンドルをその場で登録して enqueue する
 * （クラシックテーマではフッター、ブロックテーマでは <head> に出力される）。
 * Core に sposcor_front_inline_css() があればそれを使う。
 *
 * @param string $css 出力する CSS。
 */
function sposcor_table_tennis_front_css( $css ) {
	if ( function_exists( 'sposcor_front_inline_css' ) ) {
		sposcor_front_inline_css( $css );
		return;
	}
	$css = trim( (string) $css );
	if ( '' === $css ) {
		return;
	}
	if ( ! wp_style_is( 'sposcor-table-tennis-inline', 'registered' ) ) {
		wp_register_style( 'sposcor-table-tennis-inline', false, array(), SPOSCOR_TABLE_TENNIS_VERSION );
	}
	wp_enqueue_style( 'sposcor-table-tennis-inline' );
	wp_add_inline_style( 'sposcor-table-tennis-inline', $css );
}
}

/**
 * [sposcor_result] をスコアカード上部方式（チーム・スコア・試合情報・リンクボタン＋「詳細」）で出す。
 * Core 1.2.3 以降で有効。古い Core ではこのフィルタが使われず、下の独自コンパクトカード（sposcor_result_card_html）のまま。
 */
add_filter(
	'sposcor_result_uses_scorecard',
	function ( $use, $config ) {
		return ( 'table_tennis' === ( $config['sport_id'] ?? '' ) ) ? true : $use;
	},
	10,
	2
);
