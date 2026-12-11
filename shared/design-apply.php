<?php
/**
 * SPOSCOR 共通（スポーツ非依存）— デザイン適用の土台
 *
 * このファイルは「全競技で中身が同一」の共通レイヤー。競技を追加するときは
 * shared/ をそのままコピーし、sports/{sport}/ 側だけを書く。
 *
 * ここは Free 版にも必要（無料のスコアカード描画が get_design を呼ぶため）。
 * よってプレミアム専用マークは付けない＝Free版にも同梱される。
 * ここは無料版にも同梱される（無料のスコアカード描画が get_design を呼ぶため）。
 * 無料版はテーマプリセットをそのまま返すだけで、機能のロックや制限は一切行わない。
 * 追加のデザイン適用は 'sposcor_design' フィルタ経由で拡張する設計であり、
 * そのフックを提供するファイル（shared/design-pro.php）は無料版には同梱されない。
 *
 * 提供する関数（すべてスポーツ非依存・$config で動作）：
 *   - sposcor_pro_get_design( $s, $config )          … テーマを返す（'sposcor_design' フィルタ経由）
 *   - sposcor_pro_tournament_post_type_name($config) … 大会CPT名（データ安全に導出）
 *
 * @package SPOSCOR
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! function_exists( 'sposcor_pro_tournament_post_type_name' ) ) {
	/**
	 * 大会カスタム投稿タイプ名を返す（スポーツ非依存・データ安全）。
	 * 既存データを壊さないため、config に 'tournament_post_type' があれば最優先で使う。
	 * 無い場合は sport_id_short（無ければ sport_id 先頭3文字）から 'sposcor_{short}_t' を導出。
	 * ※ WordPress の投稿タイプ名は20文字以内。short 方式で収める。
	 */
	function sposcor_pro_tournament_post_type_name( array $config ) {
		if ( ! empty( $config['tournament_post_type'] ) ) {
			return $config['tournament_post_type'];
		}
		$short = $config['sport_id_short'] ?? substr( (string) ( $config['sport_id'] ?? 'x' ), 0, 3 );
		return 'sposcor_' . $short . '_t';
	}
}

if ( ! function_exists( 'sposcor_pro_all_configs' ) ) {
	/**
	 * 登録済みの全スポーツ config を返す（多スポーツ対応の反復用）。
	 */
	function sposcor_pro_all_configs() {
		global $sposcor_configs;
		return is_array( $sposcor_configs ) ? $sposcor_configs : array();
	}
}

if ( ! function_exists( 'sposcor_pro_all_tournament_post_types' ) ) {
	/**
	 * 登録済みの全スポーツの大会CPT名の配列を返す（画面判定などに使用）。
	 */
	function sposcor_pro_all_tournament_post_types() {
		$types = array();
		foreach ( sposcor_pro_all_configs() as $cfg ) {
			if ( is_array( $cfg ) ) $types[] = sposcor_pro_tournament_post_type_name( $cfg );
		}
		return $types;
	}
}

if ( ! function_exists( 'sposcor_pro_licensed_configs' ) ) {
	/**
	 * Pro ビルドが入っている競技の config だけを返す。
	 *
	 * shared/ の Pro 機能は「Pro を1本でも持っていれば」読み込まれるため、
	 * sposcor_pro_all_configs() をそのまま回すと未購入の競技にも機能が漏れる。
	 * ライセンスは競技ごとに1本なので、Pro 機能のループは必ずこの関数を使うこと。
	 *
	 * ループ側で判定を書き足す方式だと書き忘れが起きる（実際に複数箇所で発生した）。
	 * 判定をこの関数に閉じ込めることで、ループを書くだけでゲートがかかる。
	 *
	 * @return array sport_id をキーとした config の配列。
	 */
	function sposcor_pro_licensed_configs() {
		$out = array();
		foreach ( sposcor_pro_all_configs() as $sport_id => $cfg ) {
			if ( ! is_array( $cfg ) ) {
				continue;
			}
			if ( ! function_exists( 'sposcor_pro_sport_has_pro_build' ) ) {
				continue;
			}
			if ( ! sposcor_pro_sport_has_pro_build( $cfg ) ) {
				continue;
			}
			$out[ $sport_id ] = $cfg;
		}
		return $out;
	}
}

if ( ! function_exists( 'sposcor_pro_get_design' ) ) {
	/**
	 * テーマプリセット（Core）を返す。
	 *
	 * このファイルは Free 版にも同梱される（無料のスコアカード描画が呼ぶため）。
	 * 無料版はテーマプリセットをそのまま返すだけで、追加のカスタマイズは行わない。
	 * 追加のデザイン適用が必要な場合は 'sposcor_design' フィルタ経由で拡張する
	 * （このフィルタにフックする処理は別ファイルで提供され、無料版には同梱されない）。
	 */
	function sposcor_pro_get_design( array $s, array $config ) {
		$ds = sposcor_get_design( $s, $config );

		/**
		 * デザイン配列を拡張するためのフィルタ。
		 * 無料版ではこのフィルタにフックする処理が無いため、テーマがそのまま使われる。
		 *
		 * @param array $ds     テーマプリセット由来のデザイン配列。
		 * @param array $s      保存済み設定。
		 * @param array $config 競技 config。
		 */
		return apply_filters( 'sposcor_design', $ds, $s, $config );
	}
}
