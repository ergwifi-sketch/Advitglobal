<?php
/**
 * Blog and News index template.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
get_template_part( 'template-parts/page-banner', null, array( 'page_key' => 'blog' ) );
?>
<section class="advit-section">
	<div class="advit-container">
		<?php if ( have_posts() ) : ?>
			<div class="advit-grid-3">
				<?php while ( have_posts() ) : the_post(); ?>
					<article class="advit-card">
						<div>
							<?php if ( has_post_thumbnail() ) : ?>
								<div style="margin-bottom:14px;border-radius:10px;overflow:hidden;"><?php the_post_thumbnail( 'medium_large' ); ?></div>
							<?php endif; ?>
							<span class="advit-card-tag"><?php echo esc_html( get_the_date() ); ?></span>
							<h3 style="margin-top:10px;"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<div style="color:var(--advit-muted);"><?php the_excerpt(); ?></div>
						</div>
						<a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read Article', 'advit-theme' ); ?> →</a>
					</article>
				<?php endwhile; ?>
			</div>
			<div style="margin-top:28px;"><?php the_posts_pagination(); ?></div>
		<?php else : ?>
			<div class="advit-card">
				<p style="margin:0;color:var(--advit-muted);"><?php esc_html_e( 'No blog posts published yet.', 'advit-theme' ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();
