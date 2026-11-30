<?php
/**
 * Shared Page Content Blocks & WP Editor Content partial.
 *
 * Keeps normal WordPress editor content working and renders admin-managed blocks around it.
 *
 * @package Advit_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$advit_key    = isset( $args['page_key'] ) ? (string) $args['page_key'] : '';
$advit_pg     = '' !== $advit_key ? advit_theme_get_page_data( $advit_key ) : array();
$advit_blocks = isset( $advit_pg['blocks'] ) && is_array( $advit_pg['blocks'] ) ? $advit_pg['blocks'] : array();

if ( have_posts() ) :
	while ( have_posts() ) :
		the_post();
		$advit_raw_content = trim( get_the_content() );
		if ( '' !== $advit_raw_content ) :
			?>
			<section class="advit-section">
				<div class="advit-container advit-editor-content">
					<?php the_content(); ?>
				</div>
			</section>
			<?php
		endif;
	endwhile;
endif;

if ( ! empty( $advit_blocks ) ) :
	?>
	<section class="advit-section advit-section-alt">
		<div class="advit-container">
			<div class="advit-grid-2">
				<?php foreach ( $advit_blocks as $advit_block ) : ?>
					<?php
					$advit_img_id  = (int) ( $advit_block['image_id'] ?? 0 );
					$advit_img_url = $advit_img_id > 0 ? wp_get_attachment_image_url( $advit_img_id, 'medium_large' ) : '';
					?>
					<article class="advit-card">
						<div>
							<?php if ( $advit_img_url ) : ?>
								<img src="<?php echo esc_url( $advit_img_url ); ?>" alt="<?php echo esc_attr( (string) ( $advit_block['heading'] ?? '' ) ); ?>" style="border-radius:10px;margin-bottom:14px;" loading="lazy" />
							<?php endif; ?>
							<?php if ( ! empty( $advit_block['heading'] ) ) : ?>
								<h3><?php echo esc_html( (string) $advit_block['heading'] ); ?></h3>
							<?php endif; ?>
							<?php if ( ! empty( $advit_block['content'] ) ) : ?>
								<div><?php echo wp_kses_post( (string) $advit_block['content'] ); ?></div>
							<?php endif; ?>
						</div>
						<?php if ( ! empty( $advit_block['button_label'] ) && ! empty( $advit_block['button_url'] ) ) : ?>
							<div>
								<a class="advit-btn advit-btn-outline advit-btn-sm" href="<?php echo esc_url( advit_theme_resolve_url( (string) $advit_block['button_url'] ) ); ?>">
									<?php echo esc_html( (string) $advit_block['button_label'] ); ?>
								</a>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php
endif;
