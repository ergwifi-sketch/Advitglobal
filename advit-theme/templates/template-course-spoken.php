<?php
/**
 * Template Name: Spoken English
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'spoken_english' ) );
?>
<section class="advit-section">
	<div class="advit-container advit-grid-2">
		<div>
			<h2><?php esc_html_e( 'Practical Fluency & Communication', 'advit-theme' ); ?></h2>
			<p style="color:var(--advit-muted);"><?php esc_html_e( 'Build natural confidence for university interviews, workplace presentations, and IELTS/PTE speaking modules.', 'advit-theme' ); ?></p>
			<div class="advit-card" style="margin-top:18px;">
				<ul style="margin:0;padding-left:18px;">
					<li><?php esc_html_e( 'Daily guided conversation & role-play circles', 'advit-theme' ); ?></li>
					<li><?php esc_html_e( 'Pronunciation, stress, and intonation feedback', 'advit-theme' ); ?></li>
					<li><?php esc_html_e( 'Grammar-in-context and active vocabulary building', 'advit-theme' ); ?></li>
				</ul>
			</div>
		</div>
		<div>
			<?php get_template_part( 'template-parts/form', null, array( 'type' => 'inquiry', 'title' => __( 'Join Spoken English', 'advit-theme' ), 'source' => 'spoken-english' ) ); ?>
		</div>
	</div>
</section>
<?php
get_template_part( 'template-parts/content-blocks', null, array( 'page_key' => 'spoken_english' ) );
get_footer();
