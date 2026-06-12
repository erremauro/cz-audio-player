<?php
/**
 * Plugin Name: CZ Audio Player
 * Description: Espone uno shortcode [player] con player custom per stream audio da attachment ID.
 * Version: 0.0.4
 * Author: Roberto Mauro
 * License: ISC
 * Text Domain: cz-audio-player
 *
 * @package CignoZen\AudioPlayer
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Registra gli asset frontend del plugin.
 */
function cz_audio_player_register_assets(): void
{
    $asset_url  = plugin_dir_url(__FILE__) . 'assets/';
    $asset_path = plugin_dir_path(__FILE__) . 'assets/';

    $style_path = $asset_path . 'audio-player.min.css';
    $style_url = $asset_url . 'audio-player.min.css';
    if (! file_exists($style_path)) {
        $style_path = $asset_path . 'audio-player.css';
        $style_url = $asset_url . 'audio-player.css';
    }
    $script_path = $asset_path . 'audio-player.min.js';
    $script_url = $asset_url . 'audio-player.min.js';
    if (! file_exists($script_path)) {
        $script_path = $asset_path . 'audio-player.js';
        $script_url = $asset_url . 'audio-player.js';
    }

    if (file_exists($style_path)) {
        wp_register_style(
            'cz-audio-player',
            $style_url,
            [],
            filemtime($style_path)
        );
    }

    if (file_exists($script_path)) {
        wp_register_script(
            'cz-audio-player',
            $script_url,
            [],
            filemtime($script_path),
            true
        );
    }
}
add_action('init', 'cz_audio_player_register_assets');

/**
 * Registra lo shortcode [player].
 */
function cz_audio_player_register_shortcode(): void
{
    add_shortcode('player', 'cz_audio_player_render_shortcode');
}
add_action('init', 'cz_audio_player_register_shortcode', 20);

/**
 * Render dello shortcode [player].
 *
 * @param array<string, mixed> $atts Attributi shortcode.
 * @param string|null          $content Contenuto shortcode.
 * @return string
 */
function cz_audio_player_render_shortcode(array $atts = [], ?string $content = null): string
{
    $attrs = shortcode_atts(
        [
            'title'       => '',
            'description' => '',
            'id'          => 0,
        ],
        $atts,
        'player'
    );

    $audio_id = absint((string) $attrs['id']);

    if ($audio_id <= 0) {
        return '';
    }

    $audio_url = wp_get_attachment_url($audio_id);
    $mime_type = get_post_mime_type($audio_id);

    if (! $audio_url || ! is_string($mime_type) || strpos($mime_type, 'audio/') !== 0) {
        return '<div class="cz-audio-status is-missing">' . esc_html__('File audio non valido o non trovato.', 'cz-audio-player') . '</div>';
    }

    $has_style = wp_style_is('cz-audio-player', 'registered');
    $has_script = wp_script_is('cz-audio-player', 'registered');

    if ($has_style) {
        wp_enqueue_style('cz-audio-player');
    }

    if ($has_script) {
        wp_enqueue_script('cz-audio-player');
    }

    $strings = [
        'playAudio'    => __('Riproduci audio completo', 'cz-audio-player'),
        'pauseAudio'   => __('Metti in pausa', 'cz-audio-player'),
        'resumeAudio'  => __('Riprendi audio', 'cz-audio-player'),
        'stopAudio'    => __('Ferma audio', 'cz-audio-player'),
        'downloadAudio'=> __('Scarica audio', 'cz-audio-player'),
        'elapsedLabel' => __('Tempo trascorso', 'cz-audio-player'),
        'durationLabel'=> __('Durata', 'cz-audio-player'),
    ];

    if ($has_script) {
        wp_add_inline_script(
            'cz-audio-player',
            'window.czAudioPlayerStrings = ' . wp_json_encode($strings) . ';',
            'before'
        );
    }

    $title = sanitize_text_field((string) $attrs['title']);
    $description = wp_kses_post((string) $attrs['description']);

    if (! $has_script) {
        $fallback_title = '' !== $title ? '<p class="cz-sutra-title">' . esc_html($title) . '</p>' : '';
        $fallback_description = '' !== $description ? '<p class="cz-sutra-description">' . wp_kses_post($description) . '</p>' : '';
        return '<div class="cz-audio-player"><section class="cz-panel-header">' . $fallback_title . $fallback_description . '<audio controls preload="metadata" src="' . esc_url($audio_url) . '"></audio></section></div>';
    }

    ob_start();
    ?>
    <div class="cz-audio-player" data-cz-audio-player>
        <section class="cz-panel-header">
            <?php if ('' !== $title) : ?>
                <h2 class="cz-sutra-title"><?php echo esc_html($title); ?></h2>
            <?php endif; ?>

            <?php if ('' !== $description) : ?>
                <div class="cz-sutra-description-container">
                    <p class="cz-sutra-description"><?php echo wp_kses_post($description); ?></p>
                </div>
            <?php endif; ?>

            <div class="cz-audio-panel">
                <div class="cz-audio-progress">
                    <input
                        type="range"
                        min="0"
                        max="0"
                        step="0.001"
                        value="0"
                        class="cz-audio-progress__slider"
                        aria-label="<?php echo esc_attr($strings['elapsedLabel']); ?>"
                    />
                </div>
                <div class="cz-audio-controls">
                    <button
                        type="button"
                        class="cz-card__action cz-audio-player__toggle"
                        aria-label="<?php echo esc_attr($strings['playAudio']); ?>"
                        title="<?php echo esc_attr($strings['playAudio']); ?>"
                    >
                        <span class="cz-audio-player__icon" data-icon="play" aria-hidden="true">
                            <svg class="cz-icon" viewBox="0 0 24 24" role="presentation" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor"></path></svg>
                        </span>
                        <span class="cz-audio-player__icon" data-icon="pause" aria-hidden="true" hidden>
                            <svg class="cz-icon" viewBox="0 0 24 24" role="presentation" aria-hidden="true"><path d="M6 5h4v14H6zm8 0h4v14h-4z" fill="currentColor"></path></svg>
                        </span>
                        <span class="cz-sr-only"><?php echo esc_html($strings['playAudio']); ?></span>
                    </button>

                    <button
                        type="button"
                        class="cz-card__action cz-card__action--stop cz-audio-player__stop"
                        aria-label="<?php echo esc_attr($strings['stopAudio']); ?>"
                        title="<?php echo esc_attr($strings['stopAudio']); ?>"
                        disabled
                    >
                        <svg class="cz-icon" viewBox="0 0 24 24" role="presentation" aria-hidden="true"><path d="M6 6h12v12H6z" fill="currentColor"></path></svg>
                        <span class="cz-sr-only"><?php echo esc_html($strings['stopAudio']); ?></span>
                    </button>

                    <span class="cz-audio-progress__time">
                        <span class="cz-audio-progress__elapsed" aria-label="<?php echo esc_attr($strings['elapsedLabel']); ?>">00:00</span>
                        <span class="cz-audio-progress__divider"> / </span>
                        <span class="cz-audio-progress__duration" aria-label="<?php echo esc_attr($strings['durationLabel']); ?>">00:00</span>
                    </span>
                    <a
                        class="cz-card__action cz-audio-player__download"
                        href="<?php echo esc_url($audio_url); ?>"
                        download
                        aria-label="<?php echo esc_attr($strings['downloadAudio']); ?>"
                        title="<?php echo esc_attr($strings['downloadAudio']); ?>"
                    >
                        <svg class="cz-icon" viewBox="0 0 24 24" role="presentation" aria-hidden="true"><path d="M12 3v11.2l3.6-3.6 1.4 1.4-6 6-6-6 1.4-1.4 3.6 3.6V3h2zm-7 16h14v2H5v-2z" fill="currentColor"></path></svg>
                        <span class="cz-sr-only"><?php echo esc_html($strings['downloadAudio']); ?></span>
                    </a>
                </div>
            </div>

            <audio class="cz-sutra-audio" preload="metadata" src="<?php echo esc_url($audio_url); ?>"></audio>
        </section>
    </div>
    <?php

    return (string) ob_get_clean();
}
