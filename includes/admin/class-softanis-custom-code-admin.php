<?php

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Softanis_Custom_Code_Admin' ) ) {
	final class Softanis_Custom_Code_Admin {
		private static ?Softanis_Custom_Code_Admin $instance = null;

		private const MENU_SLUG = 'softanis-custom-code';
		private const ADD_SLUG  = 'softanis-custom-code-add';
		private const SAVE_ACTION = 'softanis_custom_code_save';
		private const DELETE_ACTION = 'softanis_custom_code_delete';
		/** @var Softanis_Custom_Code_List_Table|null */
		private $list_table = null;

		public static function instance(): Softanis_Custom_Code_Admin {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		public function register(): void {
			add_action( 'admin_menu', array( $this, 'register_menu' ) );
			add_action( 'admin_post_' . self::SAVE_ACTION, array( $this, 'handle_save' ) );
			add_action( 'admin_post_' . self::DELETE_ACTION, array( $this, 'handle_delete' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		}

		public function register_menu(): void {
			$capability = 'manage_options';

			$hook = add_menu_page(
				__( 'Softanis Custom Code', 'softanis-custom-code' ),
				__( 'Custom Code', 'softanis-custom-code' ),
				$capability,
				self::MENU_SLUG,
				array( $this, 'render_list_page' ),
				SOFTANIS_CUSTOM_CODE_PLUGIN_URL . 'assets/images/softanis-favicon.png',
				58
			);

			add_submenu_page(
				self::MENU_SLUG,
				__( 'All Snippets', 'softanis-custom-code' ),
				__( 'All Snippets', 'softanis-custom-code' ),
				$capability,
				self::MENU_SLUG,
				array( $this, 'render_list_page' )
			);

			add_submenu_page(
				self::MENU_SLUG,
				__( 'Add New', 'softanis-custom-code' ),
				__( 'Add New', 'softanis-custom-code' ),
				$capability,
				self::ADD_SLUG,
				array( $this, 'render_add_page' )
			);

			add_action( "load-{$hook}", array( $this, 'load_list_table_dependencies' ) );
		}

		public function load_list_table_dependencies(): void {
			require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
			require_once SOFTANIS_CUSTOM_CODE_PLUGIN_DIR . 'includes/admin/class-softanis-custom-code-list-table.php';
		}

		public function render_list_page(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to access this page.', 'softanis-custom-code' ) );
			}

			if ( ! ( $this->list_table instanceof Softanis_Custom_Code_List_Table ) ) {
				$this->list_table = new Softanis_Custom_Code_List_Table();
			}
			$this->list_table->prepare_items();

			$notice_code = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
			$notices     = array(
				'deleted'      => array( 'type' => 'success', 'text' => __( 'Deleted.', 'softanis-custom-code' ) ),
				'delete_error' => array( 'type' => 'error', 'text' => __( 'Unable to delete. Please try again.', 'softanis-custom-code' ) ),
				'not_found'    => array( 'type' => 'error', 'text' => __( 'Record not found.', 'softanis-custom-code' ) ),
				'bad_nonce'    => array( 'type' => 'error', 'text' => __( 'Security check failed. Please try again.', 'softanis-custom-code' ) ),
				'no_access'    => array( 'type' => 'error', 'text' => __( 'You do not have permission to do that.', 'softanis-custom-code' ) ),
			);

			$add_new_url = admin_url( 'admin.php?page=' . self::ADD_SLUG );
			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php echo esc_html__( 'Softanis Custom Code', 'softanis-custom-code' ); ?></h1>
				<a href="<?php echo esc_url( $add_new_url ); ?>" class="page-title-action">
					<?php echo esc_html__( 'Add New', 'softanis-custom-code' ); ?>
				</a>
				<hr class="wp-header-end" />

				<?php if ( isset( $notices[ $notice_code ] ) ) : ?>
					<?php
					$notice = $notices[ $notice_code ];
					printf(
						'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
						esc_attr( $notice['type'] ),
						esc_html( $notice['text'] )
					);
					?>
				<?php endif; ?>

				<?php $this->list_table->views(); ?>

				<form method="get">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG ); ?>" />
					<?php
					$this->list_table->search_box( __( 'Search', 'softanis-custom-code' ), 'softanis-custom-code' );
					$this->list_table->display();
					?>
				</form>
			</div>
			<?php
		}

		public function handle_delete(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				$this->redirect_with_msg( self::MENU_SLUG, 0, 'no_access' );
			}

			$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
			if ( ! $id ) {
				$this->redirect_with_msg( self::MENU_SLUG, 0, 'not_found' );
			}

			if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'softanis_custom_code_delete_' . $id ) ) {
				$this->redirect_with_msg( self::MENU_SLUG, 0, 'bad_nonce' );
			}

			global $wpdb;
			$table = Softanis_Custom_Code::table_name();

			$deleted = (bool) $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
			if ( ! $deleted ) {
				$this->redirect_with_msg( self::MENU_SLUG, 0, 'delete_error' );
			}

			wp_safe_redirect( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&msg=deleted' ) );
			exit;
		}

		public function render_add_page(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to access this page.', 'softanis-custom-code' ) );
			}

			$id   = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
			$item = $id ? $this->get_item( $id ) : null;

			$is_edit = (bool) ( $id && $item );
			$title   = $is_edit ? __( 'Edit Custom Code', 'softanis-custom-code' ) : __( 'Add New Custom Code', 'softanis-custom-code' );

			$notice_code = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
			$notices     = array(
				'saved'      => array( 'type' => 'success', 'text' => __( 'Saved.', 'softanis-custom-code' ) ),
				'php_ack'    => array( 'type' => 'error', 'text' => __( 'Please confirm you understand PHP code can break your site.', 'softanis-custom-code' ) ),
				'not_found'  => array( 'type' => 'error', 'text' => __( 'Record not found.', 'softanis-custom-code' ) ),
				'no_access'  => array( 'type' => 'error', 'text' => __( 'You do not have permission to do that.', 'softanis-custom-code' ) ),
				'bad_nonce'  => array( 'type' => 'error', 'text' => __( 'Security check failed. Please try again.', 'softanis-custom-code' ) ),
				'save_error' => array( 'type' => 'error', 'text' => __( 'Unable to save. Please try again.', 'softanis-custom-code' ) ),
			);

			$name       = $item ? (string) $item['name'] : '';
			$placement  = $item ? (string) $item['placement'] : 'header';
			$location   = $item ? (string) $item['location'] : '';
			$loc_type   = $item ? (string) $item['location_type'] : 'everywhere';
			$loc_value  = $item ? (string) $item['location_value'] : '';
			$conditions = $item ? (string) $item['conditions'] : '';
			$php_code   = $item ? (string) $item['php_code'] : '';
			$css_code   = $item ? (string) $item['css_code'] : '';
			$js_code    = $item ? (string) $item['js_code'] : '';

			$use_draft = isset( $_GET['draft'] ) && '1' === (string) wp_unslash( $_GET['draft'] );
			if ( $use_draft ) {
				$draft = $this->get_form_draft();
				if ( $draft ) {
					$name       = isset( $draft['name'] ) ? (string) $draft['name'] : $name;
					$placement  = isset( $draft['placement'] ) ? (string) $draft['placement'] : $placement;
					$location   = isset( $draft['location'] ) ? (string) $draft['location'] : $location;
					$loc_type   = isset( $draft['location_type'] ) ? (string) $draft['location_type'] : $loc_type;
					$loc_value  = isset( $draft['location_value'] ) ? (string) $draft['location_value'] : $loc_value;
					$conditions = isset( $draft['conditions'] ) ? (string) $draft['conditions'] : $conditions;
					$php_code   = isset( $draft['php_code'] ) ? (string) $draft['php_code'] : $php_code;
					$css_code   = isset( $draft['css_code'] ) ? (string) $draft['css_code'] : $css_code;
					$js_code    = isset( $draft['js_code'] ) ? (string) $draft['js_code'] : $js_code;
				}
			}

			$list_url = admin_url( 'admin.php?page=' . self::MENU_SLUG );
			?>
			<div class="wrap">
				<h1 class="wp-heading-inline"><?php echo esc_html( $title ); ?></h1>
				<a href="<?php echo esc_url( $list_url ); ?>" class="page-title-action">
					<?php echo esc_html__( 'Back to list', 'softanis-custom-code' ); ?>
				</a>
				<hr class="wp-header-end" />

				<?php if ( isset( $notices[ $notice_code ] ) ) : ?>
					<?php
					$notice = $notices[ $notice_code ];
					printf(
						'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
						esc_attr( $notice['type'] ),
						esc_html( $notice['text'] )
					);
					?>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( self::SAVE_ACTION ); ?>
					<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE_ACTION ); ?>" />
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $id ); ?>" />

					<table class="form-table" role="presentation">
						<tbody>
							<tr>
								<th scope="row">
									<label for="softanis_cc_name"><?php echo esc_html__( 'Name', 'softanis-custom-code' ); ?></label>
								</th>
								<td>
									<input name="name" id="softanis_cc_name" type="text" class="regular-text" value="<?php echo esc_attr( $name ); ?>" required />
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="softanis_cc_placement"><?php echo esc_html__( 'Add to', 'softanis-custom-code' ); ?></label>
								</th>
								<td>
									<select name="placement" id="softanis_cc_placement">
										<option value="header" <?php selected( $placement, 'header' ); ?>>
											<?php echo esc_html__( 'Header', 'softanis-custom-code' ); ?>
										</option>
										<option value="footer" <?php selected( $placement, 'footer' ); ?>>
											<?php echo esc_html__( 'Footer', 'softanis-custom-code' ); ?>
										</option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="softanis_cc_location"><?php echo esc_html__( 'Location', 'softanis-custom-code' ); ?></label>
								</th>
								<td>
									<input type="hidden" name="location" value="<?php echo esc_attr( $location ); ?>" />
									<div class="softanis-cc-location">
										<select name="location_type" id="softanis_cc_location_type">
											<optgroup label="<?php echo esc_attr__( 'General', 'softanis-custom-code' ); ?>">
												<option value="everywhere" <?php selected( $loc_type, 'everywhere' ); ?>><?php echo esc_html__( 'Everywhere', 'softanis-custom-code' ); ?></option>
											</optgroup>

											<optgroup label="<?php echo esc_attr__( 'Pages', 'softanis-custom-code' ); ?>">
												<option value="every_page" <?php selected( $loc_type, 'every_page' ); ?>><?php echo esc_html__( 'Every page', 'softanis-custom-code' ); ?></option>
												<option value="specific_page" <?php selected( $loc_type, 'specific_page' ); ?>><?php echo esc_html__( 'Specific page', 'softanis-custom-code' ); ?></option>
											</optgroup>

											<optgroup label="<?php echo esc_attr__( 'Posts', 'softanis-custom-code' ); ?>">
												<option value="every_post" <?php selected( $loc_type, 'every_post' ); ?>><?php echo esc_html__( 'Every post', 'softanis-custom-code' ); ?></option>
												<option value="specific_post" <?php selected( $loc_type, 'specific_post' ); ?>><?php echo esc_html__( 'Specific post', 'softanis-custom-code' ); ?></option>
												<option value="specific_category" <?php selected( $loc_type, 'specific_category' ); ?>><?php echo esc_html__( 'Specific post category', 'softanis-custom-code' ); ?></option>
											</optgroup>
										</select>

										<span class="softanis-cc-location-value" data-type="specific_page">
											<?php
											$selected_page = ( 'specific_page' === $loc_type ) ? absint( $loc_value ) : 0;
											wp_dropdown_pages(
												array(
													'name'              => 'location_value_page',
													'id'                => 'softanis_cc_location_page',
													'selected'          => $selected_page,
													'show_option_none'  => __( 'Select page…', 'softanis-custom-code' ),
													'option_none_value' => '',
												)
											);
											?>
										</span>

										<span class="softanis-cc-location-value" data-type="specific_post">
											<?php
											$selected_post = ( 'specific_post' === $loc_type ) ? absint( $loc_value ) : 0;
											$posts         = get_posts(
												array(
													'post_type'      => 'post',
													'post_status'    => 'any',
													'posts_per_page' => 200,
													'orderby'        => 'date',
													'order'          => 'DESC',
												)
											);
											?>
											<select name="location_value_post" id="softanis_cc_location_post">
												<option value=""><?php echo esc_html__( 'Select post…', 'softanis-custom-code' ); ?></option>
												<?php foreach ( $posts as $p ) : ?>
													<option value="<?php echo esc_attr( (string) $p->ID ); ?>" <?php selected( $selected_post, $p->ID ); ?>>
														<?php echo esc_html( $p->post_title ? $p->post_title : '(no title)' ); ?>
													</option>
												<?php endforeach; ?>
											</select>
										</span>

										<span class="softanis-cc-location-value" data-type="specific_category">
											<?php
											$selected_cat = ( 'specific_category' === $loc_type ) ? absint( $loc_value ) : 0;
											wp_dropdown_categories(
												array(
													'name'              => 'location_value_category',
													'id'                => 'softanis_cc_location_category',
													'selected'          => $selected_cat,
													'show_option_none'  => __( 'Select category…', 'softanis-custom-code' ),
													'option_none_value' => '',
													'hide_empty'        => false,
												)
											);
											?>
										</span>

										<input type="hidden" name="location_value" id="softanis_cc_location_value" value="<?php echo esc_attr( $loc_value ); ?>" />
									</div>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="softanis_cc_conditions"><?php echo esc_html__( 'Condition', 'softanis-custom-code' ); ?></label>
								</th>
								<td>
									<input type="hidden" name="conditions" id="softanis_cc_conditions" value="<?php echo esc_attr( $conditions ); ?>" />
									<div id="softanis-cc-conditions-builder" class="softanis-cc-conditions-builder" data-value="<?php echo esc_attr( $conditions ); ?>"></div>
								</td>
							</tr>
						</tbody>
					</table>

					<h2 class="nav-tab-wrapper">
						<span class="nav-tab nav-tab-active"><?php echo esc_html__( 'Code', 'softanis-custom-code' ); ?></span>
					</h2>

					<h3><?php echo esc_html__( 'PHP', 'softanis-custom-code' ); ?></h3>
					<div class="notice notice-warning inline">
						<p>
							<strong><?php echo esc_html__( 'Warning:', 'softanis-custom-code' ); ?></strong>
							<?php echo esc_html__( 'Invalid PHP can cause a fatal error and bring your site down.', 'softanis-custom-code' ); ?>
						</p>
					</div>
					<?php
					wp_editor(
						$php_code,
						'softanis_cc_php_code',
						array(
							'textarea_name' => 'php_code',
							'textarea_rows' => 10,
							'media_buttons' => false,
							'tinymce'       => false,
							'quicktags'     => false,
						)
					);
					?>
					<p>
						<label>
							<input type="checkbox" name="php_ack" value="1" />
							<?php echo esc_html__( 'I understand PHP code errors can break my site.', 'softanis-custom-code' ); ?>
						</label>
					</p>

					<h3><?php echo esc_html__( 'CSS', 'softanis-custom-code' ); ?></h3>
					<?php
					wp_editor(
						$css_code,
						'softanis_cc_css_code',
						array(
							'textarea_name' => 'css_code',
							'textarea_rows' => 10,
							'media_buttons' => false,
							'tinymce'       => false,
							'quicktags'     => false,
						)
					);
					?>

					<h3><?php echo esc_html__( 'JavaScript', 'softanis-custom-code' ); ?></h3>
					<?php
					wp_editor(
						$js_code,
						'softanis_cc_js_code',
						array(
							'textarea_name' => 'js_code',
							'textarea_rows' => 10,
							'media_buttons' => false,
							'tinymce'       => false,
							'quicktags'     => false,
						)
					);
					?>

					<?php submit_button( $is_edit ? __( 'Update', 'softanis-custom-code' ) : __( 'Save', 'softanis-custom-code' ) ); ?>
				</form>
			</div>
			<?php
		}

		public function handle_save(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				$this->redirect_with_msg( self::ADD_SLUG, 0, 'no_access' );
			}

			if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::SAVE_ACTION ) ) {
				$this->redirect_with_msg( self::ADD_SLUG, 0, 'bad_nonce' );
			}

			$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;

			$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$placement  = isset( $_POST['placement'] ) ? sanitize_key( wp_unslash( $_POST['placement'] ) ) : 'header';
			$location   = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
			$loc_type   = isset( $_POST['location_type'] ) ? sanitize_key( wp_unslash( $_POST['location_type'] ) ) : 'everywhere';
			$loc_value  = isset( $_POST['location_value'] ) ? sanitize_text_field( wp_unslash( $_POST['location_value'] ) ) : '';
			$conditions = isset( $_POST['conditions'] ) ? (string) wp_unslash( $_POST['conditions'] ) : '';
			$php_code   = isset( $_POST['php_code'] ) ? (string) wp_unslash( $_POST['php_code'] ) : '';
			$css_code   = isset( $_POST['css_code'] ) ? (string) wp_unslash( $_POST['css_code'] ) : '';
			$js_code    = isset( $_POST['js_code'] ) ? (string) wp_unslash( $_POST['js_code'] ) : '';

			$allowed_location_types = array(
				'everywhere',
				'every_page',
				'specific_page',
				'every_post',
				'specific_post',
				'specific_category',
			);
			if ( ! in_array( $loc_type, $allowed_location_types, true ) ) {
				$loc_type = 'everywhere';
				$loc_value = '';
			}

			$conditions = $this->normalize_conditions_json( $conditions );

			$php_ack = isset( $_POST['php_ack'] ) && '1' === (string) wp_unslash( $_POST['php_ack'] );
			$php_changed = true;
			if ( $id ) {
				$existing = $this->get_item( $id );
				if ( $existing && isset( $existing['php_code'] ) ) {
					$php_changed = trim( (string) $existing['php_code'] ) !== trim( $php_code );
				}
			}

			// Require acknowledgement only when PHP is newly entered/changed.
			if ( '' !== trim( $php_code ) && $php_changed && ! $php_ack ) {
				$this->set_form_draft(
					array(
						'id'            => $id,
						'name'          => $name,
						'placement'     => $placement,
						'location'      => $location,
						'location_type' => $loc_type,
						'location_value'=> $loc_value,
						'conditions'    => $conditions,
						'php_code'      => $php_code,
						'css_code'      => $css_code,
						'js_code'       => $js_code,
					)
				);
				$this->redirect_with_msg( self::ADD_SLUG, $id, 'php_ack', true );
			}

			if ( '' === $name ) {
				$this->set_form_draft(
					array(
						'id'            => $id,
						'name'          => $name,
						'placement'     => $placement,
						'location'      => $location,
						'location_type' => $loc_type,
						'location_value'=> $loc_value,
						'conditions'    => $conditions,
						'php_code'      => $php_code,
						'css_code'      => $css_code,
						'js_code'       => $js_code,
					)
				);
				$this->redirect_with_msg( self::ADD_SLUG, $id, 'save_error', true );
			}

			global $wpdb;
			$table = Softanis_Custom_Code::table_name();

			$data = array(
				'name'       => $name,
				'placement'  => $placement,
				'location'   => $location,
				'location_type'  => $loc_type,
				'location_value' => $loc_value,
				'conditions' => $conditions,
				'php_code'   => $php_code,
				'css_code'   => $css_code,
				'js_code'    => $js_code,
			);
			$formats = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

			if ( $id ) {
				$existing = $this->get_item( $id );
				if ( ! $existing ) {
					$this->redirect_with_msg( self::ADD_SLUG, 0, 'not_found' );
				}

				$updated = $wpdb->update( $table, $data, array( 'id' => $id ), $formats, array( '%d' ) );
				if ( false === $updated ) {
					$this->set_form_draft(
						array(
							'id'            => $id,
							'name'          => $name,
							'placement'     => $placement,
							'location'      => $location,
							'location_type' => $loc_type,
							'location_value'=> $loc_value,
							'conditions'    => $conditions,
							'php_code'      => $php_code,
							'css_code'      => $css_code,
							'js_code'       => $js_code,
						)
					);
					$this->redirect_with_msg( self::ADD_SLUG, $id, 'save_error', true );
				}
				$this->clear_form_draft();
				$this->redirect_with_msg( self::ADD_SLUG, $id, 'saved' );
			}

			$data['created_by'] = get_current_user_id();
			$insert_formats     = array_merge( $formats, array( '%d' ) );

			$inserted = $wpdb->insert( $table, $data, $insert_formats );
			if ( ! $inserted ) {
				$this->set_form_draft(
					array(
						'id'            => 0,
						'name'          => $name,
						'placement'     => $placement,
						'location'      => $location,
						'location_type' => $loc_type,
						'location_value'=> $loc_value,
						'conditions'    => $conditions,
						'php_code'      => $php_code,
						'css_code'      => $css_code,
						'js_code'       => $js_code,
					)
				);
				$this->redirect_with_msg( self::ADD_SLUG, 0, 'save_error', true );
			}

			$new_id = (int) $wpdb->insert_id;
			$this->clear_form_draft();
			$this->redirect_with_msg( self::ADD_SLUG, $new_id, 'saved' );
		}

		/**
		 * @return array<string, mixed>|null
		 */
		private function get_item( int $id ): ?array {
			global $wpdb;
			$table = Softanis_Custom_Code::table_name();

			$row = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT id, name, placement, location, location_type, location_value, conditions, php_code, css_code, js_code, created_at, created_by
					FROM {$table}
					WHERE id = %d",
					$id
				),
				ARRAY_A
			);

			return $row ? (array) $row : null;
		}

		public function enqueue_assets( string $hook_suffix ): void {
			if ( empty( $_GET['page'] ) ) {
				return;
			}
			$page = sanitize_key( wp_unslash( $_GET['page'] ) );
			if ( ! in_array( $page, array( self::MENU_SLUG, self::ADD_SLUG ), true ) ) {
				return;
			}

			$php_settings = wp_enqueue_code_editor( array( 'type' => 'application/x-httpd-php' ) );
			$css_settings = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
			$js_settings  = wp_enqueue_code_editor( array( 'type' => 'text/javascript' ) );

			if ( $php_settings || $css_settings || $js_settings ) {
				wp_enqueue_script( 'code-editor' );
				wp_enqueue_script( 'wp-theme-plugin-editor' );
				wp_enqueue_style( 'wp-codemirror' );
			}

			wp_enqueue_style(
				'softanis-custom-code-admin',
				SOFTANIS_CUSTOM_CODE_PLUGIN_URL . 'assets/admin.css',
				array(),
				SOFTANIS_CUSTOM_CODE_VERSION
			);

			wp_enqueue_script(
				'softanis-custom-code-admin',
				SOFTANIS_CUSTOM_CODE_PLUGIN_URL . 'assets/admin.js',
				array( 'jquery' ),
				SOFTANIS_CUSTOM_CODE_VERSION,
				true
			);

			wp_localize_script(
				'softanis-custom-code-admin',
				'SoftanisCustomCodeAdmin',
				array(
					'roles' => wp_roles() ? wp_roles()->get_names() : array(),
					'codeEditor' => array(
						'php' => $php_settings ? $php_settings : null,
						'css' => $css_settings ? $css_settings : null,
						'js'  => $js_settings ? $js_settings : null,
					),
				)
			);
		}

		private function redirect_with_msg( string $page_slug, int $id, string $msg, bool $draft = false ): void {
			$args = array(
				'page' => $page_slug,
				'msg'  => $msg,
			);
			if ( $id ) {
				$args['id'] = $id;
			}
			if ( $draft ) {
				$args['draft'] = 1;
			}
			wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
			exit;
		}

		private function draft_key(): string {
			return 'softanis_custom_code_form_draft_' . get_current_user_id();
		}

		/**
		 * @param array<string, mixed> $draft
		 */
		private function set_form_draft( array $draft ): void {
			set_transient( $this->draft_key(), $draft, 5 * MINUTE_IN_SECONDS );
		}

		/**
		 * @return array<string, mixed>|null
		 */
		private function get_form_draft(): ?array {
			$draft = get_transient( $this->draft_key() );
			return is_array( $draft ) ? $draft : null;
		}

		private function clear_form_draft(): void {
			delete_transient( $this->draft_key() );
		}

		private function normalize_conditions_json( string $raw ): string {
			$raw = trim( $raw );
			if ( '' === $raw ) {
				return '';
			}

			$decoded = json_decode( $raw, true );
			if ( ! is_array( $decoded ) ) {
				return '';
			}

			$cleaned = array();
			foreach ( $decoded as $group ) {
				if ( ! is_array( $group ) || empty( $group['and'] ) || ! is_array( $group['and'] ) ) {
					continue;
				}

				$and_rows = array();
				foreach ( $group['and'] as $cond ) {
					if ( ! is_array( $cond ) ) {
						continue;
					}
					$field = isset( $cond['field'] ) ? trim( (string) $cond['field'] ) : '';
					$op    = isset( $cond['op'] ) ? (string) $cond['op'] : '';
					$value = $cond['value'] ?? '';

					if ( '' === $field ) {
						continue;
					}

					$and_rows[] = array(
						'field' => $field,
						'op'    => $op,
						'value' => $value,
					);
				}

				if ( ! empty( $and_rows ) ) {
					$cleaned[] = array( 'and' => $and_rows );
				}
			}

			return empty( $cleaned ) ? '' : wp_json_encode( $cleaned );
		}
	}
}

