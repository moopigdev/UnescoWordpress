<?php
/**
 * Museums and Partnership: the credits list (field sh_mp_credits · blank line = new group · <strong> = group heading).
 * Args: id = page id.
 *
 * @package sharedheritage
 */

defined( 'ABSPATH' ) || exit;

$sh_id   = isset( $args['id'] ) ? (int) $args['id'] : 0;
$sh_text = (string) get_post_meta( $sh_id, 'sh_mp_credits', true );
$sh_text = str_replace( "\u{2028}", "\n", $sh_text ); // Line separator inside an entry → plain line break.
$sh_tags = array( 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'br' => array() );
if ( '' === trim( $sh_text ) ) {
	return;
}
?>
<div class="sh-mp__credits">
	<?php foreach ( sh_paragraphs( $sh_text ) as $sh_group ) : ?>
		<p class="sh-mp__group"><?php echo wp_kses( nl2br( $sh_group, false ), $sh_tags ); ?></p>
	<?php endforeach; ?>
</div>
