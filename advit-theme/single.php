<?php
/**
 * Single post template.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<section class="advit-page-banner">
		<div class="advit-container">
			<h1><?php the_title(); ?></h1>
			<p><?php echo esc_html( get_the_date() ); ?></p>
		</div>
	</section>
	<section class="advit-section">
		<div class="advit-container" style="max-width:820px;">
			<?php if ( has_post_thumbnail() ) : ?>
				<div style="margin-bottom:24px;border-radius:14px;overflow:hidden;"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;
get_footer();
