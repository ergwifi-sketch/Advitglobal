<?php
/**
 * Archive template.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>
<section class="advit-page-banner">
	<div class="advit-container">
		<h1><?php the_archive_title(); ?></h1>
		<p><?php the_archive_description(); ?></p>
	</div>
</section>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( have_posts() ) : ?>
			<div class="advit-grid-3">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="advit-card">
						<div>
							<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div style="color:var(--advit-muted);"><?php the_excerpt(); ?></div>
						</div>
						<a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read More', 'advit-theme' ); ?></a>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:28px;"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<p><?php esc_html_e( 'No content found.', 'advit-theme' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
