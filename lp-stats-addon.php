<?php
/**
 * Plugin Name: LearnPress Stats Dashboard
 * Plugin URI:  https://example.com/
 * Description: Dashboard widget and shortcode for LearnPress course statistics.
 * Version:     1.0.0
 * Author:      Student Project
 * Author URI:  https://example.com/
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lp-stats-addon
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LP_Stats_Addon' ) ) {
	final class LP_Stats_Addon {
		/**
		 * Bootstrap plugin hooks.
		 *
		 * @return void
		 */
		public static function init() {
			add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_dashboard_widget' ) );
			add_shortcode( 'lp_total_stats', array( __CLASS__, 'render_shortcode' ) );
		}

		/**
		 * Register the admin dashboard widget.
		 *
		 * @return void
		 */
		public static function register_dashboard_widget() {
			wp_add_dashboard_widget(
				'lp_stats_addon_widget',
				__( 'LearnPress Statistics', 'lp-stats-addon' ),
				array( __CLASS__, 'render_dashboard_widget' )
			);
		}

		/**
		 * Render dashboard widget content.
		 *
		 * @return void
		 */
		public static function render_dashboard_widget() {
			echo wp_kses_post( self::get_stats_markup( false ) );
		}

		/**
		 * Render shortcode output.
		 *
		 * @return string
		 */
		public static function render_shortcode() {
			return self::get_stats_markup( true );
		}

		/**
		 * Build HTML for both shortcode and dashboard widget.
		 *
		 * @param bool $is_frontend Whether markup is displayed on frontend.
		 * @return string
		 */
		private static function get_stats_markup( $is_frontend = false ) {
			$stats = self::get_stats();

			if ( is_wp_error( $stats ) ) {
				return sprintf(
					'<div class="lp-stats-addon-box"><p>%s</p></div>',
					esc_html( $stats->get_error_message() )
				);
			}

			$wrapper_class = $is_frontend ? ' lp-stats-addon-frontend' : '';

			ob_start();
			?>
			<div class="lp-stats-addon-box<?php echo esc_attr( $wrapper_class ); ?>">
				<style>
					.lp-stats-addon-box {
						border: 1px solid #dcdcde;
						border-radius: 8px;
						padding: 16px;
						background: #fff;
					}
					.lp-stats-addon-grid {
						display: grid;
						grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
						gap: 12px;
						margin-top: 12px;
					}
					.lp-stats-addon-card {
						padding: 14px;
						border-radius: 8px;
						background: #f6f7f7;
					}
					.lp-stats-addon-label {
						display: block;
						font-size: 13px;
						color: #50575e;
						margin-bottom: 6px;
					}
					.lp-stats-addon-value {
						font-size: 28px;
						font-weight: 700;
						line-height: 1.2;
						color: #1d2327;
					}
					.lp-stats-addon-note {
						margin: 0;
						color: #50575e;
					}
				</style>
				<p class="lp-stats-addon-note">
					<?php esc_html_e( 'Thong ke duoc lay tu du lieu khoa hoc va bang hoc vien cua LearnPress.', 'lp-stats-addon' ); ?>
				</p>
				<div class="lp-stats-addon-grid">
					<div class="lp-stats-addon-card">
						<span class="lp-stats-addon-label"><?php esc_html_e( 'Tong so khoa hoc', 'lp-stats-addon' ); ?></span>
						<span class="lp-stats-addon-value"><?php echo esc_html( number_format_i18n( $stats['total_courses'] ) ); ?></span>
					</div>
					<div class="lp-stats-addon-card">
						<span class="lp-stats-addon-label"><?php esc_html_e( 'Tong so hoc vien da dang ky', 'lp-stats-addon' ); ?></span>
						<span class="lp-stats-addon-value"><?php echo esc_html( number_format_i18n( $stats['total_students'] ) ); ?></span>
					</div>
					<div class="lp-stats-addon-card">
						<span class="lp-stats-addon-label"><?php esc_html_e( 'So luot hoan thanh khoa hoc', 'lp-stats-addon' ); ?></span>
						<span class="lp-stats-addon-value"><?php echo esc_html( number_format_i18n( $stats['completed_courses'] ) ); ?></span>
					</div>
				</div>
			</div>
			<?php

			return (string) ob_get_clean();
		}

		/**
		 * Get LearnPress statistics.
		 *
		 * @return array|WP_Error
		 */
		private static function get_stats() {
			global $wpdb;

			if ( ! self::learnpress_tables_exist() ) {
				return new WP_Error(
					'lp_stats_addon_missing_tables',
					__( 'Chua tim thay du lieu LearnPress. Hay cai dat LearnPress va tao du lieu mau truoc khi xem thong ke.', 'lp-stats-addon' )
				);
			}

			$courses_table    = $wpdb->posts;
			$user_items_table = $wpdb->prefix . 'learnpress_user_items';

			$total_courses = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(ID)
					FROM {$courses_table}
					WHERE post_type = %s
						AND post_status IN ('publish', 'private')",
					'lp_course'
				)
			);

			$total_students = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(DISTINCT user_id)
					FROM {$user_items_table}
					WHERE item_type = %s
						AND user_id > 0",
					'lp_course'
				)
			);

			$completed_courses = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT COUNT(*)
					FROM {$user_items_table}
					WHERE item_type = %s
						AND status = %s
						AND user_id > 0",
					'lp_course',
					'completed'
				)
			);

			return array(
				'total_courses'     => $total_courses,
				'total_students'    => $total_students,
				'completed_courses' => $completed_courses,
			);
		}

		/**
		 * Check whether LearnPress tables are available.
		 *
		 * @return bool
		 */
		private static function learnpress_tables_exist() {
			global $wpdb;

			$user_items_table = $wpdb->prefix . 'learnpress_user_items';

			$table_exists = $wpdb->get_var(
				$wpdb->prepare( 'SHOW TABLES LIKE %s', $user_items_table )
			);

			return $table_exists === $user_items_table;
		}
	}

	LP_Stats_Addon::init();
}
