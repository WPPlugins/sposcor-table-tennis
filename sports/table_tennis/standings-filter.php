<?php
/**
 * Table Tennis SPOSCOR — 順位表マトリクスのセル詳細（sposcor_standings_cell_details）
 *
 * shared/tournament.php はリーグ表マトリクスの各セルに「取得セット数（例 2–1）」を出し、
 * さらに sposcor_standings_cell_details フィルタで各スポーツ固有の内訳を下に添える。
 * バスケは Q1〜Q4 の得点、パデルは « セット別スコア（タイブレーク括弧つき） » を出す。
 *   例：6(5)-4 / 3-6 / 7(7)-6(5)
 * セルは shared 側で game_id があれば試合詳細ページへのリンクにも自動でなる。
 *
 * 向きの注意：フィルタに渡る $data はホーム視点（row=home）に整えられているが、
 * shared が入れ替えるのは h_score / score_units / name / abbr / pk のみで、
 * set_score_* / set_tb_* は « 入れ替えない »。そこで set_score から算出した
 * ホーム取得セット数が $data['h_score'] と一致するかで入替を判定する
 * （sposcor_match_card_periods と同じ考え方）。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'sposcor_standings_cell_details', function( $default, $data, $config ) {
	if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) {
		return $default;
	}
	if ( ! is_array( $data ) ) {
		return $default;
	}

	$sh = (array) ( $data['set_score_h'] ?? array() );
	$sv = (array) ( $data['set_score_v'] ?? array() );
	$th = (array) ( $data['set_tb_h'] ?? array() );
	$tv = (array) ( $data['set_tb_v'] ?? array() );

	// 値が入っている最大セット数
	$count = 0;
	$n     = max( count( $sh ), count( $sv ) );
	for ( $i = 0; $i < $n; $i++ ) {
		$a = $sh[ $i ] ?? '';
		$b = $sv[ $i ] ?? '';
		if ( ( $a !== '' && $a !== null ) || ( $b !== '' && $b !== null ) ) {
			$count = $i + 1;
		}
	}
	// 末尾の「まだ行われていないセット」（0-0 でタイブレークも無い）は出さない。
	while ( $count > 0 ) {
		$i      = $count - 1;
		$played = intval( $sh[ $i ] ?? 0 ) > 0 || intval( $sv[ $i ] ?? 0 ) > 0
			|| ( isset( $th[ $i ] ) && '' !== (string) $th[ $i ] ) || ( isset( $tv[ $i ] ) && '' !== (string) $tv[ $i ] );
		if ( $played ) {
			break;
		}
		$count--;
	}
	if ( $count < 1 ) {
		return $default; // セット情報が無い（game 未作成のカード等）→ 合計スコアのみ
	}

	// ── 向き判定 ──
	// set_score から算出したホーム取得セット数が $data['h_score'] と一致すれば
	// set_score_h がロー（ホーム視点）のもの。違えば h/v を入替える。
	$home_sets    = 0;
	$visitor_sets = 0;
	for ( $i = 0; $i < $count; $i++ ) {
		$a = intval( $sh[ $i ] ?? 0 );
		$b = intval( $sv[ $i ] ?? 0 );
		if ( $a > $b ) {
			$home_sets++;
		} elseif ( $b > $a ) {
			$visitor_sets++;
		} else {
			$ta = ( isset( $th[ $i ] ) && $th[ $i ] !== '' ) ? intval( $th[ $i ] ) : -1;
			$tb = ( isset( $tv[ $i ] ) && $tv[ $i ] !== '' ) ? intval( $tv[ $i ] ) : -1;
			if ( $ta > $tb ) {
				$home_sets++;
			} elseif ( $tb > $ta ) {
				$visitor_sets++;
			}
		}
	}
	$target = ( isset( $data['h_score'] ) && $data['h_score'] !== '' ) ? intval( $data['h_score'] ) : null;
	if ( $target !== null && $home_sets !== $target && $visitor_sets === $target ) {
		$tmp = $sh; $sh = $sv; $sv = $tmp;
		$tmp = $th; $th = $tv; $tv = $tmp;
	}

	// ── セット別："6(5)-4" 形式（スコアボード・対戦カードと同じ体裁）──
	$lines = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$hh = (string) intval( $sh[ $i ] ?? 0 );
		$vv = (string) intval( $sv[ $i ] ?? 0 );
		$hb = ( isset( $th[ $i ] ) && $th[ $i ] !== '' ) ? '(' . intval( $th[ $i ] ) . ')' : '';
		$vb = ( isset( $tv[ $i ] ) && $tv[ $i ] !== '' ) ? '(' . intval( $tv[ $i ] ) . ')' : '';
		$lines[] = esc_html( $hh . $hb . '-' . $vv . $vb );
	}

	return implode( '<br>', $lines );
}, 10, 3 );

/**
 * Table Tennis SPOSCOR — 順位表（リスト形式）を « 最小列 » にする。
 *
 * shared のリスト形式は野球由来の列（G / D / GB / RS=Runs Scored / RA=Runs Against）を出す。
 * パデルでは意味が合わないので、Pos / Team / W / L / Win% / Pts だけに絞る。
 * （セット差・ゲーム差はマトリクス表のセル内訳で見えるので情報は失われない）
 *
 * 実装方針：shared/tournament.php は触らない。ディスパッチャ（sposcor_shared_dispatch_standings）は
 * sposcor_{sport_id}_render_standings があれば優先的に呼ぶ。そこで shared 版を呼んで得た HTML を
 * 既存の順位表クラス（.sposcor-standings-wrap）にスコープCSSを当ててリスト表の該当列だけを隠す。
 * 余計なラッパは挟まない（テーマの幅制約で順位表だけ幅がずれるのを避けるため）。
 * Ajax 自動更新はこのラッパ « 内側 » の要素を差し替えるだけなので、同じ CSS がそのまま効く
 * （初期表示・自動更新のどちらも同じ見た目になる）。
 *
 * 列順（リスト）：1 Pos / 2 Team / 3 G / 4 W / 5 L / 6 D / 7 Win% / 8 GB / 9 RS / 10 RA / 11 Pts
 *   隠す：3(G) 6(D) 8(GB) 9(RS) 10(RA)  残す：Pos Team W L Win% Pts
 * リスト表のコンテナは inline style に "min-width:max-content" を持つ（マトリクス表は px 指定の table
 * なので当たらない）。この目印でリスト表だけを対象にする。
 */
if ( ! function_exists( 'sposcor_table_tennis_render_standings' ) ) {
	function sposcor_table_tennis_render_standings( int $tournament_id, array $config ) {
		if ( ! function_exists( 'sposcor_pro_render_standings' ) ) {
			return '';
		}
		$html = sposcor_pro_render_standings( $tournament_id, $config );
		if ( ! is_string( $html ) || $html === '' ) {
			return $html;
		}

		// 列の出し分けは assets/style.css の静的な CSS で行う。
		// 以前はここで <style> を組み立てて戻り値に混ぜていたが、
		// レビューで wp_enqueue 系を使うよう指摘されたため移した。
		return $html;
	}
}

/**
 * デザイン詳細設定（Pro）で、卓球の画面に出てこない項目を隠す。
 *
 * shared/settings.php の sposcor_pro_design_hidden_fields() は、パデル・バドミントンの
 * 「上部は選手名（大きさ固定）」「ハイライトは試合展開グラフ」を競技名で判定している。
 * 卓球も同じ作りなので、shared を変えずにフィルタで同じ項目を足す。
 */
add_filter( 'sposcor_design_hidden_fields', function( $hide, $config ) {
	if ( ( $config['sport_id'] ?? '' ) !== 'table_tennis' ) {
		return $hide;
	}
	foreach ( array( 'design_team_abbr_size', 'design_fs_team_name', 'design_fs_highlight_text' ) as $key ) {
		if ( ! in_array( $key, $hide, true ) ) {
			$hide[] = $key;
		}
	}
	return $hide;
}, 10, 2 );
