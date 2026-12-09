<?php
/**
 * Role-Based Access Control (RBAC) and Permission Matrix for ADVIT EMS.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages custom WordPress roles, capabilities, and module-level permission matrix.
 */
class Advit_Roles {

	/**
	 * Option storing customizable role/module permission matrix.
	 */
	public const MATRIX_OPTION = 'advit_ems_permission_matrix';
	public const ACCOUNTING_DEFAULTS_OPTION = 'advit_ems_accounting_defaults_v1';

	/**
	 * Option storing per-user capability overrides.
	 */
	public const USER_OVERRIDES_META = '_advit_ems_permissions';

	/**
	 * Hook into WordPress initialization.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'ensure_roles_exist' ), 4 );
		add_action( 'init', array( __CLASS__, 'ensure_admin_caps' ), 5 );
		add_action( 'init', array( __CLASS__, 'ensure_finance_accounting_defaults' ), 6 );
	}

	/**
	 * Return all system modules.
	 *
	 * @return array<string, string>
	 */
	public static function get_modules(): array {
		return array(
			'students'   => __( 'Students', 'advit-ems' ),
			'payments'   => __( 'Payments', 'advit-ems' ),
			'expenses'   => __( 'Expenses', 'advit-ems' ),
			'accounting' => __( 'Accounting & Reports', 'advit-ems' ),
			'courses'    => __( 'Courses & Batches', 'advit-ems' ),
			'learning'   => __( 'Learning Tasks, Materials & Calendar', 'advit-ems' ),
			'attendance' => __( 'Attendance', 'advit-ems' ),
			'materials'  => __( 'Study Materials', 'advit-ems' ),
			'mock_tests' => __( 'Mock Tests', 'advit-ems' ),
			'inquiries'  => __( 'Inquiries & Admissions', 'advit-ems' ),
			'website'    => __( 'Website Content Manager', 'advit-ems' ),
			'staff'      => __( 'Staff & Permissions', 'advit-ems' ),
			'audit_logs' => __( 'Audit Logs', 'advit-ems' ),
			'settings'   => __( 'System Settings', 'advit-ems' ),
		);
	}

	/**
	 * Return all permission actions.
	 *
	 * @return array<string, string>
	 */
	public static function get_actions(): array {
		return array(
			'view'    => __( 'View', 'advit-ems' ),
			'add'     => __( 'Add', 'advit-ems' ),
			'edit'    => __( 'Edit', 'advit-ems' ),
			'delete'  => __( 'Delete', 'advit-ems' ),
			'approve' => __( 'Approve', 'advit-ems' ),
			'export'  => __( 'Export', 'advit-ems' ),
		);
	}

	/**
	 * Return default permission matrix per custom role.
	 *
	 * @return array<string, array<string, array<string, bool>>>
	 */
	public static function get_default_matrix(): array {
		$all_true = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => true,
			'approve' => true,
			'export'  => true,
		);

		$all_false = array(
			'view'    => false,
			'add'     => false,
			'edit'    => false,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);

		$modules = array_keys( self::get_modules() );
		$matrix  = array(
			'advit_super_admin'   => array(),
			'advit_admin'         => array(),
			'advit_finance_admin' => array(),
			'advit_staff_admin'   => array(),
			'advit_receptionist'  => array(),
			'advit_teacher'       => array(),
			'advit_student'       => array(),
		);

		foreach ( $modules as $module ) {
			$matrix['advit_super_admin'][ $module ]   = $all_true;
			$matrix['advit_admin'][ $module ]         = $all_false;
			$matrix['advit_finance_admin'][ $module ] = $all_false;
			$matrix['advit_staff_admin'][ $module ]   = $all_false;
			$matrix['advit_receptionist'][ $module ]  = $all_false;
			$matrix['advit_teacher'][ $module ]       = $all_false;
			$matrix['advit_student'][ $module ]       = $all_false;
		}

		$view_only = array(
			'view'    => true,
			'add'     => false,
			'edit'    => false,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		foreach ( array( 'advit_admin', 'advit_finance_admin' ) as $role ) {
			$matrix[ $role ]['students']['view'] = true;
			$matrix[ $role ]['inquiries']['view'] = true;
			$matrix[ $role ]['courses']['view'] = true;
			$matrix[ $role ]['attendance']['view'] = true;
			$matrix[ $role ]['payments'] = $view_only;
			$matrix[ $role ]['expenses'] = $view_only;
			$matrix[ $role ]['accounting'] = $view_only;
		}
		foreach ( array( 'payments', 'expenses', 'accounting' ) as $module ) {
			$matrix['advit_finance_admin'][ $module ] = array(
				'view' => true,
				'add' => true,
				'edit' => true,
				'delete' => false,
				'approve' => true,
				'export' => true,
			);
		}
		$matrix['advit_admin']['learning'] = array(
			'view' => true,
			'add' => true,
			'edit' => true,
			'delete' => false,
			'approve' => false,
			'export' => false,
		);

		// Staff Admin defaults (website capabilities remain disabled by default).
		$matrix['advit_staff_admin']['students']  = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_staff_admin']['inquiries'] = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_staff_admin']['courses']   = array(
			'view'    => true,
			'add'     => false,
			'edit'    => false,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_staff_admin']['attendance'] = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_staff_admin']['learning'] = array(
			'view' => true,
			'add' => true,
			'edit' => true,
			'delete' => false,
			'approve' => false,
			'export' => false,
		);

		// Reception handles inquiries and student intake, but has no finance access.
		$matrix['advit_receptionist']['students'] = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_receptionist']['inquiries'] = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_receptionist']['courses']['view'] = true;
		$matrix['advit_receptionist']['attendance']['view'] = true;

		// Teacher defaults.
		$matrix['advit_teacher']['courses']['view']   = true;
		$matrix['advit_teacher']['students']['view']  = true;
		$matrix['advit_teacher']['attendance']        = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_teacher']['materials']         = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => false,
			'export'  => false,
		);
		$matrix['advit_teacher']['mock_tests']        = array(
			'view'    => true,
			'add'     => true,
			'edit'    => true,
			'delete'  => false,
			'approve' => true,
			'export'  => false,
		);
		$matrix['advit_teacher']['learning'] = array(
			'view' => true,
			'add' => true,
			'edit' => true,
			'delete' => false,
			'approve' => false,
			'export' => false,
		);

		return $matrix;
	}

	/**
	 * Register custom roles and default capabilities on activation.
	 *
	 * @return void
	 */
	public static function register_roles(): void {
		add_role(
			'advit_super_admin',
			__( 'ADVIT Super Admin', 'advit-ems' ),
			array(
				'read'                 => true,
				'upload_files'         => true,
				'advit_ems_access'     => true,
				'advit_website_view'   => true,
				'advit_website_edit'   => true,
				'advit_manage_staff'   => true,
				'advit_view_audit'     => true,
			)
		);

		add_role(
			'advit_admin',
			__( 'ADVIT Admin', 'advit-ems' ),
			array(
				'read'             => true,
				'advit_ems_access' => true,
			)
		);

		add_role(
			'advit_finance_admin',
			__( 'ADVIT Finance Admin', 'advit-ems' ),
			array(
				'read'             => true,
				'upload_files'     => true,
				'advit_ems_access' => true,
			)
		);

		add_role(
			'advit_staff_admin',
			__( 'ADVIT Staff Admin', 'advit-ems' ),
			array(
				'read'             => true,
				'upload_files'     => true,
				'advit_ems_access' => true,
			)
		);

		add_role(
			'advit_receptionist',
			__( 'ADVIT Receptionist', 'advit-ems' ),
			array(
				'read'             => true,
				'advit_ems_access' => true,
			)
		);

		add_role(
			'advit_teacher',
			__( 'ADVIT Teacher', 'advit-ems' ),
			array(
				'read'             => true,
				'upload_files'     => true,
				'advit_ems_access' => true,
			)
		);

		add_role(
			'advit_student',
			__( 'ADVIT Student', 'advit-ems' ),
			array(
				'read'                => true,
				'advit_student_portal' => true,
			)
		);

		self::ensure_admin_caps();

		if ( false === get_option( self::MATRIX_OPTION, false ) ) {
			add_option( self::MATRIX_OPTION, self::get_default_matrix(), '', 'no' );
		}

		self::sync_wp_website_capabilities();
	}

	/**
	 * Ensure newly introduced ADVIT roles are present after plugin updates.
	 *
	 * @return void
	 */
	public static function ensure_roles_exist(): void {
		if ( ! get_role( 'advit_admin' ) || ! get_role( 'advit_receptionist' ) ) {
			self::register_roles();
		}
	}

	public static function ensure_finance_accounting_defaults(): void {
		if ( get_option( self::ACCOUNTING_DEFAULTS_OPTION, false ) ) {
			return;
		}
		$matrix = get_option( self::MATRIX_OPTION, self::get_default_matrix() );
		if ( ! is_array( $matrix ) ) {
			$matrix = self::get_default_matrix();
		}
		foreach ( array( 'payments', 'expenses', 'accounting' ) as $module ) {
			$matrix['advit_finance_admin'][ $module ] = array(
				'view' => true,
				'add' => true,
				'edit' => true,
				'delete' => false,
				'approve' => true,
				'export' => true,
			);
		}
		update_option( self::MATRIX_OPTION, $matrix, false );
		update_option( self::ACCOUNTING_DEFAULTS_OPTION, '1', false );
	}

	/**
	 * Ensure WordPress built-in Administrator and Super Admin carry ADVIT website capabilities.
	 *
	 * @return void
	 */
	public static function ensure_admin_caps(): void {
		$admin_roles = array( 'administrator', 'advit_super_admin' );
		$caps        = array(
			'advit_ems_access',
			'advit_website_view',
			'advit_website_edit',
			'advit_manage_staff',
			'advit_view_audit',
		);

		foreach ( $admin_roles as $role_slug ) {
			$role = get_role( $role_slug );
			if ( $role instanceof WP_Role ) {
				foreach ( $caps as $cap ) {
					if ( ! $role->has_cap( $cap ) ) {
						$role->add_cap( $cap );
					}
				}
			}
		}
	}

	/**
	 * Return stored permission matrix merged with defaults.
	 *
	 * @return array<string, array<string, array<string, bool>>>
	 */
	public static function get_matrix(): array {
		$defaults = self::get_default_matrix();
		$stored   = get_option( self::MATRIX_OPTION, array() );

		if ( ! is_array( $stored ) ) {
			return $defaults;
		}

		foreach ( $defaults as $role => $modules ) {
			if ( 'advit_super_admin' === $role ) {
				continue;
			}
			foreach ( $modules as $module => $actions ) {
				foreach ( $actions as $action => $val ) {
					if ( isset( $stored[ $role ][ $module ][ $action ] ) ) {
						$defaults[ $role ][ $module ][ $action ] = (bool) $stored[ $role ][ $module ][ $action ];
					}
				}
			}
		}
		foreach ( array( 'advit_admin' ) as $role ) {
			foreach ( array( 'payments', 'expenses', 'accounting' ) as $module ) {
				foreach ( array( 'add', 'edit', 'delete', 'approve' ) as $action ) {
					$defaults[ $role ][ $module ][ $action ] = false;
				}
			}
		}

		return $defaults;
	}

	/**
	 * Persist sanitized permission matrix and sync WordPress role capabilities.
	 *
	 * @param array<string, mixed> $raw_matrix Input matrix from admin form.
	 * @return array<string, array<string, array<string, bool>>>
	 */
	public static function save_matrix( array $raw_matrix ): array {
		$defaults  = self::get_default_matrix();
		$sanitized = $defaults;

		foreach ( $defaults as $role => $modules ) {
			if ( 'advit_super_admin' === $role ) {
				// Super Admin retains full control at all times.
				continue;
			}
			foreach ( $modules as $module => $actions ) {
				foreach ( $actions as $action => $default_val ) {
					$sanitized[ $role ][ $module ][ $action ] = ! empty( $raw_matrix[ $role ][ $module ][ $action ] );
				}
			}
		}
		foreach ( array( 'advit_admin' ) as $role ) {
			foreach ( array( 'payments', 'expenses', 'accounting' ) as $module ) {
				foreach ( array( 'add', 'edit', 'delete', 'approve' ) as $action ) {
					$sanitized[ $role ][ $module ][ $action ] = false;
				}
			}
		}

		update_option( self::MATRIX_OPTION, $sanitized, false );
		self::sync_wp_website_capabilities( $sanitized );

		return $sanitized;
	}

	/**
	 * Synchronize website capabilities (advit_website_view, advit_website_edit) onto WP roles.
	 *
	 * @param array<string, array<string, array<string, bool>>>|null $matrix Optional preloaded matrix.
	 * @return void
	 */
	public static function sync_wp_website_capabilities( ?array $matrix = null ): void {
		if ( null === $matrix ) {
			$matrix = self::get_matrix();
		}

		$editable_roles = array( 'advit_admin', 'advit_finance_admin', 'advit_staff_admin', 'advit_receptionist', 'advit_teacher', 'advit_student' );
		foreach ( $editable_roles as $role_slug ) {
			$role = get_role( $role_slug );
			if ( ! ( $role instanceof WP_Role ) ) {
				continue;
			}

			$can_view = ! empty( $matrix[ $role_slug ]['website']['view'] );
			$can_edit = ! empty( $matrix[ $role_slug ]['website']['edit'] );

			if ( $can_view ) {
				$role->add_cap( 'advit_website_view' );
			} else {
				$role->remove_cap( 'advit_website_view' );
			}

			if ( $can_edit ) {
				$role->add_cap( 'advit_website_edit' );
				$role->add_cap( 'advit_website_view' );
			} else {
				$role->remove_cap( 'advit_website_edit' );
			}
		}
	}

	/**
	 * Check whether a user can perform an action on a module.
	 *
	 * @param string $module  Module key.
	 * @param string $action  Action key (view, add, edit, delete, approve, export).
	 * @param int    $user_id User ID (0 = current user).
	 * @return bool
	 */
	public static function user_can( string $module, string $action = 'view', int $user_id = 0 ): bool {
		$user = $user_id > 0 ? get_userdata( $user_id ) : wp_get_current_user();
		if ( ! ( $user instanceof WP_User ) || ! $user->exists() ) {
			return false;
		}

		// Built-in WordPress administrator or ADVIT Super Admin always has full control.
		if ( in_array( 'administrator', $user->roles, true ) || in_array( 'advit_super_admin', $user->roles, true ) ) {
			return true;
		}

		if (
			in_array( 'advit_admin', $user->roles, true )
			&& in_array( $module, array( 'payments', 'expenses', 'accounting' ), true )
			&& in_array( $action, array( 'add', 'edit', 'delete', 'approve' ), true )
		) {
			return false;
		}

		// Explicit user-level override takes precedence if set.
		$user_overrides = get_user_meta( $user->ID, self::USER_OVERRIDES_META, true );
		if ( is_array( $user_overrides ) && isset( $user_overrides[ $module ][ $action ] ) ) {
			return (bool) $user_overrides[ $module ][ $action ];
		}

		// Direct WP capability check for website module.
		if ( 'website' === $module ) {
			if ( 'view' === $action && ( $user->has_cap( 'advit_website_view' ) || $user->has_cap( 'advit_website_edit' ) ) ) {
				return true;
			}
			if ( in_array( $action, array( 'add', 'edit', 'delete', 'approve', 'export' ), true ) && $user->has_cap( 'advit_website_edit' ) ) {
				return true;
			}
		}

		$matrix = self::get_matrix();
		foreach ( $user->roles as $role_slug ) {
			if ( ! empty( $matrix[ $role_slug ][ $module ][ $action ] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Enforce permission check for admin/REST/post handlers and terminate with 403 on failure.
	 *
	 * @param string $module Module key.
	 * @param string $action Action key.
	 * @return void
	 */
	public static function require_capability( string $module, string $action = 'view' ): void {
		if ( ! self::user_can( $module, $action ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access or modify this ADVIT EMS resource.', 'advit-ems' ),
				esc_html__( 'Forbidden', 'advit-ems' ),
				array( 'response' => 403 )
			);
		}
	}
}

/**
 * Global convenience helper for checking ADVIT EMS permissions.
 *
 * @param string $module  Module key.
 * @param string $action  Action key.
 * @param int    $user_id Optional user ID.
 * @return bool
 */
function advit_user_can( string $module, string $action = 'view', int $user_id = 0 ): bool {
	return Advit_Roles::user_can( $module, $action, $user_id );
}
