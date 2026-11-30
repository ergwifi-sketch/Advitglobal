<?php
/**
 * Template Name: Online Admission
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'online_admission' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Admission Steps', 'advit-theme' ); ?></h2>
			<div class="advit-card">
				<ol style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:10px;">
					<li><?php esc_html_e( 'Submit your online admission form with preferred course and batch mode.', 'advit-theme' ); ?></li>
					<li><?php esc_html_e( 'Complete a short diagnostic check so we assign the right batch.', 'advit-theme' ); ?></li>
					<li><?php esc_html_e( 'Confirm enrollment in NPR and receive your verified receipt and Student Portal ID.', 'advit-theme' ); ?></li>
				</ol>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'admission', 'title' => __( 'Online Admission Application', 'advit-theme' ), 'source' => 'online-admission' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'online_admission' ) );
get_footer();
