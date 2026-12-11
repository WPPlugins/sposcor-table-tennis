<?php
/**
 * Table Tennis SPOSCOR — OBS 配信ビューのスコアボード（sposcor_obs_render_scoreboard）
 *
 * ?obs=1&sb=1 のスコアボードを « セット別 » で描く。選手名は「名前を1行（/区切り）＋
 * 所属を各名前の真下」に自前で描画する（フロントの sposcor_table_tennis_header_names は
 * 固定19pxのため使わず、読みやすいよう大きめに出す）。先頭ロゴは無し。
 * 配色は OBS のバスケ版に合わせて « シンプルな単色 »（テーマ文字色＋淡色のみ、
 * 金色や色分けは使わない）にする。Light テーマでも消えないよう文字色は $tc['text']
 * /$tc['sub'] だけを使う。タイブレークは括弧で読みやすいサイズにする。
 *
 * 本ファイルは Free でも読み込む（OBS ビューは Pro 限定なので Free では発火しない）。
 *
 * @package Table Tennis SPOSCOR
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'sposcor_obs_render_scoreboard', function( $default, $post_id, $data, $config, $obs_settings ) {
	if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) {
		return $default;
	}
	if ( ! is_array( $data ) ) {
		return $default;
	}

	// テーマ配色＋フォントサイズ
	$settings = function_exists( 'sposcor_get_obs_settings' )
		? sposcor_get_obs_settings( $config['sport_id'] ?? '' )
		: (array) $obs_settings;
	$theme = in_array( $settings['theme'] ?? 'dark', array( 'dark', 'light', 'minimal' ), true ) ? $settings['theme'] : 'dark';
	$sb_fs = max( 10, min( 40, intval( $settings['sb_fs'] ?? 16 ) ) );

	$theme_colors = array(
		'dark'    => array( 'bg' => 'rgba(10,10,20,0.96)', 'text' => '#ffffff', 'sub' => 'rgba(255,255,255,0.55)', 'border' => 'rgba(255,255,255,0.15)' ),
		'light'   => array( 'bg' => 'rgba(255,255,255,0.98)', 'text' => '#0f172a', 'sub' => 'rgba(15,23,42,0.55)', 'border' => 'rgba(0,0,0,0.18)' ),
		'minimal' => array( 'bg' => 'rgba(15,23,42,0.85)', 'text' => '#ffffff', 'sub' => 'rgba(255,255,255,0.5)', 'border' => 'rgba(255,255,255,0.1)' ),
	);
	$tc  = $theme_colors[ $theme ];
	$b   = esc_attr( $tc['border'] );
	$txt = esc_attr( $tc['text'] );
	$sub = esc_attr( $tc['sub'] );

	// フロントのペア名ヘルパに渡す OBS 用デザイン（単色）
	$obs_ds = array(
		'text_primary'   => $tc['text'],
		'text_secondary' => $tc['sub'],
	);

	// 名前1行（/区切り・大きめ）＋所属を各名前の真下（グリッドで列を揃える）
	$names_html = function( $side ) use ( $data, $txt, $sub, $sb_fs ) {
		$ps = array();
		foreach ( (array) ( $data[ $side . '_players' ] ?? array() ) as $pl ) {
			$nm = trim( (string) ( $pl['name'] ?? '' ) );
			if ( $nm === '' ) { continue; }
			$ps[] = array( 'name' => $nm, 'aff' => trim( (string) ( $pl['aff'] ?? '' ) ) );
		}
		$name_fs = max( 16, (int) round( $sb_fs * 1.3 ) );
		$aff_fs  = max( 10, (int) round( $sb_fs * 0.78 ) );
		if ( empty( $ps ) ) {
			$fb = (string) ( $data[ $side . '_abbr' ] ?? '' );
			return '<div style="font-size:' . $name_fs . 'px;font-weight:700;color:' . $txt . ';">' . esc_html( $fb ) . '</div>';
		}
		$has_aff = false;
		foreach ( $ps as $p ) { if ( $p['aff'] !== '' ) { $has_aff = true; break; } }
		$cols = count( $ps ) * 2 - 1; // name, sep, name, ...
		$out  = '<div style="display:inline-grid;grid-template-columns:' . trim( str_repeat( 'auto ', $cols ) ) . ';column-gap:8px;row-gap:2px;align-items:baseline;">';
		// 名前行（/ 区切り）
		for ( $i = 0, $c = count( $ps ); $i < $c; $i++ ) {
			if ( $i > 0 ) {
				$out .= '<div style="font-size:' . $name_fs . 'px;font-weight:700;color:' . $sub . ';">/</div>';
			}
			$out .= '<div style="font-size:' . $name_fs . 'px;font-weight:700;line-height:1.2;color:' . $txt . ';white-space:nowrap;">' . esc_html( $ps[ $i ]['name'] ) . '</div>';
		}
		// 所属行（各名前の真下・列を揃える）
		if ( $has_aff ) {
			for ( $i = 0, $c = count( $ps ); $i < $c; $i++ ) {
				if ( $i > 0 ) { $out .= '<div></div>'; } // セパレータ「/」の下は空
				$out .= '<div style="font-size:' . $aff_fs . 'px;color:' . $sub . ';line-height:1.2;white-space:nowrap;">' . esc_html( $ps[ $i ]['aff'] ) . '</div>';
			}
		}
		$out .= '</div>';
		return $out;
	};

	// セットデータ
	$sh = (array) ( $data['set_score_h'] ?? array() );
	$sv = (array) ( $data['set_score_v'] ?? array() );
	$th = (array) ( $data['set_tb_h'] ?? array() );
	$tv = (array) ( $data['set_tb_v'] ?? array() );
	$n  = max( count( $sh ), count( $sv ), 1 );

	$h_sets = isset( $data['h_score'] ) ? intval( $data['h_score'] ) : 0;
	$v_sets = isset( $data['v_score'] ) ? intval( $data['v_score'] ) : 0;
	$order  = ( ( $data['scoreboard_order'] ?? 'h_top' ) === 'v_top' ) ? 'v_top' : 'h_top';

	// サイズ
	$rpad    = max( 6, (int) round( $sb_fs * 0.5 ) );
	$head_fs = max( 10, (int) round( $sb_fs * 0.85 ) );
	$num_fs  = max( 14, (int) round( $sb_fs * 1.2 ) );
	$tot_fs  = max( 16, (int) round( $sb_fs * 1.6 ) );
	$tb_fs   = max( 11, (int) round( $num_fs * 0.72 ) ); // タイブレーク：大きめ・括弧

	// セル：ゲーム数（例 "7" / "7(7)"）。タイブレークは括弧＋読みやすいサイズ。
	$cell = function( $g, $tb ) use ( $tb_fs, $sub ) {
		$s   = ( $g === '' || $g === null ) ? '—' : (string) intval( $g );
		$out = esc_html( $s );
		if ( $tb !== '' && $tb !== null ) {
			$out .= '<span style="font-size:' . $tb_fs . 'px;color:' . $sub . ';margin-left:2px;">(' . esc_html( intval( $tb ) ) . ')</span>';
		}
		return $out;
	};

	// 1行
	$row = function( $side, $g, $tb, $sets_won ) use ( $txt, $rpad, $num_fs, $tot_fs, $n, $cell, $b, $names_html ) {
		$html  = '<tr>';
		$html .= '<td style="padding:' . $rpad . 'px 16px ' . $rpad . 'px 0;text-align:left;vertical-align:middle;white-space:nowrap;">' . $names_html( $side ) . '</td>';
		for ( $i = 0; $i < $n; $i++ ) {
			$html .= '<td style="padding:' . $rpad . 'px 8px;text-align:center;vertical-align:middle;font-size:' . $num_fs . 'px;color:' . $txt . ';">'
				. $cell( $g[ $i ] ?? '', $tb[ $i ] ?? '' ) . '</td>';
		}
		$html .= '<td style="padding:' . $rpad . 'px 8px;text-align:center;vertical-align:middle;font-size:' . $tot_fs . 'px;font-weight:800;color:' . $txt . ';border-left:1px solid ' . $b . ';">' . esc_html( (string) intval( $sets_won ) ) . '</td>';
		$html .= '</tr>';
		return $html;
	};

	// ヘッダー（単色：見出しは淡色、Sets のみ濃く）
	$thead  = '<tr>';
	$thead .= '<th style="padding:0 16px ' . $rpad . 'px 0;text-align:left;font-size:' . $head_fs . 'px;font-weight:500;color:' . $sub . ';">' . esc_html__( 'Players', 'sposcor-table-tennis' ) . '</th>';
	for ( $i = 1; $i <= $n; $i++ ) {
		$thead .= '<th style="padding:0 8px ' . $rpad . 'px;text-align:center;font-size:' . $head_fs . 'px;font-weight:500;color:' . $sub . ';white-space:nowrap;">' . esc_html( (string) $i ) . '</th>';
	}
	$thead .= '<th style="padding:0 8px ' . $rpad . 'px;text-align:center;font-size:' . $head_fs . 'px;font-weight:700;color:' . $txt . ';border-left:1px solid ' . $b . ';">' . esc_html__( 'Games', 'sposcor-table-tennis' ) . '</th>';
	$thead .= '</tr>';

	$row_h = $row( 'h', $sh, $th, $h_sets );
	$row_v = $row( 'v', $sv, $tv, $v_sets );
	$tbody = ( $order === 'v_top' ) ? ( $row_v . $row_h ) : ( $row_h . $row_v );

	$card_style = 'position:fixed;bottom:16px;left:16px;right:16px;'
		. 'background:' . $tc['bg'] . ';border:1px solid ' . $tc['border'] . ';border-radius:12px;'
		. 'padding:12px 20px;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);'
		. 'color:' . $tc['text'] . ";font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;";

	$html  = '<div class="obs-card" style="' . esc_attr( $card_style ) . '">';
	$html .= '<table style="width:100%;border-collapse:collapse;font-variant-numeric:tabular-nums;color:' . $txt . ';">';
	$html .= '<thead>' . $thead . '</thead>';
	$html .= '<tbody>' . $tbody . '</tbody>';
	$html .= '</table>';
	$html .= '</div>';

	return $html;
}, 10, 5 );

/**
 * Table Tennis SPOSCOR — OBS 配信ビューのメインスコア（sposcor_obs_render_main）
 *
 * フロントの試合表示に合わせたリッチなメインを返す：
 *   [ロゴ] [ペア名＋所属]  ●ドット  現在ゲーム(5 vs 4)/Set N/タイブレーク  ●ドット  [ペア名] [ロゴ]
 * ライブ中は « 現在ゲームのスコア »、それ以外は « 取得セット数 » を大きく出す。
 * ロゴ無し・Series/Venue のトグル（OBS設定）にも対応する。
 *
 * ※ このフィルタを効かせるには shared/templates/obs-stream.php のメインカードを
 *    フィルタ対応にする必要がある（スコアボードの sposcor_obs_render_scoreboard と同型：
 *    フィルタが HTML を返せば #{uid}-main-host に入れ、Ajax でも d.main_html で差し替え）。
 *    未対応の shared では従来のメイン（略称＋取得セット）のまま＝無害。
 */
add_filter( 'sposcor_obs_render_main', function( $default, $post_id, $data, $config, $obs_settings ) {
	if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) {
		return $default;
	}
	if ( ! is_array( $data ) ) {
		return $default;
	}

	$settings    = function_exists( 'sposcor_get_obs_settings' ) ? sposcor_get_obs_settings( $config['sport_id'] ?? '' ) : (array) $obs_settings;
	$theme       = in_array( $settings['theme'] ?? 'dark', array( 'dark', 'light', 'minimal' ), true ) ? $settings['theme'] : 'dark';
	$main_fs     = max( 30, min( 120, intval( $settings['main_fs'] ?? 72 ) ) );
	$show_series = ! empty( $settings['show_series'] );
	$show_venue  = ! empty( $settings['show_venue'] );

	$theme_colors = array(
		'dark'    => array( 'bg' => 'rgba(10,10,20,0.96)', 'text' => '#ffffff', 'sub' => 'rgba(255,255,255,0.6)', 'border' => 'rgba(255,255,255,0.15)' ),
		'light'   => array( 'bg' => 'rgba(255,255,255,0.98)', 'text' => '#0f172a', 'sub' => 'rgba(15,23,42,0.55)', 'border' => 'rgba(0,0,0,0.18)' ),
		'minimal' => array( 'bg' => 'rgba(15,23,42,0.85)', 'text' => '#ffffff', 'sub' => 'rgba(255,255,255,0.5)', 'border' => 'rgba(255,255,255,0.1)' ),
	);
	$tc  = $theme_colors[ $theme ];
	$txt = esc_attr( $tc['text'] );
	$sub = esc_attr( $tc['sub'] );

	$engine = function_exists( 'sposcor_get_engine' ) ? sposcor_get_engine( $config ) : null;
	$ls     = ( $engine && method_exists( $engine, 'live_state' ) )
		? $engine->live_state( $data )
		: array( 'cur_set' => 0, 'cur_h' => 0, 'cur_v' => 0, 'h_sets' => 0, 'v_sets' => 0, 'total_sets' => intval( $config['score']['unit_count'] ?? 3 ), 'cur_tb_h' => '', 'cur_tb_v' => '' );
	$total_sets = intval( $ls['total_sets'] ?? 3 );
	$win_sets   = max( 1, (int) ceil( $total_sets / 2 ) );

	$status  = $data['status'] ?? 'scheduled';
	$is_live = ( $status === 'live' );

	$hL = function_exists( 'sposcor_get_team_logo' ) ? sposcor_get_team_logo( $data, 'h', $theme ) : array( 'url' => '', 'emoji' => '', 'abbr' => (string) ( $data['h_abbr'] ?? 'H' ), 'color' => (string) ( $data['h_color'] ?? '#2563EB' ), 'logo_type' => 'mono' );
	$vL = function_exists( 'sposcor_get_team_logo' ) ? sposcor_get_team_logo( $data, 'v', $theme ) : array( 'url' => '', 'emoji' => '', 'abbr' => (string) ( $data['v_abbr'] ?? 'V' ), 'color' => (string) ( $data['v_color'] ?? '#14B8A6' ), 'logo_type' => 'mono' );

	$obs_ds = array( 'text_primary' => $tc['text'], 'text_secondary' => $tc['sub'] );

	$names = function( $side, $L ) use ( $data, $obs_ds ) {
		$align = ( $side === 'h' ) ? 'right' : 'left';
		if ( function_exists( 'sposcor_table_tennis_header_names' ) ) {
			return sposcor_table_tennis_header_names( $data, $side, $obs_ds, $align, $L['abbr'] );
		}
		return '<div style="text-align:' . $align . ';font-weight:700;color:' . esc_attr( $obs_ds['text_primary'] ) . ';">' . esc_html( $L['abbr'] ) . '</div>';
	};
	$logo = function( $side, $L ) use ( $data ) {
		if ( empty( $data[ $side . '_show_logo' ] ) ) { return ''; }
		if ( ! function_exists( 'sposcor_team_logo_html' ) ) { return ''; }
		return sposcor_team_logo_html( $L['url'], $L['color'], $L['emoji'], $L['abbr'], '50px', $L['logo_type'], $L['abbr'] );
	};
	$dots = function( $side, $L ) use ( $ls, $win_sets, $tc ) {
		if ( ! function_exists( 'sposcor_table_tennis_dots' ) ) { return ''; }
		return sposcor_table_tennis_dots( '', intval( $ls[ $side . '_sets' ] ?? 0 ), $win_sets, $L['color'], $tc['sub'] );
	};

	// 中央スコア：ライブ＝現在ゲーム、それ以外＝取得セット数
	// 状態が Live のままでも、勝敗が決まっていれば取得セット数を出す（通常のスコアカードと同じ規則）。
	$is_decided = isset( $engine ) && is_object( $engine ) && method_exists( $engine, 'match_winner' ) && '' !== (string) $engine->match_winner( $data );
	if ( $is_live && ! $is_decided ) {
		$sc_h     = intval( $ls['cur_h'] ?? 0 );
		$sc_v     = intval( $ls['cur_v'] ?? 0 );
		$tb_h     = (string) ( $ls['cur_tb_h'] ?? '' );
		$tb_v     = (string) ( $ls['cur_tb_v'] ?? '' );
		$tb_line  = ( $tb_h !== '' || $tb_v !== '' ) ? '(' . esc_html( $tb_h . '-' . $tb_v ) . ')' : '';
		$set_line = esc_html( sprintf( /* translators: %d: game number */ __( 'Game %d', 'sposcor-table-tennis' ), intval( $ls['cur_set'] ?? 0 ) + 1 ) );
	} else {
		$sc_h     = isset( $data['h_score'] ) ? intval( $data['h_score'] ) : 0;
		$sc_v     = isset( $data['v_score'] ) ? intval( $data['v_score'] ) : 0;
		$tb_line  = '';
		$set_line = '';
	}

	// ステータス表記
	if ( $is_live ) {
		$status_html = '<span style="width:8px;height:8px;border-radius:50%;background:#EF4444;display:inline-block;animation:sposcor-blink 1.2s infinite;flex-shrink:0;"></span>'
			. '<span style="font-size:15px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#EF4444;">LIVE</span>';
	} elseif ( $status === 'final' ) {
		$status_html = '<span style="font-size:15px;font-weight:600;letter-spacing:.06em;color:' . $sub . ';">' . esc_html__( 'FINAL', 'sposcor-table-tennis' ) . '</span>';
	} else {
		$lbl = function_exists( 'sposcor_status_label' ) ? sposcor_status_label( $status, $config ) : ucfirst( (string) $status );
		$status_html = '<span style="font-size:15px;color:' . $sub . ';">' . esc_html( $lbl ) . '</span>';
	}

	// シリーズ／会場
	$series = trim( (string) ( $data['series'] ?? '' ) );
	if ( $series === '' ) {
		$tid = (int) get_post_meta( $post_id, '_sposcor_tournament_id', true );
		if ( $tid ) { $tp = get_post( $tid ); if ( $tp && $tp->post_status === 'publish' ) { $series = $tp->post_title; } }
	}
	$venue = trim( (string) ( $data['venue'] ?? '' ) );

	// クレジット（opt-in）
	$credit = '';
	if ( get_option( 'sposcor_show_credit', false ) ) {
		$credit = '<div style="text-align:center;margin-top:12px;padding-top:9px;border-top:1px solid ' . esc_attr( $tc['border'] ) . ';font-size:12px;letter-spacing:.08em;color:' . $sub . ';">'
			. '<a href="https://sposcor.com" target="_blank" rel="noopener" style="text-decoration:none;color:inherit;">Powered by SPOSCOR</a></div>';
	}

	// 組み立て
	$card_style = 'position:fixed;top:16px;left:16px;display:inline-block;'
		. 'background:' . $tc['bg'] . ';border:1px solid ' . $tc['border'] . ';border-radius:14px;'
		. 'padding:16px 26px 14px;backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);'
		. 'color:' . $tc['text'] . ";font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;";

	$html  = '<div class="obs-card" style="' . esc_attr( $card_style ) . '">';
	if ( $show_series && $series !== '' ) {
		$html .= '<div style="text-align:center;font-size:13px;letter-spacing:.1em;text-transform:uppercase;color:' . $sub . ';margin-bottom:12px;">' . esc_html( $series ) . '</div>';
	}
	$html .= '<div style="display:flex;align-items:center;justify-content:center;gap:22px;">';
	// home
	$html .= '<div style="display:flex;align-items:center;gap:14px;justify-content:flex-end;">' . $names( 'h', $hL ) . $logo( 'h', $hL ) . '</div>';
	// center
	$html .= '<div style="display:flex;align-items:center;gap:12px;flex-shrink:0;">';
	$html .= $dots( 'h', $hL );
	$html .= '<div style="text-align:center;min-width:150px;">';
	$html .= '<div style="display:flex;align-items:baseline;justify-content:center;gap:12px;line-height:1;">'
		. '<span style="font-size:' . $main_fs . 'px;font-weight:800;color:' . $txt . ';">' . esc_html( $sc_h ) . '</span>'
		. '<span style="font-size:' . max( 16, (int) round( $main_fs * 0.3 ) ) . 'px;color:' . $sub . ';font-weight:400;">' . ( $is_live ? 'vs' : '—' ) . '</span>'
		. '<span style="font-size:' . $main_fs . 'px;font-weight:800;color:' . $txt . ';">' . esc_html( $sc_v ) . '</span></div>';
	if ( $tb_line !== '' ) { $html .= '<div style="font-size:16px;font-weight:600;color:' . $sub . ';margin-top:4px;font-variant-numeric:tabular-nums;">' . $tb_line . '</div>'; }
	if ( $set_line !== '' ) { $html .= '<div style="font-size:13px;letter-spacing:.05em;color:' . $sub . ';margin-top:5px;">' . $set_line . '</div>'; }
	$html .= '</div>';
	$html .= $dots( 'v', $vL );
	$html .= '</div>';
	// away
	$html .= '<div style="display:flex;align-items:center;gap:14px;justify-content:flex-start;">' . $logo( 'v', $vL ) . $names( 'v', $vL ) . '</div>';
	$html .= '</div>'; // teams

	if ( $show_venue && $venue !== '' ) {
		$html .= '<div style="text-align:center;font-size:12px;color:' . $sub . ';margin-top:8px;">📍 ' . esc_html( $venue ) . '</div>';
	}
	$html .= '<div style="text-align:center;margin-top:10px;display:flex;align-items:center;justify-content:center;gap:8px;">' . $status_html . '</div>';
	$html .= $credit;
	$html .= '</div>';

	return $html;
}, 10, 5 );
