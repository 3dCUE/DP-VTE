<?php
/**
 * Snippet Name: DP-LIST-NFZ-CARD (Boks placówki z obsługą NFZ)
 * Opis: Gotowy fragment kodu HTML/PHP do wklejenia w WPCode dla listy gabinetów.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Pobranie danych placówki
$post_id     = get_the_ID();
$title       = get_the_title();
$permalink   = get_the_permalink();
$address     = get_post_meta( $post_id, 'adres', true );
$postal_code = get_post_meta( $post_id, 'kod_pocztowy', true );
$hours       = get_post_meta( $post_id, 'godziny_otwarcia', true );
$nfz         = get_post_meta( $post_id, 'nfz', true );

// Pobranie taksonomii miasto
$cities = get_the_terms( $post_id, 'miasto' );
$city_name = ( ! empty( $cities ) && ! is_wp_error( $cities ) ) ? $cities[0]->name : '';
?>

<div class="dp-placowka-card" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px; background: #fff;">
    <div class="dp-card-header" style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
        <h3 style="margin: 0; font-size: 18px;">
            <a href="<?php echo esc_url( $permalink ); ?>" style="color: #2563eb; text-decoration: none;"><?php echo esc_html( $title ); ?></a>
        </h3>
        
        <?php if ( ! empty( $nfz ) && ( $nfz === '1' || $nfz === 'true' || $nfz === 'tak' ) ) : ?>
            <span class="dp-badge-nfz" style="background: #dcfce7; color: #166534; font-size: 12px; font-weight: 600; padding: 4px 8px; border-radius: 4px;">
                Umowa z NFZ
            </span>
        <?php endif; ?>
    </div>

    <div class="dp-card-body" style="font-size: 14px; color: #475569; line-height: 1.5;">
        <?php if ( ! empty( $address ) ) : ?>
            <p style="margin: 0 0 4px 0;">
                <strong>Adres:</strong> <?php echo esc_html( $address ); ?><?php echo ! empty( $postal_code ) ? ', ' . esc_html( $postal_code ) : ''; ?><?php echo ! empty( $city_name ) ? ' ' . esc_html( $city_name ) : ''; ?>
            </p>
        <?php endif; ?>

        <?php if ( ! empty( $hours ) ) : ?>
            <p style="margin: 0;">
                <strong>Godziny:</strong> <?php echo esc_html( $hours ); ?>
            </p>
        <?php endif; ?>
    </div>
</div>
<?php
