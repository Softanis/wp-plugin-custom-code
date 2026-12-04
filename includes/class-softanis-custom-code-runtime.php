<?php

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Softanis_Custom_Code_Runtime' ) ) {
	final class Softanis_Custom_Code_Runtime {
		private static ?Softanis_Custom_Code_Runtime $instance = null;

		public static function instance(): Softanis_Custom_Code_Runtime {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		public function register(): void {
			add_action( 'wp_head', array( $this, 'render_header' ), 999 );
			add_action( 'wp_footer', array( $this, 'render_footer' ), 999 );
		}

		public function render_header(): void {
			$this->render_placement( 'header' );
		}

		public function render_footer(): void {
			$this->render_placement( 'footer' );
		}

		private function render_placement( string $placement ): void {
			$snippets = $this->get_snippets_for_placement( $placement );
			if ( empty( $snippets ) ) {
				return;
			}

			foreach ( $snippets as $snippet ) {
				if ( ! $this->snippet_matches_location( $snippet ) ) {
					continue;
				}
				if ( ! $this->snippet_matches_conditions( $snippet ) ) {
					continue;
				}

				$this->output_snippet( $snippet );
			}
		}

		/**
		 * @return array<int, array<string, mixed>>
		 */
		private function get_snippets_for_placement( string $placement ): array {
			global $wpdb;

			$table = Softanis_Custom_Code::table_name();
			$sql   = "SELECT id, name, placement, location_type, location_value, conditions, php_code, css_code, js_code
				FROM {$table}
				WHERE placement = %s
				ORDER BY created_at ASC, id ASC";

			$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, $placement ), ARRAY_A );
			return array_filter( $rows, 'is_array' );
		}

		/**
		 * @param array<string, mixed> $snippet
		 */
		private function snippet_matches_location( array $snippet ): bool {
			$type  = isset( $snippet['location_type'] ) ? (string) $snippet['location_type'] : 'everywhere';
			$value = isset( $snippet['location_value'] ) ? (string) $snippet['location_value'] : '';

			switch ( $type ) {
				case 'everywhere':
					return true;

				case 'every_page':
					return is_page();

				case 'specific_page':
					$page_id = absint( $value );
					return $page_id ? is_page( $page_id ) : false;

				case 'every_post':
					return is_single() && 'post' === get_post_type( get_queried_object_id() );

				case 'specific_post':
					$post_id = absint( $value );
					return $post_id ? is_single( $post_id ) : false;

				case 'specific_category':
					$term_id = absint( $value );
					if ( ! $term_id || ! is_single() ) {
						return false;
					}
					return has_category( $term_id, get_queried_object_id() );

				default:
					return true;
			}
		}

		/**
		 * @param array<string, mixed> $snippet
		 */
		private function snippet_matches_conditions( array $snippet ): bool {
			$raw = isset( $snippet['conditions'] ) ? (string) $snippet['conditions'] : '';
			$raw = trim( $raw );
			if ( '' === $raw ) {
				return true;
			}

			$decoded = json_decode( $raw, true );
			if ( ! is_array( $decoded ) ) {
				// If invalid JSON, treat as "no conditions" to avoid breaking the frontend.
				return true;
			}
			if ( empty( $decoded ) ) {
				return true;
			}

			// OR groups
			foreach ( $decoded as $group ) {
				if ( ! is_array( $group ) ) {
					continue;
				}
				$and = isset( $group['and'] ) && is_array( $group['and'] ) ? $group['and'] : array();
				if ( empty( $and ) ) {
					continue;
				}

				$group_ok = true;
				foreach ( $and as $cond ) {
					if ( ! is_array( $cond ) ) {
						$group_ok = false;
						break;
					}
					if ( ! $this->evaluate_condition( $cond ) ) {
						$group_ok = false;
						break;
					}
				}

				if ( $group_ok ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * @param array<string, mixed> $cond
		 */
		private function evaluate_condition( array $cond ): bool {
			$field = isset( $cond['field'] ) ? (string) $cond['field'] : '';
			$op    = isset( $cond['op'] ) ? (string) $cond['op'] : '';
			$value = $cond['value'] ?? null;

			switch ( $field ) {
				case 'user_logged_in_status':
					if ( 'is' !== $op || ! is_string( $value ) ) {
						return false;
					}
					if ( 'logged_in' === $value ) {
						return is_user_logged_in();
					}
					if ( 'logged_out' === $value ) {
						return ! is_user_logged_in();
					}
					return false;

				case 'user_role':
					if ( ! in_array( $op, array( 'is_one_of', 'is_none_of' ), true ) ) {
						return false;
					}
					if ( ! is_user_logged_in() ) {
						// Logged-out user has no role; treat "none of" as true, "one of" as false.
						return 'is_none_of' === $op;
					}
					$user = wp_get_current_user();
					$roles = is_array( $user->roles ) ? $user->roles : array();
					$wanted = is_array( $value ) ? array_map( 'sanitize_key', $value ) : array();
					$intersects = (bool) array_intersect( $roles, $wanted );
					return ( 'is_one_of' === $op ) ? $intersects : ! $intersects;

				case 'user_registration_date':
					return $this->evaluate_user_registration_date( $op, $value );

				case 'post_date':
					return $this->evaluate_post_date( $op, $value );

				default:
					return false;
			}
		}

		/**
		 * @param mixed $value
		 */
		private function evaluate_user_registration_date( string $op, $value ): bool {
			if ( ! is_user_logged_in() ) {
				return false;
			}
			if ( ! is_string( $value ) || '' === trim( $value ) ) {
				return false;
			}

			$user = wp_get_current_user();
			$registered = isset( $user->user_registered ) ? (string) $user->user_registered : '';
			$registered_ts = strtotime( substr( $registered, 0, 10 ) );
			$target_ts = strtotime( $value );
			if ( ! $registered_ts || ! $target_ts ) {
				return false;
			}

			$registered_day = gmdate( 'Y-m-d', $registered_ts );
			$target_day     = gmdate( 'Y-m-d', $target_ts );

			if ( 'on' === $op ) {
				return $registered_day === $target_day;
			}
			if ( 'before' === $op ) {
				return $registered_day < $target_day;
			}
			if ( 'after' === $op ) {
				return $registered_day > $target_day;
			}
			return false;
		}

		/**
		 * @param mixed $value
		 */
		private function evaluate_post_date( string $op, $value ): bool {
			if ( ! is_singular() ) {
				return false;
			}
			if ( ! is_string( $value ) || '' === trim( $value ) ) {
				return false;
			}

			$post_id = get_queried_object_id();
			if ( ! $post_id ) {
				return false;
			}

			$post_date = (string) get_post_field( 'post_date', $post_id );
			$post_ts   = strtotime( substr( $post_date, 0, 10 ) );
			$target_ts = strtotime( $value );
			if ( ! $post_ts || ! $target_ts ) {
				return false;
			}

			$post_day   = gmdate( 'Y-m-d', $post_ts );
			$target_day = gmdate( 'Y-m-d', $target_ts );

			if ( 'on' === $op ) {
				return $post_day === $target_day;
			}
			if ( 'before' === $op ) {
				return $post_day < $target_day;
			}
			if ( 'after' === $op ) {
				return $post_day > $target_day;
			}
			return false;
		}

		/**
		 * @param array<string, mixed> $snippet
		 */
		private function output_snippet( array $snippet ): void {
			$php = isset( $snippet['php_code'] ) ? (string) $snippet['php_code'] : '';
			$css = isset( $snippet['css_code'] ) ? (string) $snippet['css_code'] : '';
			$js  = isset( $snippet['js_code'] ) ? (string) $snippet['js_code'] : '';

			if ( '' !== trim( $css ) ) {
				echo "\n<style id=\"softanis-custom-code-css-" . esc_attr( (string) $snippet['id'] ) . "\">\n";
				echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo "\n</style>\n";
			}

			if ( '' !== trim( $js ) ) {
				echo "\n<script id=\"softanis-custom-code-js-" . esc_attr( (string) $snippet['id'] ) . "\">\n";
				echo $js; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo "\n</script>\n";
			}

			if ( '' !== trim( $php ) ) {
				$this->execute_php( $php );
			}
		}

		private function execute_php( string $php ): void {
			$php = trim( $php );
			$php = preg_replace( '/^\s*<\?(php)?/i', '', $php );

			ob_start();
			$runner = static function () use ( $php ): void {
				// Intentionally running admin-supplied code. Users are warned at save time.
				eval( $php ); // phpcs:ignore Squiz.PHP.Eval
			};

			try {
				$runner();
			} catch ( Throwable $e ) {
				// Avoid fataling the whole page if an exception is thrown.
				ob_end_clean();
				return;
			}

			$out = ob_get_clean();
			if ( is_string( $out ) && '' !== $out ) {
				echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}
}

